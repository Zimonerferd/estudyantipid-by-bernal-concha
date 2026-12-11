@extends('layouts.app')

@section('title', 'Transactions · Estudyantipid')

@php
    // ₱85, ₱1,400, ₱85.50 (decimals only when needed)
    $peso = fn ($n) => '₱' . (fmod((float) $n, 1) == 0 ? number_format($n) : number_format($n, 2));
    $signed = fn ($n) => ($n < 0 ? '−' : '') . $peso(abs($n));
    $hasFilters = collect($input)->filter(fn ($v) => $v !== '')->isNotEmpty();
    $kinds = [
        'income'  => ['label' => 'Money in', 'badge' => 'badge--ok'],
        'expense' => ['label' => 'Expense',  'badge' => 'badge--muted'],
        'savings' => ['label' => 'Savings',  'badge' => 'badge--savings'],
    ];
@endphp

@section('content')
    <div class="page-head">
        <header>
            <h1 class="page-title">Transactions</h1>
            <p class="page-sub">Every peso in and out, in one place.</p>
        </header>

        <a href="{{ route('student.transactions.export', request()->query()) }}" class="btn-outline">Export CSV</a>
    </div>

    {{-- Totals (for whatever the filters below are showing) --}}
    <section class="stats">
        <div class="card stat stat--highlight">
            <span class="stat__label">Current balance</span>
            <span class="stat__value">{{ $wallet->hasIncome() ? $signed($wallet->balance()) : '—' }}</span>
            <span class="stat__note">{{ $wallet->hasIncome() ? 'all transactions' : 'Add money to start' }}</span>
        </div>

        <div class="card stat">
            <span class="stat__label">Money in</span>
            <span class="stat__value">{{ $peso($totalIn) }}</span>
            <span class="stat__note">{{ $hasFilters ? 'in this view' : 'all time' }}</span>
        </div>

        <div class="card stat">
            <span class="stat__label">Money out</span>
            <span class="stat__value">{{ $peso($totalOut) }}</span>
            <span class="stat__note">spent and set aside</span>
        </div>

        <div class="card stat">
            <span class="stat__label">Transactions</span>
            <span class="stat__value">{{ number_format($count) }}</span>
            <span class="stat__note">{{ $hasFilters ? 'matching your filters' : 'in total' }}</span>
        </div>
    </section>

    {{-- Filters --}}
    <section class="card tx-filters-card">
        <form method="GET" action="{{ route('student.transactions') }}" class="tx-filters">
            <label class="tx-field">
                <span class="msg-label">Type</span>
                <select name="type" class="quick-add__input quick-add__select">
                    <option value="">All types</option>
                    <option value="income"  @selected($input['type'] === 'income')>Money in</option>
                    <option value="expense" @selected($input['type'] === 'expense')>Expenses</option>
                    <option value="savings" @selected($input['type'] === 'savings')>Savings</option>
                </select>
            </label>

            <label class="tx-field">
                <span class="msg-label">Category</span>
                <select name="category" class="quick-add__input quick-add__select">
                    <option value="">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category }}" @selected($input['category'] === $category)>{{ $category }}</option>
                    @endforeach
                </select>
            </label>

            <label class="tx-field">
                <span class="msg-label">From</span>
                <input type="date" name="from" value="{{ $input['from'] }}" class="quick-add__input">
            </label>

            <label class="tx-field">
                <span class="msg-label">To</span>
                <input type="date" name="to" value="{{ $input['to'] }}" class="quick-add__input">
            </label>

            <label class="tx-field">
                <span class="msg-label">Search</span>
                <input type="search" name="q" value="{{ $input['q'] }}" placeholder="Lunch, allowance…" class="quick-add__input">
            </label>

            <div class="tx-filters__actions">
                <button type="submit" class="btn-lime">Apply</button>
                @if ($hasFilters)
                    <a href="{{ route('student.transactions') }}" class="link-btn">Clear</a>
                @endif
            </div>
        </form>
    </section>

    {{-- The log --}}
    <section class="card tx-card">
        <div class="table-wrap">
            <table class="table tx-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Description</th>
                        <th>Type</th>
                        <th class="tx-num">Amount</th>
                        <th class="tx-num">Balance</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($transactions as $t)
                        <tr>
                            <td class="table__mono">{{ $t['date']->format('M j, Y') }}</td>

                            <td>
                                <p class="table__name">{{ $t['title'] }}</p>
                                @if ($t['category'])
                                    <p class="table__email">{{ $t['category'] }}</p>
                                @endif
                            </td>

                            <td><span class="badge {{ $kinds[$t['kind']]['badge'] }}">{{ $kinds[$t['kind']]['label'] }}</span></td>

                            <td class="tx-num tx-amt {{ $t['signed'] > 0 ? 'tx-amt--in' : '' }}">
                                {{ $t['signed'] > 0 ? '+' : '−' }}{{ $peso($t['amount']) }}
                            </td>

                            <td class="tx-num table__mono tx-bal">{{ $signed($t['balance']) }}</td>

                            <td class="table__action">
                                @if ($t['kind'] === 'savings')
                                    <span class="tx-note">via Savings goals</span>
                                @else
                                    @php
                                        $editUrl = $t['kind'] === 'income'
                                            ? route('student.money.edit', ['income' => $t['id'], 'return' => 'transactions'])
                                            : route('student.expenses.edit', ['expense' => $t['id'], 'return' => 'transactions']);
                                        $deleteUrl = $t['kind'] === 'income'
                                            ? route('student.money.destroy', $t['id'])
                                            : route('student.expenses.destroy', $t['id']);
                                    @endphp

                                    <div class="row-actions">
                                        <a href="{{ $editUrl }}" class="link-btn">Edit</a>

                                        <form method="POST" action="{{ $deleteUrl }}"
                                              onsubmit="return confirm('Delete this {{ $t['kind'] === 'income' ? 'entry' : 'expense' }}? Your balance will change.');">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="return" value="transactions">
                                            <button type="submit" class="link-btn link-btn--danger">Delete</button>
                                        </form>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="table__empty">
                                {{ $hasFilters ? 'No transactions match your filters.' : 'No transactions yet. Add money or log an expense to get started.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($transactions->hasPages())
            <div class="pager">
                @if ($transactions->previousPageUrl())
                    <a href="{{ $transactions->previousPageUrl() }}" class="link-btn">← Newer</a>
                @else
                    <span></span>
                @endif

                <span class="tx-note">Page {{ $transactions->currentPage() }} of {{ $transactions->lastPage() }}</span>

                @if ($transactions->nextPageUrl())
                    <a href="{{ $transactions->nextPageUrl() }}" class="link-btn">Older →</a>
                @else
                    <span></span>
                @endif
            </div>
        @endif
    </section>
@endsection
