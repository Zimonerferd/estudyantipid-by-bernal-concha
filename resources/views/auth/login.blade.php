@extends('layouts.auth')

@section('title', 'Sign in · Estudyantipid')

@php
    $isAdmin = $role === 'admin';
    $lockout = (int) session('lockout', 0);   // seconds left, set by the controller after too many tries
@endphp

@section('content')
    <form method="POST" action="{{ $isAdmin ? route('admin.login') : route('login') }}" class="auth-form" novalidate>
        @csrf

        <h2 class="auth-form__title">Sign in</h2>
        <p class="auth-form__sub">Welcome back. Pick your account type to continue.</p>

        @if (session('status'))
            <p class="auth-status">{{ session('status') }}</p>
        @endif

        @if ($lockout > 0)
            <p class="auth-lock" id="lockout" data-seconds="{{ $lockout }}" role="alert">
                Too many sign-in attempts. Try again in
                <strong id="lockout-timer">{{ $lockout }}</strong>
                <span id="lockout-unit">{{ $lockout === 1 ? 'second' : 'seconds' }}</span>.
            </p>
        @endif

        <div class="role-tabs">
            <a href="{{ route('login') }}" class="role-tabs__item {{ $isAdmin ? '' : 'is-active' }}">Student</a>
            <a href="{{ route('admin.login') }}" class="role-tabs__item {{ $isAdmin ? 'is-active' : '' }}">Admin</a>
        </div>

        <label class="field">
            <span class="field__label">Email</span>
            <input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus
                   placeholder="{{ $isAdmin ? 'admin@snsu.edu.ph' : 'you@snsu.edu.ph' }}"
                   class="input @error('email') is-invalid @enderror">
            @error('email') <span class="field__error">{{ $message }}</span> @enderror
        </label>

        <label class="field">
            <span class="field__label">Password</span>
            <input type="password" name="password" id="password" autocomplete="current-password" required
                   placeholder="••••••••"
                   class="input @error('password') is-invalid @enderror">
            @error('password') <span class="field__error">{{ $message }}</span> @enderror
        </label>

        <p class="auth-form__forgot"><a href="{{ route('password.request') }}">Forgot password?</a></p>

        <button type="submit" id="signin-btn" class="btn-primary" @disabled($lockout > 0)>Sign in as {{ $isAdmin ? 'admin' : 'student' }}</button>

        <p class="auth-form__foot">
            @if ($isAdmin)
                Admin access is restricted to authorized staff.
            @else
                New student? <a href="{{ route('register') }}">Create an account</a>
            @endif
        </p>
    </form>

    {{-- Live countdown: ticks every second, then unlocks the button --}}
    <script>
        (function () {
            var box = document.getElementById('lockout');
            if (!box) return;

            var timer = document.getElementById('lockout-timer');
            var unit = document.getElementById('lockout-unit');
            var button = document.getElementById('signin-btn');
            var password = document.getElementById('password');

            // Count against the clock (not by counting ticks) so it stays correct even if the tab was in the background.
            var endsAt = Date.now() + parseInt(box.getAttribute('data-seconds'), 10) * 1000;

            function tick() {
                var left = Math.max(0, Math.ceil((endsAt - Date.now()) / 1000));

                timer.textContent = left;
                unit.textContent = left === 1 ? 'second' : 'seconds';

                if (left > 0) return;

                clearInterval(interval);
                box.classList.add('is-done');
                box.textContent = 'You can try signing in again now.';
                button.disabled = false;
                password.value = '';
                password.focus();
            }

            var interval = setInterval(tick, 250);
            tick();
        })();
    </script>
@endsection
