@extends('layouts.app')

@section('title', 'Edit expense · Estudyantipid')

@section('content')
    <header>
        <h1 class="page-title">Edit expense</h1>
        <p class="page-sub">Fix a mistake or change the date.</p>
    </header>

    <section class="card account-card">
        <form method="POST" action="{{ route('student.expenses.update', $expense) }}" class="msg-form" novalidate>
            @csrf
            @method('PUT')
            <input type="hidden" name="return" value="{{ request('return') }}">

            <label class="msg-field">
                <span class="msg-label">What did you buy?</span>
                <input type="text" name="title" value="{{ old('title', $expense->title) }}" maxlength="100" required class="msg-input">
                @error('title') <span class="msg-error">{{ $message }}</span> @enderror
            </label>

            <label class="msg-field">
                <span class="msg-label">Amount (₱)</span>
                <input type="number" name="amount" value="{{ old('amount', $expense->amount) }}" step="0.01" min="0.01" inputmode="decimal" required class="msg-input">
                @error('amount') <span class="msg-error">{{ $message }}</span> @enderror
            </label>

            <label class="msg-field">
                <span class="msg-label">Category</span>
                <select name="category" required class="msg-input">
                    @foreach ($categories as $category)
                        <option value="{{ $category }}" @selected(old('category', $expense->category) === $category)>{{ $category }}</option>
                    @endforeach
                </select>
                @error('category') <span class="msg-error">{{ $message }}</span> @enderror
            </label>

            <label class="msg-field">
                <span class="msg-label">Date</span>
                <input type="date" name="spent_on" value="{{ old('spent_on', $expense->spent_on->toDateString()) }}" max="{{ now()->toDateString() }}" required class="msg-input">
                @error('spent_on') <span class="msg-error">{{ $message }}</span> @enderror
            </label>

            <div class="form-actions">
                <button type="submit" class="btn-lime">Save changes</button>
                <a href="{{ request('return') === 'transactions' ? route('student.transactions') : route('student.expenses') }}" class="link-btn">Cancel</a>
            </div>
        </form>
    </section>
@endsection
