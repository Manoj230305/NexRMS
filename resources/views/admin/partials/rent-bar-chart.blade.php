@php
  $series = $series ?? [];
  $highlightCycle = $highlightCycle ?? null;
  $maxSeries = collect($series)->map(fn($d) => max($d['expected'], $d['paid']))->max() ?? 25000;
  $rawMax = max($maxSeries, 25000);
  $maxVal = ceil($rawMax / 25000) * 25000;

  $svgW = 620;
  $svgH = 240;
  $padL = 54;
  $padR = 16;
  $padT = 22;
  $padB = 34;
  $plotW = $svgW - $padL - $padR;
  $plotH = $svgH - $padT - $padB;
  $count = max(count($series), 1);
  $colW = $plotW / $count;
  $barW = 18;
  $gap = 6;
@endphp

@if(empty($series))
  <div class="empty-state" style="padding:36px 16px;">
    <p class="text-muted" style="margin:0;">No rent collection cycles recorded yet. Monthly charts will appear once rent cycles are generated.</p>
  </div>
@else
  <svg class="svg-bar-chart" viewBox="0 0 {{ $svgW }} {{ $svgH }}" role="img" aria-label="Monthly rent collection chart">
    @foreach([0, 0.25, 0.5, 0.75, 1] as $ratio)
      @php
        $y = $padT + $plotH * (1 - $ratio);
        $val = round($maxVal * $ratio);
        $label = $val == 0 ? '₹0' : '₹' . round($val / 1000) . 'k';
      @endphp
      <line x1="{{ $padL }}" y1="{{ number_format($y, 1, '.', '') }}" x2="{{ $svgW - $padR }}" y2="{{ number_format($y, 1, '.', '') }}" stroke="#e6ebf2" stroke-dasharray="{{ $ratio == 0 ? '0' : '4 4' }}" />
      <text x="{{ $padL - 10 }}" y="{{ number_format($y + 4, 1, '.', '') }}" text-anchor="end" font-size="11" fill="#94a3b8" font-weight="500">{{ $label }}</text>
    @endforeach

    @foreach($series as $idx => $d)
      @php
        $cx = $padL + $colW * $idx + $colW / 2;
        $expH = max(4, ($d['expected'] / $maxVal) * $plotH);
        $paidH = max(4, ($d['paid'] / $maxVal) * $plotH);
        $expY = $padT + $plotH - $expH;
        $paidY = $padT + $plotH - $paidH;
        $isHighlighted = $highlightCycle && $highlightCycle === $d['cycle'];
      @endphp
      <g class="chart-bar-group">
        <title>{{ $d['fullLabel'] }}: Collected ₹{{ number_format($d['paid'], 0) }} / Expected ₹{{ number_format($d['expected'], 0) }}</title>
        @if($isHighlighted)
          <rect x="{{ number_format($cx - 32, 1, '.', '') }}" y="{{ $padT - 6 }}" width="64" height="{{ $plotH + 10 }}" rx="8" fill="#eff6ff" />
        @endif
        <rect x="{{ number_format($cx - $barW - $gap / 2, 1, '.', '') }}" y="{{ number_format($expY, 1, '.', '') }}" width="{{ $barW }}" height="{{ number_format($expH, 1, '.', '') }}" rx="5" fill="#cbd5e1" />
        <rect x="{{ number_format($cx + $gap / 2, 1, '.', '') }}" y="{{ number_format($paidY, 1, '.', '') }}" width="{{ $barW }}" height="{{ number_format($paidH, 1, '.', '') }}" rx="5" fill="#2563eb" />
        <text x="{{ number_format($cx, 1, '.', '') }}" y="{{ number_format($paidY - 7, 1, '.', '') }}" text-anchor="middle" font-size="10.5" font-weight="600" fill="#1e3a8a">₹{{ number_format($d['paid'], 0) }}</text>
        <text x="{{ number_format($cx, 1, '.', '') }}" y="{{ $svgH - 10 }}" text-anchor="middle" font-size="12" font-weight="{{ $isHighlighted ? '700' : '600' }}" fill="{{ $isHighlighted ? '#2563eb' : '#64748b' }}">{{ $d['label'] }}</text>
      </g>
    @endforeach
  </svg>
@endif
