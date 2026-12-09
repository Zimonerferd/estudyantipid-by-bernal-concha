@extends('layouts.app')

@section('title', 'Add money · Estudyantipid')

@php
    // ₱85, ₱1,400, ₱85.50 (decimals only when needed)
    $peso = fn ($n) => '₱' . (fmod((float) $n, 1) == 0 ? number_format($n) : number_format($n, 2));
    $signed = fn ($n) => ($n < 0 ? '−' : '') . $peso(abs($n));
@endphp

@section('content')
    <header>
        <h1 class="page-title">Add money</h1>
        <p class="page-sub">Record money you receive so your balance and budgets stay accurate.</p>
    </header>

    {{-- Where the balance comes from --}}
    <section class="stats">
        <div class="card stat stat--highlight">
            <span class="stat__label">Current balance</span>
            <span class="stat__value">{{ $wallet->hasIncome() ? $signed($wallet->balance()) : '—' }}</span>
            <span class="stat__note">{{ $wallet->hasIncome() ? 'available to spend' : 'Add your first money below' }}</span>
        </div>

        <div class="card stat">
            <span class="stat__label">Money added</span>
            <span class="stat__value">{{ $peso($wallet->income()) }}</span>
            <span class="stat__note">all time</span>
        </div>

        <div class="card stat">
            <span class="stat__label">Spent</span>
            <span class="stat__value">{{ $peso($wallet->spent()) }}</span>
            <span class="stat__note">all time</span>
        </div>

        <div class="card stat">
            <span class="stat__label">Set aside</span>
            <span class="stat__value">{{ $peso($wallet->saved()) }}</span>
            <span class="stat__note">into savings goals</span>
        </div>
    </section>

    {{-- Add money --}}
    <section class="card quick-add">
        <form method="POST" action="{{ route('student.money.store') }}" class="quick-add__form" novalidate>
            @csrf

            <input type="number" name="amount" value="{{ old('amount') }}" step="0.01" min="0.01" inputmode="decimal" required autofocus
                   placeholder="Amount (₱)" aria-label="Amount in pesos"
                   class="quick-add__input">

            <select name="source" required aria-label="Where did it come from?" class="quick-add__input quick-add__select">
                @foreach ($sources as $source)
                    <option value="{{ $source }}" @selected(old('source') === $source)>{{ $source }}</option>
                @endforeach
            </select>

            <input type="date" name="received_on" value="{{ old('received_on', now()->toDateString()) }}" max="{{ now()->toDateString() }}"
                   aria-label="Date received" class="quick-add__input">

            <button type="submit" class="quick-add__btn">Add money</button>
        </form>

        @if ($errors->any())
            <div class="quick-add__errors">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif
    </section>

    {{-- History --}}
    <section class="card expense-list">
        <p class="expense-list__total">Money added</p>

        <div>
            @forelse ($incomes as $i)
                <div class="expense">
                    <div>
                        <p class="expense__title">{{ $i->source }}</p>
                        <p class="expense__meta">{{ $i->received_on->format('M j, Y') }}</p>
                    </div>

                    <div class="expense__side">
                        <span class="expense__amt income__amt">+{{ $peso($i->amount) }}</span>

                        <a href="{{ route('student.money.edit', $i) }}" class="link-btn">Edit</a>

                        <form method="POST" action="{{ route('student.money.destroy', $i) }}"
                              onsubmit="return confirm('Delete this entry? Your balance will go down by {{ $peso($i->amount) }}.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="link-btn link-btn--danger">Delete</button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="expense-list__empty">Nothing added yet. Put in your allowance above to start your balance.</p>
            @endforelse
        </div>
    </section>
@endsection
