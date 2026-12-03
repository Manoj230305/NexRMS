<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RentPayment;
use App\Models\RentRecord;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RentController extends Controller
{
    public function index(Request $request): View
    {
        $this->refreshOverdueStatuses();

        $availableCycles = RentRecord::select('billing_cycle')
            ->distinct()
            ->orderByDesc('billing_cycle')
            ->pluck('billing_cycle')
            ->all();

        $currentCycle = now()->format('Y-m');
        if (! in_array($currentCycle, $availableCycles, true)) {
            array_unshift($availableCycles, $currentCycle);
        }

        $defaultCycle = $availableCycles[0] ?? $currentCycle;
        $cycle = (string) $request->query('cycle', $defaultCycle);
        $status = (string) $request->query('status', 'All');
        $q = trim((string) $request->query('q', ''));

        $cycleQuery = RentRecord::with(['tenant', 'property', 'payments']);
        if ($cycle !== 'ALL') {
            $cycleQuery->where('billing_cycle', $cycle);
        }

        $cycleRecords = $cycleQuery->orderByDesc('billing_cycle')->orderBy('due_date')->get();

        // KPIs computed from all records in selected cycle (before search/status filter)
        $expected = $cycleRecords->sum('amount_due');
        $collected = $cycleRecords->sum(fn ($r) => $r->amount_paid);
        $pendingBalance = $cycleRecords
            ->whereIn('status', ['Pending', 'Partial'])
            ->sum(fn ($r) => $r->balance);
        $overdueBalance = $cycleRecords
            ->where('status', 'Overdue')
            ->sum(fn ($r) => $r->balance);

        $filtered = $cycleRecords->filter(function (RentRecord $rec) use ($status, $q) {
            if ($status !== 'All' && $rec->status !== $status) {
                return false;
            }
            if ($q !== '') {
                $needle = mb_strtolower($q);
                $tName = mb_strtolower($rec->tenant?->name ?? '');
                $pName = mb_strtolower($rec->property?->name ?? '');
                $refs = mb_strtolower($rec->payments->pluck('reference')->implode(' '));
                if (! str_contains($tName, $needle) && ! str_contains($pName, $needle) && ! str_contains($refs, $needle)) {
                    return false;
                }
            }

            return true;
        })->values();

        $unpaidRecords = RentRecord::with(['tenant', 'property', 'payments'])
            ->whereIn('status', ['Pending', 'Partial', 'Overdue'])
            ->orderByDesc('billing_cycle')
            ->get();

        $activeTenants = Tenant::with('property')
            ->where('status', 'Active')
            ->orderBy('name')
            ->get();

        return view('admin.rent.index', [
            'activePage' => 'rent',
            'records' => $filtered,
            'cycleTotalCount' => $cycleRecords->count(),
            'availableCycles' => $availableCycles,
            'selectedCycle' => $cycle,
            'filters' => [
                'q' => $q,
                'status' => $status,
                'cycle' => $cycle,
            ],
            'kpis' => [
                'expected' => $expected,
                'collected' => $collected,
                'pending' => $pendingBalance,
                'overdue' => $overdueBalance,
                'pct' => $expected > 0 ? (int) round(($collected / $expected) * 100) : 0,
            ],
            'unpaidRecords' => $unpaidRecords,
            'activeTenants' => $activeTenants,
            'openRecordModal' => $request->query('action') === 'record',
        ]);
    }

    public function generateCycle(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'billing_cycle' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'due_day' => ['required', 'integer', 'min:1', 'max:28'],
        ]);

        $cycle = $data['billing_cycle'];
        $dueDate = Carbon::createFromFormat('Y-m-d', $cycle . '-' . str_pad((string) $data['due_day'], 2, '0', STR_PAD_LEFT));
        $activeTenants = Tenant::where('status', 'Active')->get();

        $created = 0;
        DB::transaction(function () use ($activeTenants, $cycle, $dueDate, &$created) {
            foreach ($activeTenants as $tenant) {
                $exists = RentRecord::where('tenant_id', $tenant->id)
                    ->where('billing_cycle', $cycle)
                    ->exists();

                if (! $exists) {
                    RentRecord::create([
                        'tenant_id' => $tenant->id,
                        'property_id' => $tenant->property_id,
                        'billing_cycle' => $cycle,
                        'due_date' => $dueDate->toDateString(),
                        'amount_due' => $tenant->monthly_rent,
                        'status' => $dueDate->lt(now()->startOfDay()) ? 'Overdue' : 'Pending',
                    ]);
                    $created++;
                }
            }
        });

        $msg = $created > 0
            ? "Generated {$created} monthly rent record(s) for " . Carbon::createFromFormat('Y-m', $cycle)->format('F Y') . '.'
            : 'All active tenants already have rent records for ' . Carbon::createFromFormat('Y-m', $cycle)->format('F Y') . '.';

        return redirect()
            ->route('admin.rent.index', ['cycle' => $cycle])
            ->with('success', $msg);
    }

    public function storeRecord(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tenant_id' => ['required', 'exists:tenants,id'],
            'billing_cycle' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'due_date' => ['required', 'date'],
            'amount_due' => ['required', 'numeric', 'min:1'],
        ]);

        $tenant = Tenant::findOrFail($data['tenant_id']);

        $duplicate = RentRecord::where('tenant_id', $tenant->id)
            ->where('billing_cycle', $data['billing_cycle'])
            ->exists();

        if ($duplicate) {
            return back()->with('error', 'A rent record already exists for this tenant in ' . $data['billing_cycle'] . '.');
        }

        $dueDate = Carbon::parse($data['due_date']);
        RentRecord::create([
            'tenant_id' => $tenant->id,
            'property_id' => $tenant->property_id,
            'billing_cycle' => $data['billing_cycle'],
            'due_date' => $dueDate->toDateString(),
            'amount_due' => $data['amount_due'],
            'status' => $dueDate->lt(now()->startOfDay()) ? 'Overdue' : 'Pending',
        ]);

        return redirect()
            ->route('admin.rent.index', ['cycle' => $data['billing_cycle']])
            ->with('success', "Rent record created for {$tenant->name}.");
    }

    public function recordPayment(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'rent_record_id' => ['required', 'integer', 'exists:rent_records,id'],
            'amount' => ['required', 'numeric', 'min:1'],
            'payment_date' => ['required', 'date'],
            'payment_method' => ['required', Rule::in(['UPI', 'Bank Transfer', 'Cash'])],
            'reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $error = DB::transaction(function () use ($data) {
            $record = RentRecord::with('payments')->lockForUpdate()->findOrFail($data['rent_record_id']);
            $remaining = $record->balance;

            if ($remaining <= 0) {
                return 'This rent record is already paid in full.';
            }

            if ((float) $data['amount'] > $remaining) {
                return 'Payment amount (₹' . number_format((float) $data['amount'], 0) . ') exceeds the remaining balance (₹' . number_format($remaining, 0) . ').';
            }

            RentPayment::create([
                'rent_record_id' => $record->id,
                'amount' => $data['amount'],
                'payment_date' => $data['payment_date'],
                'payment_method' => $data['payment_method'],
                'reference' => $data['reference'] ?: $data['payment_method'] . ' payment',
                'notes' => $data['notes'] ?? null,
            ]);

            $record->recalculateStatus();

            return null;
        });

        if ($error) {
            return back()->with('error', $error)->withInput();
        }

        return redirect()
            ->route('admin.rent.index', ['cycle' => $request->input('redirect_cycle', now()->format('Y-m'))])
            ->with('success', 'Rent payment recorded successfully.');
    }

    private function refreshOverdueStatuses(): void
    {
        $today = now()->toDateString();

        RentRecord::whereIn('status', ['Pending', 'Partial'])
            ->whereDate('due_date', '<', $today)
            ->update(['status' => 'Overdue']);
    }
}
