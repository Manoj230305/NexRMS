<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use RuntimeException;
use ZipArchive;

class NexRentExcelExporter
{
    private const COL_LETTERS = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L'];

    /**
     * Build a styled .xlsx workbook binary string for the rent statement.
     *
     * @param  Collection<int, \App\Models\RentRecord>  $records
     * @param  array{expected: float|int, collected: float|int, pending: float|int, overdue: float|int, collectionRate: int}  $summary
     */
    public function buildRentReport(Collection $records, string $periodLabel, array $summary): string
    {
        $headers = [
            'Billing Cycle',
            'Tenant Name',
            'Property',
            'Location',
            'Amount Due',
            'Amount Paid',
            'Balance',
            'Due Date',
            'Status',
            'Last Paid Date',
            'Payment Method',
            'Reference',
        ];

        // Minimum generous widths so dates, amounts, and headers never show ####### or clip
        $colWidths = [16, 24, 24, 22, 17, 17, 17, 16, 14, 18, 18, 26];

        $rowsXml = [];
        $merges = ['A1:L1', 'A2:L2', 'A4:B4', 'C4:D4', 'E4:F4', 'G4:H4', 'I4:J4', 'K4:L4', 'A5:B5', 'C5:D5', 'E5:F5', 'G5:H5', 'I5:J5', 'K5:L5'];

        // Row 1: Title banner
        $rowsXml[] = $this->buildRow(1, 32, [
            ['col' => 'A', 'type' => 'str', 'val' => 'NexRent — Rental & Income Statement', 'style' => 1],
            ...$this->fillEmptyRange('B', 'L', 1),
        ]);

        // Row 2: Subtitle / period metadata
        $generatedAt = now()->format('d M Y, h:i A');
        $rowsXml[] = $this->buildRow(2, 22, [
            ['col' => 'A', 'type' => 'str', 'val' => "Period: {$periodLabel}   |   Generated: {$generatedAt}   |   Currency: INR (₹)", 'style' => 2],
            ...$this->fillEmptyRange('B', 'L', 2),
        ]);

        // Row 3: Spacer
        $rowsXml[] = $this->buildRow(3, 10, []);

        // Row 4: KPI labels
        $rowsXml[] = $this->buildRow(4, 19, [
            ['col' => 'A', 'type' => 'str', 'val' => 'TOTAL ENTRIES', 'style' => 3],
            ['col' => 'B', 'type' => 'str', 'val' => '', 'style' => 3],
            ['col' => 'C', 'type' => 'str', 'val' => 'EXPECTED RENT', 'style' => 3],
            ['col' => 'D', 'type' => 'str', 'val' => '', 'style' => 3],
            ['col' => 'E', 'type' => 'str', 'val' => 'COLLECTED RENT', 'style' => 4],
            ['col' => 'F', 'type' => 'str', 'val' => '', 'style' => 4],
            ['col' => 'G', 'type' => 'str', 'val' => 'PENDING BALANCE', 'style' => 5],
            ['col' => 'H', 'type' => 'str', 'val' => '', 'style' => 5],
            ['col' => 'I', 'type' => 'str', 'val' => 'OVERDUE BALANCE', 'style' => ($summary['overdue'] > 0 ? 6 : 3)],
            ['col' => 'J', 'type' => 'str', 'val' => '', 'style' => ($summary['overdue'] > 0 ? 6 : 3)],
            ['col' => 'K', 'type' => 'str', 'val' => 'COLLECTION RATE', 'style' => 7],
            ['col' => 'L', 'type' => 'str', 'val' => '', 'style' => 7],
        ]);

        // Row 5: KPI values
        $overdueValStyle = $summary['overdue'] > 0 ? 11 : 8;
        $rowsXml[] = $this->buildRow(5, 27, [
            ['col' => 'A', 'type' => 'num', 'val' => $records->count(), 'style' => 8],
            ['col' => 'B', 'type' => 'str', 'val' => '', 'style' => 8],
            ['col' => 'C', 'type' => 'num', 'val' => (float) $summary['expected'], 'style' => 9],
            ['col' => 'D', 'type' => 'str', 'val' => '', 'style' => 9],
            ['col' => 'E', 'type' => 'num', 'val' => (float) $summary['collected'], 'style' => 10],
            ['col' => 'F', 'type' => 'str', 'val' => '', 'style' => 10],
            ['col' => 'G', 'type' => 'num', 'val' => (float) $summary['pending'], 'style' => 12],
            ['col' => 'H', 'type' => 'str', 'val' => '', 'style' => 12],
            ['col' => 'I', 'type' => 'num', 'val' => (float) $summary['overdue'], 'style' => $overdueValStyle],
            ['col' => 'J', 'type' => 'str', 'val' => '', 'style' => $overdueValStyle],
            ['col' => 'K', 'type' => 'num', 'val' => (int) $summary['collectionRate'], 'style' => 13],
            ['col' => 'L', 'type' => 'str', 'val' => '', 'style' => 13],
        ]);

        // Row 6: Spacer
        $rowsXml[] = $this->buildRow(6, 12, []);

        // Row 7: Table Headers (Bold White on Cobalt Blue)
        $headerCells = [];
        foreach ($headers as $idx => $heading) {
            $col = self::COL_LETTERS[$idx];
            $colWidths[$idx] = max($colWidths[$idx], mb_strlen($heading) + 5);
            $headerCells[] = ['col' => $col, 'type' => 'str', 'val' => $heading, 'style' => 14];
        }
        $rowsXml[] = $this->buildRow(7, 28, $headerCells);

        // Data rows starting at row 8
        $rowNum = 8;
        $firstDataRow = 8;
        $totalDue = 0.0;
        $totalPaid = 0.0;
        $totalBal = 0.0;

        if ($records->isEmpty()) {
            $merges[] = "A{$rowNum}:L{$rowNum}";
            $rowsXml[] = $this->buildRow($rowNum, 28, [
                ['col' => 'A', 'type' => 'str', 'val' => 'No rent billing records found for this period.', 'style' => 27],
                ...$this->fillEmptyRange('B', 'L', 27),
            ]);
            $lastDataRow = $rowNum;
            $rowNum++;
        } else {
            foreach ($records as $index => $rec) {
                $isAlt = ($index % 2) === 1;
                $textStyle = $isAlt ? 16 : 15;
                $currStyle = $isAlt ? 18 : 17;
                $dateStyle = $isAlt ? 20 : 19;
                $centerStyle = $isAlt ? 22 : 21;

                $statusStyle = match ($rec->status) {
                    'Paid' => 23,
                    'Pending' => 24,
                    'Partial' => 25,
                    'Overdue' => 26,
                    default => $centerStyle,
                };

                $balStyle = ($rec->balance > 0 && $rec->status === 'Overdue')
                    ? ($isAlt ? 29 : 28)
                    : $currStyle;

                $latest = $rec->payments->first();
                $cycleLabel = Carbon::createFromFormat('Y-m', $rec->billing_cycle)->format('M Y');
                $tenantName = $rec->tenant?->name ?? 'Tenant';
                $propName = $rec->property?->name ?? 'Property';
                $location = $rec->property?->location ?? '';
                $dueDateSerial = $rec->due_date ? $this->toExcelDate($rec->due_date->toDateString()) : null;
                $payDateSerial = $latest?->payment_date ? $this->toExcelDate($latest->payment_date->toDateString()) : null;
                $method = $latest?->payment_method ?? '—';
                $reference = $latest?->reference ?: '—';

                $totalDue += (float) $rec->amount_due;
                $totalPaid += (float) $rec->amount_paid;
                $totalBal += (float) $rec->balance;

                // Auto-expand column widths if content exceeds default
                $colWidths[1] = min(38, max($colWidths[1], mb_strlen($tenantName) + 4));
                $colWidths[2] = min(38, max($colWidths[2], mb_strlen($propName) + 4));
                $colWidths[3] = min(34, max($colWidths[3], mb_strlen($location) + 4));
                $colWidths[11] = min(36, max($colWidths[11], mb_strlen($reference) + 4));

                $cells = [
                    ['col' => 'A', 'type' => 'str', 'val' => $cycleLabel, 'style' => $centerStyle],
                    ['col' => 'B', 'type' => 'str', 'val' => $tenantName, 'style' => $textStyle],
                    ['col' => 'C', 'type' => 'str', 'val' => $propName, 'style' => $textStyle],
                    ['col' => 'D', 'type' => 'str', 'val' => $location, 'style' => $textStyle],
                    ['col' => 'E', 'type' => 'num', 'val' => (float) $rec->amount_due, 'style' => $currStyle],
                    ['col' => 'F', 'type' => 'num', 'val' => (float) $rec->amount_paid, 'style' => $currStyle],
                    ['col' => 'G', 'type' => 'num', 'val' => (float) $rec->balance, 'style' => $balStyle],
                    $dueDateSerial !== null
                        ? ['col' => 'H', 'type' => 'num', 'val' => $dueDateSerial, 'style' => $dateStyle]
                        : ['col' => 'H', 'type' => 'str', 'val' => '—', 'style' => $centerStyle],
                    ['col' => 'I', 'type' => 'str', 'val' => $rec->status, 'style' => $statusStyle],
                    $payDateSerial !== null
                        ? ['col' => 'J', 'type' => 'num', 'val' => $payDateSerial, 'style' => $dateStyle]
                        : ['col' => 'J', 'type' => 'str', 'val' => '—', 'style' => $centerStyle],
                    ['col' => 'K', 'type' => 'str', 'val' => $method, 'style' => $centerStyle],
                    ['col' => 'L', 'type' => 'str', 'val' => $reference, 'style' => $textStyle],
                ];

                $rowsXml[] = $this->buildRow($rowNum, 24, $cells);
                $rowNum++;
            }
            $lastDataRow = $rowNum - 1;
        }

        // Totals Row
        $totalsRow = $rowNum;
        $merges[] = "A{$totalsRow}:D{$totalsRow}";
        $merges[] = "H{$totalsRow}:L{$totalsRow}";
        $dueFormula = $records->isEmpty() ? null : "SUM(E{$firstDataRow}:E{$lastDataRow})";
        $paidFormula = $records->isEmpty() ? null : "SUM(F{$firstDataRow}:F{$lastDataRow})";
        $balFormula = $records->isEmpty() ? null : "SUM(G{$firstDataRow}:G{$lastDataRow})";

        $rowsXml[] = $this->buildRow($totalsRow, 26, [
            ['col' => 'A', 'type' => 'str', 'val' => "TOTAL ({$records->count()} " . ($records->count() === 1 ? 'Entry' : 'Entries') . ')', 'style' => 30],
            ['col' => 'B', 'type' => 'str', 'val' => '', 'style' => 30],
            ['col' => 'C', 'type' => 'str', 'val' => '', 'style' => 30],
            ['col' => 'D', 'type' => 'str', 'val' => '', 'style' => 30],
            ['col' => 'E', 'type' => 'num', 'val' => $totalDue, 'formula' => $dueFormula, 'style' => 31],
            ['col' => 'F', 'type' => 'num', 'val' => $totalPaid, 'formula' => $paidFormula, 'style' => 31],
            ['col' => 'G', 'type' => 'num', 'val' => $totalBal, 'formula' => $balFormula, 'style' => 31],
            ...$this->fillEmptyRange('H', 'L', 30),
        ]);

        // Spacer + Status Color Legend
        $spacerRow = $totalsRow + 1;
        $legendRow = $totalsRow + 2;
        $merges[] = "B{$legendRow}:C{$legendRow}";
        $merges[] = "D{$legendRow}:E{$legendRow}";
        $merges[] = "F{$legendRow}:G{$legendRow}";
        $merges[] = "H{$legendRow}:I{$legendRow}";
        $rowsXml[] = $this->buildRow($spacerRow, 12, []);
        $rowsXml[] = $this->buildRow($legendRow, 22, [
            ['col' => 'A', 'type' => 'str', 'val' => 'Status Guide:', 'style' => 32],
            ['col' => 'B', 'type' => 'str', 'val' => 'Paid — Full rent received', 'style' => 23],
            ['col' => 'C', 'type' => 'str', 'val' => '', 'style' => 23],
            ['col' => 'D', 'type' => 'str', 'val' => 'Pending — Within due date', 'style' => 24],
            ['col' => 'E', 'type' => 'str', 'val' => '', 'style' => 24],
            ['col' => 'F', 'type' => 'str', 'val' => 'Partial — Part payment made', 'style' => 25],
            ['col' => 'G', 'type' => 'str', 'val' => '', 'style' => 25],
            ['col' => 'H', 'type' => 'str', 'val' => 'Overdue — Past due date', 'style' => 26],
            ['col' => 'I', 'type' => 'str', 'val' => '', 'style' => 26],
        ]);

        $autoFilterRef = $records->isEmpty() ? 'A7:L7' : "A7:L{$lastDataRow}";
        $sheetXml = $this->buildSheetXml($colWidths, $rowsXml, $merges, $autoFilterRef);

        return $this->packageWorkbook($sheetXml);
    }

