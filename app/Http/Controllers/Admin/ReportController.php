<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\RentRecord;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $availableCycles = RentRecord::select('billing_cycle')
            ->distinct()
            ->orderByDesc('billing_cycle')
            ->pluck('billing_cycle')
            ->all();

        $defaultPeriod = $availableCycles[0] ?? now()->format('Y-m');
        $period = (string) $request->query('period', $defaultPeriod);

        $recordsQuery = RentRecord::with(['tenant', 'property', 'payments']);
        if ($period !== 'ALL') {
            $recordsQuery->where('billing_cycle', $period);
        }
        $records = $recordsQuery->orderByDesc('billing_cycle')->orderBy('due_date')->get();

        $periodLabel = $period === 'ALL'
            ? 'All Months'
            : Carbon::createFromFormat('Y-m', $period)->format('F Y');

        // 1. Rent Summary (computed dynamically from rent_records & rent_payments)
        $expected = $records->sum('amount_due');
        $collected = $records->sum(fn ($r) => $r->amount_paid);
        $pending = $records->whereIn('status', ['Pending', 'Partial'])->sum(fn ($r) => $r->balance);
        $overdue = $records->where('status', 'Overdue')->sum(fn ($r) => $r->balance);
        $collectionRate = $expected > 0 ? (int) round(($collected / $expected) * 100) : 0;

        // 2. Property Summary
        $totalProps = Property::count();
        $rentedProps = Property::where('status', 'Rented')->count();
        $availableProps = Property::where('status', 'Available')->count();
        $occupancyPct = $totalProps > 0 ? (int) round(($rentedProps / $totalProps) * 100) : 0;
        $fullPotential = (float) Property::sum('monthly_rent');

        // 3. Tenant Summary
        $activeTenants = Tenant::where('status', 'Active')->get();
        $activeCount = $activeTenants->count();
        $totalTenantRent = (float) $activeTenants->sum('monthly_rent');
        $avgRent = $activeCount > 0 ? (int) round($totalTenantRent / $activeCount) : 0;
        $totalDeposits = (float) $activeTenants->sum('security_deposit');
        $expiringSoon = $activeTenants->filter(function ($t) {
            return $t->end_date && $t->end_date->lte(now()->addDays(90));
        })->count();

        // 4. Monthly Income Chart (last 6 cycles)
        $chartCycles = collect($availableCycles)->take(6)->reverse()->values();
        $chartSeries = $chartCycles->map(function (string $cyc) {
            $recs = RentRecord::with('payments')->where('billing_cycle', $cyc)->get();

            return [
                'cycle' => $cyc,
                'label' => Carbon::createFromFormat('Y-m', $cyc)->format('M'),
                'fullLabel' => Carbon::createFromFormat('Y-m', $cyc)->format('F Y'),
                'expected' => (float) $recs->sum('amount_due'),
                'paid' => (float) $recs->sum(fn ($r) => $r->amount_paid),
            ];
        })->all();

        return view('admin.reports.index', [
            'activePage' => 'reports',
            'availableCycles' => $availableCycles,
            'period' => $period,
            'periodLabel' => $periodLabel,
            'records' => $records,
            'rentSummary' => [
                'expected' => $expected,
                'collected' => $collected,
                'pending' => $pending,
                'overdue' => $overdue,
                'collectionRate' => $collectionRate,
            ],
            'propertySummary' => [
                'total' => $totalProps,
                'rented' => $rentedProps,
                'available' => $availableProps,
                'occupancyPct' => $occupancyPct,
                'fullPotential' => $fullPotential,
            ],
            'tenantSummary' => [
                'activeCount' => $activeCount,
                'avgRent' => $avgRent,
                'totalRent' => $totalTenantRent,
                'totalDeposits' => $totalDeposits,
                'expiringSoon' => $expiringSoon,
            ],
            'chartSeries' => $chartSeries,
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $period = (string) $request->query('period', 'ALL');

        $recordsQuery = RentRecord::with(['tenant', 'property', 'payments']);
        if ($period !== 'ALL') {
            $recordsQuery->where('billing_cycle', $period);
        }
        $records = $recordsQuery->orderByDesc('billing_cycle')->orderBy('due_date')->get();

        $filename = 'rentnest-report-' . strtolower($period) . '.csv';

        return response()->streamDownload(function () use ($records) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'Cycle',
                'Tenant',
                'Property',
                'Location',
                'Amount Due (INR)',
                'Amount Paid (INR)',
                'Balance (INR)',
                'Due Date',
                'Status',
                'Last Payment Date',
                'Payment Method',
                'Reference',
            ]);

            foreach ($records as $rec) {
                $latest = $rec->payments->first();
                fputcsv($out, [
                    Carbon::createFromFormat('Y-m', $rec->billing_cycle)->format('F Y'),
                    $rec->tenant?->name ?? 'Tenant',
                    $rec->property?->name ?? 'Property',
                    $rec->property?->location ?? '',
                    $rec->amount_due,
                    $rec->amount_paid,
                    $rec->balance,
                    $rec->due_date?->toDateString() ?? '',
                    $rec->status,
                    $latest?->payment_date?->toDateString() ?? '',
                    $latest?->payment_method ?? '',
                    $latest?->reference ?? '',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
