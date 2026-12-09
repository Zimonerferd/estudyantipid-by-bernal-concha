@extends($isAdmin ? 'layouts.admin' : 'layouts.app')

@section('title', 'Account · Estudyantipid')

@section('content')
    <header>
        <h1 class="page-title">Account</h1>
        <p class="page-sub">Update your details and password.</p>
    </header>

    {{-- Profile --}}
    <section class="card account-card">
        <h2 class="card__title">Profile</h2>

        @if (session('status') === 'profile-updated')
            <p class="account-ok">Profile saved.</p>
        @endif

        <form method="POST" action="{{ route('account.profile') }}" class="msg-form" novalidate>
            @csrf
            @method('PUT')

            <label class="msg-field">
                <span class="msg-label">Full name</span>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" maxlength="255" required class="msg-input">
                @error('name', 'profile') <span class="msg-error">{{ $message }}</span> @enderror
            </label>

            <label class="msg-field">
                <span class="msg-label">Email</span>
                <input type="email" name="email" value="{{ old('email', $user->email) }}" maxlength="255" required class="msg-input">
                @error('email', 'profile') <span class="msg-error">{{ $message }}</span> @enderror
            </label>

            @unless ($isAdmin)
                <label class="msg-field">
                    <span class="msg-label">College</span>
                    <select name="college" required class="msg-input">
                        @foreach ($colleges as $college)
                            <option value="{{ $college }}" @selected(old('college', $user->college) === $college)>{{ $college }}</option>
                        @endforeach
                    </select>
                    @error('college', 'profile') <span class="msg-error">{{ $message }}</span> @enderror
                </label>
            @endunless

            <div>
                <button type="submit" class="btn-lime">Save profile</button>
            </div>
        </form>
    </section>

    {{-- Password --}}
    <section class="card account-card">
        <h2 class="card__title">Change password</h2>

        @if (session('status') === 'password-updated')
            <p class="account-ok">Password updated.</p>
        @endif

        <form method="POST" action="{{ route('account.password') }}" class="msg-form" novalidate>
            @csrf
            @method('PUT')

            <label class="msg-field">
                <span class="msg-label">Current password</span>
                <input type="password" name="current_password" autocomplete="current-password" required class="msg-input">
                @error('current_password', 'password') <span class="msg-error">{{ $message }}</span> @enderror
            </label>

            <label class="msg-field">
                <span class="msg-label">New password</span>
                <input type="password" name="password" autocomplete="new-password" required class="msg-input">
                @error('password', 'password') <span class="msg-error">{{ $message }}</span> @enderror
            </label>

            <label class="msg-field">
                <span class="msg-label">Confirm new password</span>
                <input type="password" name="password_confirmation" autocomplete="new-password" required class="msg-input">
            </label>

            <div>
                <button type="submit" class="btn-lime">Change password</button>
            </div>
        </form>
    </section>
@endsection
