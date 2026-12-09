@extends('layouts.auth')

@section('title', 'Forgot password · Estudyantipid')

@section('content')
    <form method="POST" action="{{ route('password.email') }}" class="auth-form" novalidate>
        @csrf

        <h2 class="auth-form__title">Forgot password</h2>
        <p class="auth-form__sub">Enter your email and we’ll send you a link to reset your password.</p>

        @if (session('status'))
            <p class="auth-status">{{ session('status') }}</p>
        @endif

        <label class="field field--last">
            <span class="field__label">Email</span>
            <input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus
                   placeholder="you@snsu.edu.ph"
                   class="input @error('email') is-invalid @enderror">
            @error('email') <span class="field__error">{{ $message }}</span> @enderror
        </label>

        <button type="submit" class="btn-primary">Send reset link</button>

        <p class="auth-form__foot"><a href="{{ route('login') }}">Back to sign in</a></p>
    </form>
@endsection
