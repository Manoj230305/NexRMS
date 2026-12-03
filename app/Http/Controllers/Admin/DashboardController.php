<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BookingRequest;
use App\Models\Property;
use App\Models\RentPayment;
use App\Models\RentRecord;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $totalProps = Property::count();
        $availableProps = Property::where('status', 'Available')->count();
        $rentedProps = Property::where('status', 'Rented')->count();
        $activeTenants = Tenant::where('status', 'Active')->count();
        $pendingBookings = BookingRequest::where('status', 'Pending')->count();

        // Use current month if it has records, otherwise the latest cycle in DB
        $currentCycle = now()->format('Y-m');
        if (! RentRecord::where('billing_cycle', $currentCycle)->exists()) {
            $latestCycle = RentRecord::max('billing_cycle');
            if ($latestCycle) {
                $currentCycle = $latestCycle;
            }
        }

        $cycleLabel = Carbon::createFromFormat('Y-m', $currentCycle)->format('F Y');
        $currentRecords = RentRecord::with('payments')->where('billing_cycle', $currentCycle)->get();

        $expected = $currentRecords->sum('amount_due');
        $collected = $currentRecords->sum(fn ($r) => $r->amount_paid);
        $pendingOnly = $currentRecords->whereIn('status', ['Pending', 'Partial'])->sum(fn ($r) => $r->balance);
        $overdueOnly = $currentRecords->where('status', 'Overdue')->sum(fn ($r) => $r->balance);
        $totalPending = $pendingOnly + $overdueOnly;
        $pctCollected = $expected > 0 ? (int) round(($collected / $expected) * 100) : 0;

        // Last 6 billing cycles chart series
        $cycles = RentRecord::select('billing_cycle')
            ->distinct()
            ->orderByDesc('billing_cycle')
            ->take(6)
            ->pluck('billing_cycle')
            ->reverse()
            ->values();

        $chartSeries = $cycles->map(function (string $cyc) {
            $recs = RentRecord::with('payments')->where('billing_cycle', $cyc)->get();

            return [
                'cycle' => $cyc,
                'label' => Carbon::createFromFormat('Y-m', $cyc)->format('M'),
                'fullLabel' => Carbon::createFromFormat('Y-m', $cyc)->format('F Y'),
                'expected' => (float) $recs->sum('amount_due'),
                'paid' => (float) $recs->sum(fn ($r) => $r->amount_paid),
            ];
        })->all();

        $recentPayments = RentPayment::with(['rentRecord.tenant', 'rentRecord.property'])
            ->latest('payment_date')
            ->latest('id')
            ->take(5)
            ->get();

        // Synthesize recent activity timeline from real database events
        $activities = collect();
        foreach ($recentPayments->take(3) as $pay) {
            $activities->push([
                'type' => 'payment',
                'text' => e($pay->rentRecord?->tenant?->name ?? 'Tenant') . ' paid ₹' . number_format($pay->amount, 0) . ' via ' . e($pay->payment_method) . ' for ' . e($pay->rentRecord?->property?->name ?? 'property') . '.',
                'time' => $pay->payment_date?->format('d M Y') ?? '',
                'sort' => $pay->created_at?->timestamp ?? 0,
            ]);
        }
        foreach (BookingRequest::with('property')->latest()->take(2)->get() as $bk) {
            $activities->push([
                'type' => 'alert',
                'text' => 'Booking request ' . e($bk->reference_no) . ' from ' . e($bk->customer_name) . ' (' . e($bk->status) . ').',
                'time' => $bk->created_at?->format('d M Y') ?? '',
                'sort' => $bk->created_at?->timestamp ?? 0,
            ]);
        }

        return view('admin.dashboard', [
            'activePage' => 'dashboard',
            'cycleLabel' => $cycleLabel,
            'kpis' => [
                'expected' => $expected,
                'collected' => $collected,
                'pendingOnly' => $pendingOnly,
                'overdueOnly' => $overdueOnly,
                'totalPending' => $totalPending,
                'pctCollected' => $pctCollected,
                'totalProps' => $totalProps,
                'availableProps' => $availableProps,
                'rentedProps' => $rentedProps,
                'occupancyPct' => $totalProps > 0 ? (int) round(($rentedProps / $totalProps) * 100) : 0,
                'activeTenants' => $activeTenants,
                'pendingBookings' => $pendingBookings,
            ],
            'chartSeries' => $chartSeries,
            'activities' => $activities->sortByDesc('sort')->take(5)->values(),
            'recentPayments' => $recentPayments,
        ]);
    }
}
