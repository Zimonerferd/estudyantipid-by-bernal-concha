@extends('layouts.app')

@section('title', 'Edit goal · Estudyantipid')

@section('content')
    <header>
        <h1 class="page-title">Edit goal</h1>
        <p class="page-sub">Change the name, the target, or how much you’ve saved.</p>
    </header>

    <section class="card account-card">
        <form method="POST" action="{{ route('student.goals.update', $goal) }}" class="msg-form" novalidate>
            @csrf
            @method('PUT')

            <label class="msg-field">
                <span class="msg-label">Goal name</span>
                <input type="text" name="name" value="{{ old('name', $goal->name) }}" maxlength="100" required class="msg-input">
                @error('name') <span class="msg-error">{{ $message }}</span> @enderror
            </label>

            <label class="msg-field">
                <span class="msg-label">Target (₱)</span>
                <input type="number" name="target_amount" value="{{ old('target_amount', $goal->target_amount) }}" step="0.01" min="1" inputmode="decimal" required class="msg-input">
                @error('target_amount') <span class="msg-error">{{ $message }}</span> @enderror
            </label>

            <label class="msg-field">
                <span class="msg-label">Saved so far (₱)</span>
                <input type="number" name="saved_amount" value="{{ old('saved_amount', $goal->saved_amount) }}" step="0.01" min="0" inputmode="decimal" required class="msg-input">
                @error('saved_amount') <span class="msg-error">{{ $message }}</span> @enderror
            </label>

            <div class="form-actions">
                <button type="submit" class="btn-lime">Save changes</button>
                <a href="{{ route('student.goals') }}" class="link-btn">Cancel</a>
            </div>
        </form>
    </section>
@endsection
