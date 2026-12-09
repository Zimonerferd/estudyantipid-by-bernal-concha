<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class LoginController extends Controller
{
    /** Wrong passwords allowed per email + device before a short lockout. */
    private const MAX_ATTEMPTS = 5;
    private const LOCKOUT_SECONDS = 60;

    public function showStudent()
    {
        return view('auth.login', ['role' => 'student']);
    }

    public function showAdmin()
    {
        return view('auth.login', ['role' => 'admin']);
    }

    public function student(Request $request)
    {
        return $this->attempt($request, 'student');
    }

    public function admin(Request $request)
    {
        return $this->attempt($request, 'admin');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /**
     * Passing 'role' to Auth::attempt() means a student's credentials
     * will NOT work on the admin form (and the other way around).
     */
    private function attempt(Request $request, string $role)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ]);

        // Too many wrong passwords for this email from this device: pause for a minute.
        $throttleKey = Str::lower($credentials['email']) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            // The login page turns this number into a live countdown.
            return back()
                ->with('lockout', RateLimiter::availableIn($throttleKey))
                ->onlyInput('email');
        }

        if (Auth::attempt([...$credentials, 'role' => $role])) {
            if (Auth::user()->suspended_at) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()
                    ->withErrors(['email' => 'This account has been suspended. Please contact the admin.'])
                    ->onlyInput('email');
            }

            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();

            return redirect()->intended(
                route($role === 'admin' ? 'admin.overview' : 'student.dashboard')
            );
        }

        RateLimiter::hit($throttleKey, self::LOCKOUT_SECONDS);

        // That was the last allowed try: show the countdown right away.
        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            return back()
                ->with('lockout', RateLimiter::availableIn($throttleKey))
                ->onlyInput('email');
        }

        return back()
            ->withErrors(['email' => 'These credentials do not match our records.'])
            ->onlyInput('email');
    }
}
