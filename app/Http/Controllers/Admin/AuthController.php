<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function show(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('admin.home');
        }

        return view('admin.login');
    }

    /** Failed attempts allowed per account (and per IP) before a lockout. */
    public const MAX_ATTEMPTS = 5;

    /** Lockout duration, in seconds. */
    public const LOCKOUT_SECONDS = 900;

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        // Brute-force protection: per account and per IP, on top of the route throttle.
        $keys = [
            'login:account:'.Str::lower($credentials['email']),
            'login:ip:'.$request->ip(),
        ];

        foreach ($keys as $key) {
            if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
                $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

                throw ValidationException::withMessages([
                    'email' => "Trop de tentatives. Réessayez dans {$minutes} minute(s).",
                ]);
            }
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            foreach ($keys as $key) {
                RateLimiter::hit($key, self::LOCKOUT_SECONDS);
            }

            throw ValidationException::withMessages(['email' => 'Identifiants incorrects.']);
        }

        RateLimiter::clear($keys[0]);
        $request->session()->regenerate();

        return redirect()->intended(route('admin.home'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
