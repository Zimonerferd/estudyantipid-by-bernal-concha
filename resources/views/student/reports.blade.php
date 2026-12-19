@extends('layouts.app')

@section('title', 'Reports · Estudyantipid')

@php
    // ₱85, ₱1,400, ₱85.50 (decimals only when needed)
    $peso = fn ($n) => '₱' . (fmod((float) $n, 1) == 0 ? number_format($n) : number_format($n, 2));
    $signed = fn ($n) => ($n < 0 ? '−' : '') . $peso(abs($n));
    $maxBar = max(1, collect($chart)->max('amount'));
    $tabs = ['daily' => 'Daily', 'weekly' => 'Weekly', 'monthly' => 'Monthly'];
    $kinds = ['income' => 'Money in', 'expense' => 'Expense', 'savings' => 'Savings'];
    $dows = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
@endphp

@section('content')
    <div class="page-head">
        <header>
            <h1 class="page-title">Reports</h1>
            <p class="page-sub">Daily, weekly and monthly summaries of your money.</p>
        </header>

        <div class="month-nav">
            @if ($prevDate)
                <a href="{{ route('student.reports', ['period' => $period, 'date' => $prevDate]) }}" class="month-nav__btn" aria-label="Previous">←</a>
            @else
                <span class="month-nav__btn is-disabled" aria-hidden="true">←</span>
            @endif

            <span class="month-nav__label report-label">{{ $report->title() }}</span>

            @if ($nextDate)
                <a href="{{ route('student.reports', ['period' => $period, 'date' => $nextDate]) }}" class="month-nav__btn" aria-label="Next">→</a>
            @else
                <span class="month-nav__btn is-disabled" aria-hidden="true">→</span>
            @endif

            <a href="{{ route('student.reports.export', ['period' => $period, 'date' => $dateKey]) }}" class="btn-outline">Download CSV</a>
        </div>
    </div>

    {{-- Daily / Weekly / Monthly --}}
    <nav class="seg report-tabs" aria-label="Report period">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('student.reports', ['period' => $key, 'date' => $dateKey]) }}"
               class="seg__item {{ $key === $period ? 'is-active' : '' }}">{{ $label }}</a>
        @endforeach
    </nav>

    {{-- Summary --}}
    <section class="stats">
        <div class="card stat stat--highlight">
            <span class="stat__label">Total spent</span>
            <span class="stat__value">{{ $peso($report->total()) }}</span>
            <span class="stat__note">
                {{ $report->expenseCount() }} {{ Str::plural('expense', $report->expenseCount()) }}
                @if ($period !== 'daily') · {{ $peso(round($report->dailyAverage())) }} a day @endif
            </span>
        </div>

        <div class="card stat">
            <span class="stat__label">Money in</span>
            <span class="stat__value">{{ $peso($report->income()) }}</span>
            <span class="stat__note">added to your balance</span>
        </div>

        <div class="card stat">
            <span class="stat__label">Saved</span>
            <span class="stat__value">{{ $peso($report->saved()) }}</span>
            <span class="stat__note">into savings goals</span>
        </div>

        <div class="card stat">
            <span class="stat__label">Vs. {{ $report->compareLabel() }}</span>
            @if (! $vs['has_data'])
                <span class="stat__value">—</span>
                <span class="stat__note">No spending recorded then</span>
            @elseif ($vs['diff'] == 0)
                <span class="stat__value">0%</span>
                <span class="stat__note">Same as {{ $report->compareLabel() }}</span>
            @else
                <span class="stat__value">{{ $vs['less'] ? '−' : '+' }}{{ abs($vs['percent']) }}%</span>
                <span class="stat__note">You spent {{ $peso($vs['diff']) }} {{ $vs['less'] ? 'less' : 'more' }}</span>
            @endif
        </div>
    </section>

    {{-- Monthly budget: what you had, minus what you spent, equals what is left --}}
    @if ($period === 'monthly')
        <section class="card budget-eq">
            <h2 class="card__title">Monthly budget</h2>
            <p class="budget-eq__sub">The money you had this month, minus what you spent.</p>

            <div class="budget-eq__row">
                <div class="budget-eq__item">
                    <span class="budget-eq__label">Budget</span>
                    <span class="budget-eq__value">{{ $peso($report->budget()) }}</span>
                    <span class="budget-eq__note">{{ $signed($report->openingBalance()) }} carried over + {{ $peso($report->income()) }} added</span>
                </div>

                <span class="budget-eq__op">−</span>

                <div class="budget-eq__item">
                    <span class="budget-eq__label">Spent</span>
                    <span class="budget-eq__value">{{ $peso($report->total()) }}</span>
                    <span class="budget-eq__note">{{ $report->expenseCount() }} {{ Str::plural('expense', $report->expenseCount()) }}</span>
                </div>

                @if ($report->saved() > 0)
                    <span class="budget-eq__op">−</span>

                    <div class="budget-eq__item">
                        <span class="budget-eq__label">Saved</span>
                        <span class="budget-eq__value">{{ $peso($report->saved()) }}</span>
                        <span class="budget-eq__note">set aside for goals</span>
                    </div>
                @endif

                <span class="budget-eq__op">=</span>

                <div class="budget-eq__item budget-eq__item--result">
                    <span class="budget-eq__label">Left</span>
                    <span class="budget-eq__value">{{ $signed($report->left()) }}</span>
                    <span class="budget-eq__note">{{ $report->left() < 0 ? 'over your budget' : 'still yours to spend' }}</span>
                </div>
            </div>
        </section>
    @endif

    <section class="grid-row {{ $calendar ? 'grid-row--auto' : '' }}">
        @if ($calendar)
            {{-- Daily: tap a day to see that day's report --}}
            <div class="card grid-row__chart calendar-card">
                <div class="calendar__head">
                    <h2 class="card__title">Pick a day</h2>

                    <div class="calendar__nav">
                        @if ($calendar['prev'])
                            <a href="{{ route('student.reports', ['period' => 'daily', 'date' => $dateKey, 'cal' => $calendar['prev']]) }}" class="month-nav__btn" aria-label="Previous month">←</a>
                        @else
                            <span class="month-nav__btn is-disabled" aria-hidden="true">←</span>
                        @endif

                        <span class="calendar__month">{{ $calendar['label'] }}</span>

                        @if ($calendar['next'])
                            <a href="{{ route('student.reports', ['period' => 'daily', 'date' => $dateKey, 'cal' => $calendar['next']]) }}" class="month-nav__btn" aria-label="Next month">→</a>
                        @else
                            <span class="month-nav__btn is-disabled" aria-hidden="true">→</span>
                        @endif
                    </div>
                </div>

                <div class="calendar__grid">
                    @foreach ($dows as $dow)
                        <span class="calendar__dow">{{ $dow }}</span>
                    @endforeach

                    @foreach ($calendar['cells'] as $cell)
                        @if ($cell === null)
                            <span class="calendar__cell is-empty"></span>
                        @elseif ($cell['disabled'])
                            <span class="calendar__cell is-disabled">{{ $cell['day'] }}</span>
                        @else
                            <a href="{{ route('student.reports', ['period' => 'daily', 'date' => $cell['date'], 'cal' => $calendar['key']]) }}"
                               class="calendar__cell {{ $cell['selected'] ? 'is-selected' : '' }} {{ $cell['today'] ? 'is-today' : '' }}"
                               @if ($cell['count']) title="{{ $cell['count'] }} {{ Str::plural('transaction', $cell['count']) }}" @endif>
                                {{ $cell['day'] }}
                                @if ($cell['count'])<i class="calendar__dot"></i>@endif
                            </a>
                        @endif
                    @endforeach
                </div>

                <p class="calendar__hint">A dot means something happened that day. Tap a day to open its report.</p>
            </div>
        @else
            {{-- Weekly / monthly: the chart --}}
            <div class="card grid-row__chart">
                <h2 class="card__title">{{ $report->chartTitle() }}</h2>

                <div class="chart">
                    @foreach ($chart as $bar)
                        <div class="chart__col" title="{{ $bar['title'] }}">
                            <span class="chart__value">{{ number_format($bar['amount']) }}</span>
                            <div class="chart__bar" style="height: {{ round($bar['amount'] / $maxBar * 100) }}px"></div>
                            <span class="chart__day">{{ $bar['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Where it went --}}
        <div class="card grid-row__budgets">
            <h2 class="card__title">Where it went</h2>

            <div class="budgets">
                @forelse ($categories as $c)
                    <div class="budget">
                        <div class="budget__head">
                            <span class="budget__name">{{ $c['name'] }}</span>
                            <span class="budget__amt">{{ $peso($c['amount']) }} · {{ $c['percent'] }}%</span>
                        </div>
                        <div class="budget__track">
                            <div class="budget__fill" style="width: {{ $c['percent'] }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="expense-list__empty">No expenses in this {{ $period === 'daily' ? 'day' : ($period === 'weekly' ? 'week' : 'month') }}.</p>
                @endforelse
            </div>
        </div>
    </section>

    {{-- Daily: every transaction of the day. Weekly / monthly: the biggest expenses. --}}
    @if ($period === 'daily')
        <section class="card">
            <h2 class="card__title">Transactions</h2>

            <div class="expenses">
                @forelse ($report->transactions() as $t)
                    <div class="expense">
                        <div>
                            <p class="expense__title">{{ $t['title'] }}</p>
                            <p class="expense__meta">{{ $kinds[$t['kind']] }}@if ($t['category']) · {{ $t['category'] }}@endif</p>
                        </div>
                        <span class="expense__amt {{ $t['signed'] > 0 ? 'income__amt' : '' }}">
                            {{ $t['signed'] > 0 ? '+' : '−' }}{{ $peso($t['amount']) }}
                        </span>
                    </div>
                @empty
                    <p class="expense-list__empty">Nothing happened on this day.</p>
                @endforelse
            </div>
        </section>
    @else
        <section class="card">
            <h2 class="card__title">Biggest expenses</h2>

            <div class="expenses">
                @forelse ($report->top() as $t)
                    <div class="expense">
                        <div>
                            <p class="expense__title">{{ $t['title'] }}</p>
                            <p class="expense__meta">{{ $t['category'] }} · {{ $t['date']->format('M j') }}</p>
                        </div>
                        <span class="expense__amt">−{{ $peso($t['amount']) }}</span>
                    </div>
                @empty
                    <p class="expense-list__empty">No expenses to show.</p>
                @endforelse
            </div>

            <p class="report-more">
                <a href="{{ route('student.transactions', ['from' => $report->start->toDateString(), 'to' => $report->end->toDateString()]) }}" class="link-btn">
                    See every transaction in this {{ $period === 'weekly' ? 'week' : 'month' }} →
                </a>
            </p>
        </section>
    @endif
@endsection
