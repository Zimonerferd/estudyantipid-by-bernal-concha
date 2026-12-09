@extends('layouts.auth')

@section('title', 'Reset password · Estudyantipid')

@section('content')
    <form method="POST" action="{{ route('password.update') }}" class="auth-form" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <h2 class="auth-form__title">Reset password</h2>
        <p class="auth-form__sub">Choose a new password for your account.</p>

        <label class="field">
            <span class="field__label">Email</span>
            <input type="email" name="email" value="{{ old('email', $email) }}" autocomplete="email" required
                   class="input @error('email') is-invalid @enderror">
            @error('email') <span class="field__error">{{ $message }}</span> @enderror
        </label>

        <label class="field">
            <span class="field__label">New password</span>
            <input type="password" name="password" autocomplete="new-password" required autofocus
                   placeholder="••••••••"
                   class="input @error('password') is-invalid @enderror">
            @error('password') <span class="field__error">{{ $message }}</span> @enderror
        </label>

        <label class="field field--last">
            <span class="field__label">Confirm new password</span>
            <input type="password" name="password_confirmation" autocomplete="new-password" required
                   placeholder="••••••••" class="input">
        </label>

        <button type="submit" class="btn-primary">Reset password</button>

        <p class="auth-form__foot"><a href="{{ route('login') }}">Back to sign in</a></p>
    </form>
@endsection
