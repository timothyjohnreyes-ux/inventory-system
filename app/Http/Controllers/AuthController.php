<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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

        if (! Auth::attempt([
            ...$credentials,
            'is_active' => true,
        ])) {
            throw ValidationException::withMessages([
                'email' => 'Invalid email or password, or your account is inactive.',
            ]);
        }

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
