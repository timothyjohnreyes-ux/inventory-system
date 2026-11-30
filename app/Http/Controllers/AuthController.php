<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $limiterKey = strtolower($credentials['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($limiterKey, 5)) {
            $seconds = RateLimiter::availableIn($limiterKey);
            $wait = $seconds >= 60 ? ceil($seconds / 60).' minute'.(ceil($seconds / 60) === 1 ? '' : 's') : $seconds.' seconds';

            throw ValidationException::withMessages([
                'email' => "Too many login attempts. Please wait {$wait} before trying again.",
            ]);
        }

        if (! Auth::attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
            'is_active' => true,
        ])) {
            RateLimiter::hit($limiterKey, 60);

            throw ValidationException::withMessages([
                'email' => 'Invalid email or password, or your account is inactive.',
            ]);
        }

        RateLimiter::clear($limiterKey);

        $user = Auth::user();

        $request->session()->regenerate();

        ActivityLogger::log(
            'login',
            "User {$user->name} ({$user->email}) logged in successfully.",
            'Authentication',
            $user->name
        );

        return redirect()->intended(
            route('dashboard')
        );
    }

    public function logout(Request $request)
    {
        $user = $request->user();

        ActivityLogger::log(
            'logout',
            "User {$user->name} ({$user->email}) logged out.",
            'Authentication',
            $user->name
        );

        Auth::Logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
