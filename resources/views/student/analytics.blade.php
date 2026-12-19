@extends('layouts.app')

@section('title', 'Analytics · Estudyantipid')

@php
    // ₱85, ₱1,400, ₱85.50 (decimals only when needed)
    $peso = fn ($n) => '₱' . (fmod((float) $n, 1) == 0 ? number_format($n) : number_format($n, 2));
    $max = max(1, collect($daily)->max('amount'));

    $ranges = ['week' => 'This week', 'month' => 'This month', 'all' => 'All time'];

    // Donut: each slice is part of a circle's outline
    $radius = 70;
    $circumference = 2 * M_PI * $radius;
    $offset = 0;
@endphp

@section('content')
    <div class="page-head">
        <header>
            <h1 class="page-title">Analytics</h1>
            <p class="page-sub">Your weekly spending habits.</p>
        </header>

        <a href="{{ route('student.reports') }}" class="btn-outline">Reports</a>
    </div>

    {{-- Daily spend chart --}}
    <section class="card analytics-chart">
        <h2 class="card__title">Daily spend · this week</h2>

        <div class="chart">
            @foreach ($daily as $day)
                <div class="chart__col">
                    <span class="chart__value">{{ $day['amount'] }}</span>
                    <div class="chart__bar" style="height: {{ round($day['amount'] / $max * 100) }}px"></div>
                    <span class="chart__day">{{ $day['day'] }}</span>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Insights --}}
    <section class="insights">
        <div class="card stat">
            <span class="stat__label">Biggest day</span>
            <span class="stat__value">{{ $biggest['name'] ?? '—' }}</span>
            <span class="stat__note">{{ $biggest ? $peso($biggest['amount']) . ' spent' : 'No spending yet this week' }}</span>
        </div>

        <div class="card stat">
            <span class="stat__label">Top category</span>
            <span class="stat__value">{{ $topCategory['name'] ?? '—' }}</span>
            <span class="stat__note">{{ $topCategory ? $topCategory['percent'] . '% of spending' : 'No spending yet this week' }}</span>
        </div>

        <div class="card stat stat--highlight">
            <span class="stat__label">Vs. last week</span>
            @if (! $vsLastWeek['has_data'])
                <span class="stat__value">—</span>
                <span class="stat__note">No spending recorded last week</span>
            @elseif ($vsLastWeek['diff'] == 0)
                <span class="stat__value">0%</span>
                <span class="stat__note">Same as last week</span>
            @else
                <span class="stat__value">{{ $vsLastWeek['less'] ? '−' : '+' }}{{ abs($vsLastWeek['percent']) }}%</span>
                <span class="stat__note">You spent {{ $peso($vsLastWeek['diff']) }} {{ $vsLastWeek['less'] ? 'less' : 'more' }}</span>
            @endif
        </div>
    </section>

    {{-- All expense categories --}}
    <section class="card cat-chart">
        <div class="cat-chart__head">
            <h2 class="card__title">Spending by category</h2>

            <nav class="seg seg--small" aria-label="Time range">
                @foreach ($ranges as $key => $label)
                    <a href="{{ route('student.analytics', ['range' => $key]) }}"
                       class="seg__item {{ $key === $range ? 'is-active' : '' }}">{{ $label }}</a>
                @endforeach
            </nav>
        </div>

        <div class="cat-chart__body">
            <svg class="donut" viewBox="0 0 200 200" role="img"
                 aria-label="Donut chart of spending by category">
                {{-- the grey ring underneath --}}
                <circle cx="100" cy="100" r="{{ $radius }}" fill="none" stroke="#EEF1E6" stroke-width="28"></circle>

                @if ($categoryGraph['total'] > 0)
                    @foreach ($categoryGraph['rows'] as $row)
                        @if ($row['amount'] > 0)
                            @php
                                $length = $row['amount'] / $categoryGraph['total'] * $circumference;
                            @endphp
                            <circle cx="100" cy="100" r="{{ $radius }}" fill="none"
                                    stroke="#{{ $row['color'] }}" stroke-width="28"
                                    stroke-dasharray="{{ round($length, 2) }} {{ round($circumference - $length, 2) }}"
                                    stroke-dashoffset="{{ round(-$offset, 2) }}"
                                    transform="rotate(-90 100 100)">
                                <title>{{ $row['name'] }}: {{ $peso($row['amount']) }}</title>
                            </circle>
                            @php $offset += $length; @endphp
                        @endif
                    @endforeach

                    <text x="100" y="98" text-anchor="middle" class="donut__value">{{ $peso($categoryGraph['total']) }}</text>
                    <text x="100" y="118" text-anchor="middle" class="donut__caption">spent</text>
                @else
                    <text x="100" y="105" text-anchor="middle" class="donut__caption">No spending yet</text>
                @endif
            </svg>

            <ul class="cat-legend">
                @foreach ($categoryGraph['rows'] as $row)
                    <li class="cat-legend__item">
                        <i class="cat-legend__swatch" style="background: #{{ $row['color'] }}"></i>
                        <span class="cat-legend__name">{{ $row['name'] }}</span>
                        <span class="cat-legend__amt">{{ $peso($row['amount']) }}</span>
                        <span class="cat-legend__pct">{{ $row['percent'] }}%</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
@endsection
