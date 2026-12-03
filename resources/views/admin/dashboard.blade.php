@extends('layouts.admin')

@section('title', 'Dashboard — RentNest Admin Portal')
@section('page', 'dashboard')
@section('page_title', 'Dashboard')
@section('breadcrumb', 'RentNest / Overview')

@section('content')
<div class="page-header">
  <div>
    <h2>Portfolio Overview</h2>
    <p>Real-time snapshot of unit availability, active leases, and monthly rent cashflow.</p>
  </div>
  <div class="page-actions">
    <a href="{{ route('admin.reports.index') }}" class="btn btn-secondary">View Reports</a>
    <a href="{{ route('admin.rent.index', ['action' => 'record']) }}" class="btn btn-primary">+ Record Payment</a>
  </div>
</div>

<!-- Bento Overview: Cashflow Spotlight + 6 Portfolio Metrics -->
<section class="bento-overview" aria-label="Portfolio summary metrics">
  <div class="spotlight-card">
    <div>
      <div class="spotlight-top">
        <span class="spotlight-eyebrow">Monthly Rent Collected</span>
        <span class="spotlight-cycle-pill">{{ $cycleLabel }}</span>
      </div>
      <div class="spotlight-amount">₹{{ number_format($kpis['collected'], 0) }}</div>
      <div class="spotlight-sub">of ₹{{ number_format($kpis['expected'], 0) }} expected ({{ $kpis['pctCollected'] }}% settled)</div>
      <div class="spotlight-progress-track">
        <div class="spotlight-progress-fill" style="width: {{ $kpis['pctCollected'] }}%;"></div>
      </div>
    </div>
    <div class="spotlight-footer">
      <span style="font-size:0.8rem;color:#dbeafe;">₹{{ number_format($kpis['totalPending'], 0) }} remaining this cycle</span>
      <a href="{{ route('admin.rent.index', ['action' => 'record']) }}" class="btn btn-glass btn-sm">+ Record Payment</a>
    </div>
  </div>

  <div class="kpi-bento-grid">
    <div class="kpi-card">
      <div class="kpi-card-top">
        <span class="kpi-label">Total Properties</span>
      </div>
      <div class="kpi-value">{{ $kpis['totalProps'] }}</div>
      <div class="kpi-meta">{{ $kpis['rentedProps'] }} rented · {{ $kpis['availableProps'] }} open</div>
    </div>

    <div class="kpi-card">
      <div class="kpi-card-top">
        <span class="kpi-label">Available Properties</span>
        <span class="kpi-tag">Ready</span>
      </div>
      <div class="kpi-value">{{ $kpis['availableProps'] }}</div>
      <div class="kpi-meta">Eligible for tenant assignment</div>
    </div>

    <div class="kpi-card">
      <div class="kpi-card-top">
        <span class="kpi-label">Rented Properties</span>
      </div>
      <div class="kpi-value">{{ $kpis['rentedProps'] }}</div>
      <div class="kpi-meta">{{ $kpis['occupancyPct'] }}% portfolio occupancy</div>
    </div>

    <div class="kpi-card">
      <div class="kpi-card-top">
        <span class="kpi-label">Active Tenants</span>
      </div>
      <div class="kpi-value">{{ $kpis['activeTenants'] }}</div>
      <div class="kpi-meta">{{ $kpis['pendingBookings'] }} pending booking request(s)</div>
    </div>

    <div class="kpi-card">
      <div class="kpi-card-top">
        <span class="kpi-label">Pending Rent</span>
        <span class="kpi-tag warn">Upcoming</span>
      </div>
      <div class="kpi-value">₹{{ number_format($kpis['totalPending'], 0) }}</div>
      <div class="kpi-meta">₹{{ number_format($kpis['pendingOnly'], 0) }} due · ₹{{ number_format($kpis['overdueOnly'], 0) }} overdue</div>
    </div>

    <div class="kpi-card">
      <div class="kpi-card-top">
        <span class="kpi-label">Overdue Balance</span>
        <span class="kpi-tag {{ $kpis['overdueOnly'] > 0 ? 'danger' : '' }}">{{ $kpis['overdueOnly'] > 0 ? 'Action' : 'Clear' }}</span>
      </div>
      <div class="kpi-value">₹{{ number_format($kpis['overdueOnly'], 0) }}</div>
      <div class="kpi-meta">{{ $kpis['overdueOnly'] > 0 ? 'Follow-up recommended' : 'No overdue accounts' }}</div>
    </div>
  </div>
