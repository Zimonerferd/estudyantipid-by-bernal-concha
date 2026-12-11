@extends('layouts.app')

@section('title', 'Edit money · Estudyantipid')

@section('content')
    <header>
        <h1 class="page-title">Edit entry</h1>
        <p class="page-sub">Fix the amount, where it came from, or the date.</p>
    </header>

    <section class="card account-card">
        <form method="POST" action="{{ route('student.money.update', $income) }}" class="msg-form" novalidate>
            @csrf
            @method('PUT')
            <input type="hidden" name="return" value="{{ request('return') }}">

            <label class="msg-field">
                <span class="msg-label">Amount (₱)</span>
                <input type="number" name="amount" value="{{ old('amount', $income->amount) }}" step="0.01" min="0.01" inputmode="decimal" required class="msg-input">
                @error('amount') <span class="msg-error">{{ $message }}</span> @enderror
            </label>

            <label class="msg-field">
                <span class="msg-label">Source</span>
                <select name="source" required class="msg-input">
                    @foreach ($sources as $source)
                        <option value="{{ $source }}" @selected(old('source', $income->source) === $source)>{{ $source }}</option>
                    @endforeach
                </select>
                @error('source') <span class="msg-error">{{ $message }}</span> @enderror
            </label>

            <label class="msg-field">
                <span class="msg-label">Date received</span>
                <input type="date" name="received_on" value="{{ old('received_on', $income->received_on->toDateString()) }}" max="{{ now()->toDateString() }}" required class="msg-input">
                @error('received_on') <span class="msg-error">{{ $message }}</span> @enderror
            </label>

            <div class="form-actions">
                <button type="submit" class="btn-lime">Save changes</button>
                <a href="{{ request('return') === 'transactions' ? route('student.transactions') : route('student.money') }}" class="link-btn">Cancel</a>
            </div>
        </form>
    </section>
@endsection
