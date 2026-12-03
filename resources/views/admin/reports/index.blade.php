@extends('layouts.admin')

@section('title', 'Reports — NexRent Admin Portal')
@section('page', 'reports')
@section('page_title', 'Reports')
@section('breadcrumb', 'NexRent / Reports')

@section('content')
<div class="page-header">
  <div>
    <h2>Rental &amp; Income Reports</h2>
    <p>Analyze live rent collection, occupancy rates, and download styled Excel statements.</p>
  </div>
  <div class="page-actions">
    <form method="GET" action="{{ route('admin.reports.index') }}" style="display:inline-flex;gap:10px;align-items:center;">
      <select name="period" id="reportPeriodFilter" class="filter-select" aria-label="Select report month or all" onchange="this.form.submit()">
        @foreach($availableCycles as $cyc)
          <option value="{{ $cyc }}" @selected($period === $cyc)>
            {{ \Carbon\Carbon::createFromFormat('Y-m', $cyc)->format('F Y') }}
          </option>
        @endforeach
        <option value="ALL" @selected($period === 'ALL')>All Months</option>
      </select>
      <button type="submit" class="btn btn-soft">Generate Report</button>
    </form>
    <a href="{{ route('admin.reports.export', ['period' => $period]) }}" class="btn btn-primary">Download Excel</a>
  </div>
</div>

<!-- Rent Summary KPIs -->
<section class="kpi-grid kpi-grid-4" aria-label="Report rent summary">
  <div class="kpi-card">
    <div class="kpi-card-top"><span class="kpi-label">Expected Rent</span></div>
    <div class="kpi-value">₹{{ number_format($rentSummary['expected'], 0) }}</div>
    <div class="kpi-meta">{{ $records->count() }} billing entries</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card-top">
      <span class="kpi-label">Collected Rent</span>
      <span class="kpi-tag">{{ $rentSummary['collectionRate'] }}%</span>
    </div>
    <div class="kpi-value">₹{{ number_format($rentSummary['collected'], 0) }}</div>
    <div class="kpi-meta">Collection rate</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card-top">
      <span class="kpi-label">Pending Rent</span>
      <span class="kpi-tag warn">Due</span>
    </div>
    <div class="kpi-value">₹{{ number_format($rentSummary['pending'], 0) }}</div>
    <div class="kpi-meta">Remaining within due window</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-card-top">
      <span class="kpi-label">Overdue Rent</span>
      <span class="kpi-tag {{ $rentSummary['overdue'] > 0 ? 'danger' : '' }}">{{ $rentSummary['overdue'] > 0 ? 'Overdue' : 'Clear' }}</span>
    </div>
    <div class="kpi-value">₹{{ number_format($rentSummary['overdue'], 0) }}</div>
    <div class="kpi-meta">{{ $rentSummary['overdue'] > 0 ? 'Requires follow-up' : 'Zero overdue balance' }}</div>
  </div>
</section>

<!-- Property Summary + Tenant Summary -->
<section class="two-col-grid">
  <div class="card">
    <div class="card-header">
      <div>
        <h3 class="card-title">Property Summary</h3>
        <p class="card-subtitle">Portfolio unit availability &amp; earning potential</p>
      </div>
    </div>
    <div class="card-body">
      <div class="summary-list">
        <div class="summary-row"><span>Total Properties</span><strong>{{ $propertySummary['total'] }}</strong></div>
        <div class="summary-row"><span>Rented Properties</span><strong>{{ $propertySummary['rented'] }}</strong></div>
        <div class="summary-row"><span>Available Properties</span><strong>{{ $propertySummary['available'] }}</strong></div>
        <div class="summary-row"><span>Occupancy Rate</span><strong>{{ $propertySummary['occupancyPct'] }}%</strong></div>
        <div class="summary-row"><span>Full Monthly Rent Potential</span><strong>₹{{ number_format($propertySummary['fullPotential'], 0) }}</strong></div>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <div>
        <h3 class="card-title">Tenant Summary</h3>
        <p class="card-subtitle">Active agreements &amp; held security deposits</p>
      </div>
    </div>
    <div class="card-body">
      <div class="summary-list">
        <div class="summary-row"><span>Active Tenants</span><strong>{{ $tenantSummary['activeCount'] }}</strong></div>
        <div class="summary-row"><span>Average Monthly Rent</span><strong>₹{{ number_format($tenantSummary['avgRent'], 0) }}</strong></div>
        <div class="summary-row"><span>Active Monthly Billing</span><strong>₹{{ number_format($tenantSummary['totalRent'], 0) }}</strong></div>
        <div class="summary-row"><span>Security Deposits Held</span><strong>₹{{ number_format($tenantSummary['totalDeposits'], 0) }}</strong></div>
        <div class="summary-row"><span>Leases Ending Within 90 Days</span><strong>{{ $tenantSummary['expiringSoon'] }}</strong></div>
      </div>
    </div>
  </div>