</section>

<!-- Quick Links Strip -->
<section class="card quick-links-bar" aria-label="Quick actions">
  <div class="quick-links-info">
    <h3>Quick Actions</h3>
    <p>Jump straight to property onboarding, tenant assignment, or offline rent entry.</p>
  </div>
  <div class="quick-links-actions">
    <a href="{{ route('admin.properties.create') }}" class="btn btn-soft">+ Add Property</a>
    <a href="{{ route('admin.tenants.create') }}" class="btn btn-soft">+ Add Tenant</a>
    <a href="{{ route('admin.bookings.index') }}" class="btn btn-soft">Review Bookings ({{ $kpis['pendingBookings'] }})</a>
    <a href="{{ route('admin.rent.index', ['action' => 'record']) }}" class="btn btn-primary">+ Record Payment</a>
  </div>
</section>

<!-- Analytical Chart + Activity Timeline -->
<section class="dashboard-grid">
  <div class="card">
    <div class="card-header">
      <div>
        <h3 class="card-title">Monthly Rent Collection</h3>
        <p class="card-subtitle">Expected vs collected rent across recent months</p>
      </div>
      <div class="chart-legend">
        <span class="legend-item">
          <span class="legend-swatch" style="background:#cbd5e1;"></span>
          Expected
        </span>
        <span class="legend-item">
          <span class="legend-swatch" style="background:#2563eb;"></span>
          Collected
        </span>
      </div>
    </div>
    <div class="card-body">
      <div class="svg-chart-wrap" aria-label="Monthly rent collection chart">
        @include('admin.partials.rent-bar-chart', ['series' => $chartSeries])
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <div>
        <h3 class="card-title">Recent Activities</h3>
        <p class="card-subtitle">Latest updates across properties, bookings &amp; rent</p>
      </div>
    </div>
    <div class="card-body">
      <div class="activity-list">
        @forelse($activities as $act)
          <div class="activity-item">
            <div class="activity-icon {{ $act['type'] === 'alert' ? 'amber' : '' }}">
              @if($act['type'] === 'alert')
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
              @else
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
              @endif
            </div>
            <div>
              <div class="activity-text">{{ $act['text'] }}</div>
              <div class="activity-time">{{ $act['time'] }}</div>
            </div>
          </div>
        @empty
          <p class="text-muted">No recent activity yet.</p>
        @endforelse
      </div>
    </div>
  </div>
</section>

<!-- Recent Rent Payments -->
<section class="card">
  <div class="card-header">
    <div>
      <h3 class="card-title">Recent Rent Payments</h3>
      <p class="card-subtitle">Latest settled payments in your ledger</p>
    </div>
    <a href="{{ route('admin.rent.index') }}" class="btn btn-secondary btn-sm">Open Rent Ledger</a>
  </div>
  <div class="table-responsive">
    <table class="data-table">
      <thead>
        <tr>
          <th>Tenant</th>
          <th>Property</th>
          <th>Payment Date</th>
          <th>Method</th>
          <th>Amount</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        @forelse($recentPayments as $pay)
          <tr>
            <td>
              <span class="cell-title">{{ $pay->rentRecord?->tenant?->name ?? 'Tenant' }}</span>
              <span class="cell-sub">{{ $pay->reference ?: 'Payment received' }}</span>
            </td>
            <td>{{ $pay->rentRecord?->property?->name ?? 'Property' }}</td>
            <td>{{ $pay->payment_date?->format('d M Y') }}</td>
            <td><span class="badge badge-neutral">{{ $pay->payment_method }}</span></td>
            <td class="font-semibold" style="color:var(--text-primary);">₹{{ number_format($pay->amount, 0) }}</td>
            <td><span class="badge badge-paid">Received</span></td>
          </tr>
        @empty
          <tr>
            <td colspan="6" class="text-muted" style="text-align:center;padding:24px;">No payments recorded yet.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
</section>
@endsection
