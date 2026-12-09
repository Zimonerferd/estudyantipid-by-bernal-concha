@extends('layouts.admin')

@section('title', 'Edit category · Estudyantipid Admin')

@section('content')
    <header>
        <h1 class="page-title">Edit category</h1>
        <p class="page-sub">Rename it or change how much students can spend on it each week.</p>
    </header>

    <section class="card account-card">
        <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="msg-form" novalidate>
            @csrf
            @method('PUT')

            <label class="msg-field">
                <span class="msg-label">Category name</span>
                <input type="text" name="name" value="{{ old('name', $category->name) }}" maxlength="50" required class="msg-input">
                @error('name') <span class="msg-error">{{ $message }}</span> @enderror
            </label>

            <label class="msg-field">
                <span class="msg-label">Weekly limit (₱)</span>
                <input type="number" name="weekly_limit" value="{{ old('weekly_limit', $category->weekly_limit) }}" step="0.01" min="0" inputmode="decimal" required class="msg-input">
                @error('weekly_limit') <span class="msg-error">{{ $message }}</span> @enderror
                @if ($category->is_savings)
                    <span class="form-hint">This is the savings budget. It fills up as students add to their savings goals.</span>
                @endif
            </label>

            <div class="form-actions">
                <button type="submit" class="btn-lime">Save changes</button>
                <a href="{{ route('admin.categories') }}" class="link-btn">Cancel</a>
            </div>
        </form>
    </section>
@endsection