</section>

<!-- Monthly Income Chart + Property Occupancy Chart -->
<section class="two-col-grid">
  <div class="card">
    <div class="card-header">
      <div>
        <h3 class="card-title">Monthly Income Chart</h3>
        <p class="card-subtitle">Expected vs collected rent across recent cycles</p>
      </div>
      <div class="chart-legend">
        <span class="legend-item"><span class="legend-swatch" style="background:#cbd5e1;"></span>Expected</span>
        <span class="legend-item"><span class="legend-swatch" style="background:#2563eb;"></span>Collected</span>
      </div>
    </div>
    <div class="card-body">
      <div class="svg-chart-wrap">
        @include('admin.partials.rent-bar-chart', ['series' => $chartSeries, 'highlightCycle' => $period === 'ALL' ? null : $period])
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <div>
        <h3 class="card-title">Property Occupancy Chart</h3>
        <p class="card-subtitle">Current split between rented and available units</p>
      </div>
    </div>
    <div class="card-body">
      @php
        $radius = 64;
        $circumference = 2 * pi() * $radius;
        $rentedArc = $propertySummary['total'] > 0 ? ($propertySummary['rented'] / $propertySummary['total']) * $circumference : 0;
        $availArc = $circumference - $rentedArc;
      @endphp
      <div class="occupancy-chart-wrap">
        <svg class="donut-svg" viewBox="0 0 180 180" aria-label="Property occupancy chart">
          <circle cx="90" cy="90" r="{{ $radius }}" fill="none" stroke="#cbd5e1" stroke-width="22" />
          <circle
            cx="90"
            cy="90"
            r="{{ $radius }}"
            fill="none"
            stroke="#2563eb"
            stroke-width="22"
            stroke-dasharray="{{ number_format($rentedArc, 1, '.', '') }} {{ number_format($availArc, 1, '.', '') }}"
            transform="rotate(-90 90 90)"
            stroke-linecap="round"
          />
          <text x="90" y="84" text-anchor="middle" font-size="26" font-weight="700" fill="#0f172a">{{ $propertySummary['occupancyPct'] }}%</text>
          <text x="90" y="106" text-anchor="middle" font-size="12" font-weight="500" fill="#64748b">Occupied</text>
        </svg>

        <div class="occupancy-legend">
          <div class="occupancy-stat-row">
            <span class="legend-item"><span class="legend-swatch" style="background:#2563eb;"></span> Rented Properties</span>
            <strong>{{ $propertySummary['rented'] }}</strong>
          </div>
          <div class="occupancy-stat-row">
            <span class="legend-item"><span class="legend-swatch" style="background:#cbd5e1;"></span> Available Properties</span>
            <strong>{{ $propertySummary['available'] }}</strong>
          </div>
          <div class="occupancy-stat-row">
            <span>Total Units</span>
            <strong>{{ $propertySummary['total'] }}</strong>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Detailed Statement Preview -->
<section class="card">
  <div class="card-header">
    <div>
      <h3 class="card-title">Statement Breakdown</h3>
      <p class="card-subtitle">Period: <span class="font-semibold text-primary">{{ $periodLabel }}</span></p>
    </div>
  </div>
  <div class="table-responsive">
    <table class="data-table">
      <thead>
        <tr>
          <th>Cycle</th>
          <th>Tenant</th>
          <th>Property</th>
          <th>Amount Due</th>
          <th>Amount Paid</th>
          <th>Due Date</th>
          <th>Status</th>
          <th>Method</th>
        </tr>
      </thead>
      <tbody>
        @forelse($records as $rec)
          @php
            $badgeClass = match($rec->status) {
              'Paid' => 'badge-paid',
              'Partial' => 'badge-rented',
              'Overdue' => 'badge-overdue',
              default => 'badge-pending',
            };
            $latestPay = $rec->payments->first();
          @endphp
          <tr>
            <td>{{ \Carbon\Carbon::createFromFormat('Y-m', $rec->billing_cycle)->format('F Y') }}</td>
            <td class="font-medium" style="color:var(--text-primary);">{{ $rec->tenant?->name ?? 'Tenant' }}</td>
            <td>{{ $rec->property?->name ?? 'Property' }}</td>
            <td class="font-semibold" style="color:var(--text-primary);">₹{{ number_format($rec->amount_due, 0) }}</td>
            <td>₹{{ number_format($rec->amount_paid, 0) }}</td>
            <td>{{ $rec->due_date?->format('d M Y') }}</td>
            <td><span class="badge {{ $badgeClass }}">{{ $rec->status }}</span></td>
            <td>{{ $latestPay?->payment_method ?? '—' }}</td>
          </tr>
        @empty
          <tr>
            <td colspan="8" class="text-muted" style="text-align:center;padding:24px;">No rent records found for this period.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
</section>
@endsection