    private function packageWorkbook(string $sheetXml): string
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'nexrent_xlsx_');
        if ($tmpFile === false) {
            throw new RuntimeException('Unable to create temporary file for Excel export.');
        }

        try {
            $zip = new ZipArchive();
            if ($zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Unable to open ZipArchive for Excel export.');
            }

            $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
            $zip->addFromString('_rels/.rels', $this->rootRelsXml());
            $zip->addFromString('xl/workbook.xml', $this->workbookXml());
            $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml());
            $zip->addFromString('xl/styles.xml', $this->stylesXml());
            $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
            $zip->close();

            $binary = file_get_contents($tmpFile);
            if ($binary === false) {
                throw new RuntimeException('Unable to read generated Excel archive.');
            }

            return $binary;
        } finally {
            @unlink($tmpFile);
        }
    }

    private function toExcelDate(string $dateYmd): int
    {
        $epoch = Carbon::create(1899, 12, 30, 0, 0, 0, 'UTC');
        $target = Carbon::createFromFormat('Y-m-d', $dateYmd, 'UTC')->startOfDay();

        return (int) $epoch->diffInDays($target, false);
    }

    /**
     * @return array<int, array{col: string, type: string, val: string, style: int}>
     */
    private function fillEmptyRange(string $fromCol, string $toCol, int $style): array
    {
        $start = array_search($fromCol, self::COL_LETTERS, true);
        $end = array_search($toCol, self::COL_LETTERS, true);
        $out = [];
        for ($i = $start; $i <= $end; $i++) {
            $out[] = ['col' => self::COL_LETTERS[$i], 'type' => 'str', 'val' => '', 'style' => $style];
        }

        return $out;
    }

    /**
     * @param  array<int, array{col: string, type: string, val: string|int|float, style: int, formula?: string|null}>  $cells
     */
    private function buildRow(int $rowNum, int $height, array $cells): string
    {
        $xml = "<row r=\"{$rowNum}\" ht=\"{$height}\" customHeight=\"1\">";
        foreach ($cells as $cell) {
            $ref = $cell['col'] . $rowNum;
            $s = $cell['style'];
            if ($cell['type'] === 'num') {
                $formulaTag = ! empty($cell['formula']) ? '<f>' . $this->escXml($cell['formula']) . '</f>' : '';
                $xml .= "<c r=\"{$ref}\" s=\"{$s}\">{$formulaTag}<v>{$cell['val']}</v></c>";
            } else {
                $val = $this->escXml((string) $cell['val']);
                $xml .= "<c r=\"{$ref}\" s=\"{$s}\" t=\"inlineStr\"><is><t xml:space=\"preserve\">{$val}</t></is></c>";
            }
        }
        $xml .= '</row>';

        return $xml;
    }

    /**
     * @param  array<int, int|float>  $colWidths
     * @param  array<int, string>  $rowsXml
     * @param  array<int, string>  $merges
     */
    private function buildSheetXml(array $colWidths, array $rowsXml, array $merges, string $autoFilterRef): string
    {
        $colsXml = '';
        foreach ($colWidths as $idx => $width) {
            $colIndex = $idx + 1;
            $colsXml .= "<col min=\"{$colIndex}\" max=\"{$colIndex}\" width=\"{$width}\" customWidth=\"1\"/>";
        }

        $mergeXml = '';
        if (! empty($merges)) {
            $mergeXml = '<mergeCells count="' . count($merges) . '">';
            foreach ($merges as $ref) {
                $mergeXml .= "<mergeCell ref=\"{$ref}\"/>";
            }
            $mergeXml .= '</mergeCells>';
        }

        $rowsStr = implode('', $rowsXml);

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0" showGridLines="1"><pane ySplit="7" topLeftCell="A8" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="21"/>'
            . "<cols>{$colsXml}</cols>"
            . "<sheetData>{$rowsStr}</sheetData>"
            . "<autoFilter ref=\"{$autoFilterRef}\"/>"
            . $mergeXml
            . '<pageMargins left="0.5" right="0.5" top="0.6" bottom="0.6" header="0.3" footer="0.3"/>'
            . '<pageSetup orientation="landscape" paperSize="9"/>'
            . '</worksheet>';
    }

    private function escXml(string $value): string
    {
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $value) ?? '';

        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    private function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function workbookXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="Rent Statement" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>';
    }

    private function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    private function stylesXml(): string
    {
        // numFmts: 164 = INR currency, 165 = Date (05 Dec 2026), 166 = Percentage integer
        // Fonts:
        //  0: Base 10pt #0F172A
        //  1: Title 14pt Bold #FFFFFF
        //  2: Subtitle 10pt #1E40AF
        //  3: KPI Label 8.5pt Bold #64748B
        //  4: KPI Value Slate 11.5pt Bold #0F172A
        //  5: KPI Value Green 11.5pt Bold #166534
        //  6: KPI Value Amber 11.5pt Bold #92400E
        //  7: KPI Value Red 11.5pt Bold #991B1B
        //  8: KPI Value Blue 11.5pt Bold #1D4ED8
        //  9: Table Header 10.5pt Bold #FFFFFF
        // 10: Paid Badge 10pt Bold #166534
        // 11: Pending Badge 10pt Bold #92400E
        // 12: Partial Badge 10pt Bold #1E40AF
        // 13: Overdue Badge/Text 10pt Bold #991B1B
        // 14: Empty state 10pt Italic #64748B
        // 15: Totals 10.5pt Bold #0F172A
        // 16: Legend Label 9.5pt Bold #475569
        //
        // Fills (0=none, 1=gray125 mandatory):
        //  2: #0F172A (Dark Navy Title)
        //  3: #EFF6FF (Soft Cobalt Blue)
        //  4: #F8FAFC (Soft Cool Grey)
        //  5: #DCFCE7 (Paid Green)
        //  6: #FEF3C7 (Pending Amber)
        //  7: #FEE2E2 (Overdue Red)
        //  8: #1D4ED8 (Cobalt Table Header)
        //  9: #FFFFFF (White)
        // 10: #DBEAFE (Partial Soft Blue)
        //
        // Borders:
        //  0: none
        //  1: hairline #CBD5E1 all sides
        //  2: subtle #E2E8F0 all sides
        //  3: totals (top medium #1D4ED8, bottom double #1D4ED8, left/right thin #CBD5E1)
        //
        // CellXfs indices:
        //  0: default
        //  1: Title banner (font 1, fill 2)
        //  2: Subtitle banner (font 2, fill 3, border 2)
        //  3: KPI Label Neutral (font 3, fill 4, border 2)
        //  4: KPI Label Green (font 3, fill 5, border 2)
        //  5: KPI Label Amber (font 3, fill 6, border 2)
        //  6: KPI Label Red (font 3, fill 7, border 2)
        //  7: KPI Label Blue (font 3, fill 3, border 2)
        //  8: KPI Val Count (font 4, fill 4, border 2)
        //  9: KPI Val Expected INR (font 4, fill 4, border 2, numFmt 164)
        // 10: KPI Val Collected INR (font 5, fill 5, border 2, numFmt 164)
        // 11: KPI Val Overdue INR (font 7, fill 7, border 2, numFmt 164)
        // 12: KPI Val Pending INR (font 6, fill 6, border 2, numFmt 164)
        // 13: KPI Val Rate % (font 8, fill 3, border 2, numFmt 166)
        // 14: Table Header (font 9, fill 8, border 1, center)
        // 15: Body Text White (font 0, fill 9, border 2)
        // 16: Body Text Zebra (font 0, fill 4, border 2)
        // 17: Body Currency White (font 0, fill 9, border 2, numFmt 164, right)
        // 18: Body Currency Zebra (font 0, fill 4, border 2, numFmt 164, right)
        // 19: Body Date White (font 0, fill 9, border 2, numFmt 165, center)
        // 20: Body Date Zebra (font 0, fill 4, border 2, numFmt 165, center)
        // 21: Body Center White (font 0, fill 9, border 2, center)
        // 22: Body Center Zebra (font 0, fill 4, border 2, center)
        // 23: Status Paid (font 10, fill 5, border 2, center)
        // 24: Status Pending (font 11, fill 6, border 2, center)
        // 25: Status Partial (font 12, fill 10, border 2, center)
        // 26: Status Overdue (font 13, fill 7, border 2, center)
        // 27: Empty Row (font 14, fill 9, border 2, center)
        // 28: Overdue Balance Currency White (font 13, fill 9, border 2, numFmt 164, right)
        // 29: Overdue Balance Currency Zebra (font 13, fill 4, border 2, numFmt 164, right)
        // 30: Totals Label/Filler (font 15, fill 3, border 3)
        // 31: Totals Currency (font 15, fill 3, border 3, numFmt 164, right)
        // 32: Legend Heading (font 16, fill 0, border 0)

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="3">'
            . '<numFmt numFmtId="164" formatCode="&quot;₹&quot;#,##0"/>'
            . '<numFmt numFmtId="165" formatCode="dd mmm yyyy"/>'
            . '<numFmt numFmtId="166" formatCode="0&quot;%&quot;"/>'
            . '</numFmts>'
            . '<fonts count="17">'
            . '<font><sz val="10"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="14"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><sz val="10"/><color rgb="FF1E40AF"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="8.5"/><color rgb="FF64748B"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11.5"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11.5"/><color rgb="FF166534"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11.5"/><color rgb="FF92400E"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11.5"/><color rgb="FF991B1B"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11.5"/><color rgb="FF1D4ED8"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10.5"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FF166534"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FF92400E"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FF1E40AF"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FF991B1B"/><name val="Calibri"/></font>'
            . '<font><i/><sz val="10"/><color rgb="FF64748B"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10.5"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="9.5"/><color rgb="FF475569"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="11">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF0F172A"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFEFF6FF"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFDCFCE7"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFEF3C7"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFEE2E2"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF1D4ED8"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFFFFFF"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFDBEAFE"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="4">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FFCBD5E1"/></left><right style="thin"><color rgb="FFCBD5E1"/></right><top style="thin"><color rgb="FFCBD5E1"/></top><bottom style="thin"><color rgb="FFCBD5E1"/></bottom><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FFE2E8F0"/></left><right style="thin"><color rgb="FFE2E8F0"/></right><top style="thin"><color rgb="FFE2E8F0"/></top><bottom style="thin"><color rgb="FFE2E8F0"/></bottom><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FFCBD5E1"/></left><right style="thin"><color rgb="FFCBD5E1"/></right><top style="medium"><color rgb="FF1D4ED8"/></top><bottom style="double"><color rgb="FF1D4ED8"/></bottom><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="33">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="3" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>'
            . '<xf numFmtId="0" fontId="3" fillId="4" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="3" fillId="5" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="3" fillId="6" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="3" fillId="7" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="3" fillId="3" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="4" fillId="4" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="4" fillId="4" borderId="2" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="5" fillId="5" borderId="2" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="7" fillId="7" borderId="2" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="6" fillId="6" borderId="2" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="166" fontId="8" fillId="3" borderId="2" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="9" fillId="8" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="9" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1" indent="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="4" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1" indent="1"/></xf>'
            . '<xf numFmtId="164" fontId="0" fillId="9" borderId="2" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="0" fillId="4" borderId="2" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="165" fontId="0" fillId="9" borderId="2" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="165" fontId="0" fillId="4" borderId="2" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="9" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="4" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="10" fillId="5" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="11" fillId="6" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="12" fillId="10" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="13" fillId="7" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="14" fillId="9" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="13" fillId="9" borderId="2" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="13" fillId="4" borderId="2" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="15" fillId="3" borderId="3" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>'
            . '<xf numFmtId="164" fontId="15" fillId="3" borderId="3" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="16" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';
    }
}
