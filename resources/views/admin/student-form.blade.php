@extends('layouts.admin')

@php
    $editing = $student !== null;
@endphp

@section('title', ($editing ? 'Edit student' : 'Add student') . ' · Estudyantipid Admin')

@section('content')
    <header>
        <h1 class="page-title">{{ $editing ? 'Edit student' : 'Add student' }}</h1>
        <p class="page-sub">
            {{ $editing ? 'Update their details, or set a new password for them.' : 'Create an account for a student. They can change the password after signing in.' }}
        </p>
    </header>

    <section class="card account-card">
        <form method="POST"
              action="{{ $editing ? route('admin.students.update', $student) : route('admin.students.store') }}"
              class="msg-form" novalidate>
            @csrf
            @if ($editing) @method('PUT') @endif

            <label class="msg-field">
                <span class="msg-label">Full name</span>
                <input type="text" name="name" value="{{ old('name', $student?->name) }}" maxlength="255" required class="msg-input">
                @error('name') <span class="msg-error">{{ $message }}</span> @enderror
            </label>

            <label class="msg-field">
                <span class="msg-label">Email</span>
                <input type="email" name="email" value="{{ old('email', $student?->email) }}" maxlength="255" required class="msg-input">
                @error('email') <span class="msg-error">{{ $message }}</span> @enderror
            </label>

            <label class="msg-field">
                <span class="msg-label">College</span>
                <select name="college" required class="msg-input">
                    @foreach ($colleges as $college)
                        <option value="{{ $college }}" @selected(old('college', $student?->college) === $college)>{{ $college }}</option>
                    @endforeach
                </select>
                @error('college') <span class="msg-error">{{ $message }}</span> @enderror
            </label>

            <label class="msg-field">
                <span class="msg-label">{{ $editing ? 'New password (optional)' : 'Temporary password' }}</span>
                <input type="password" name="password" autocomplete="new-password" {{ $editing ? '' : 'required' }} class="msg-input">
                @error('password') <span class="msg-error">{{ $message }}</span> @enderror
                <span class="form-hint">{{ $editing ? 'Leave blank to keep their current password.' : 'At least 8 characters.' }}</span>
            </label>

            <div class="form-actions">
                <button type="submit" class="btn-lime">{{ $editing ? 'Save changes' : 'Add student' }}</button>
                <a href="{{ route('admin.students') }}" class="link-btn">Cancel</a>
            </div>
        </form>
    </section>
@endsection
