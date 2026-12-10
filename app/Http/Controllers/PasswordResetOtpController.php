<?php

namespace App\Http\Controllers;

use App\Mail\PasswordResetOtpMail;
use App\Models\PasswordResetOtp;
use App\Models\User;
use App\Services\ActivityLogger;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Throwable;

class PasswordResetOtpController extends Controller
{
    private function otpFailures(int $userId): array
    {
        $windowStart = now()->subHour()->timestamp;
        $failures = Cache::get("password-reset-otp-failures:{$userId}", []);

        return array_values(array_filter(
            $failures,
            fn (int $failedAt): bool => $failedAt > $windowStart
        ));
    }

    private function recordOtpFailure(int $userId): void
    {
        $failures = $this->otpFailures($userId);
        $failures[] = now()->timestamp;

        Cache::put("password-reset-otp-failures:{$userId}", $failures, now()->addHour());
    }

    private function otpFailuresAreLimited(int $userId): bool
    {
        return count($this->otpFailures($userId)) >= 10;
    }

    private function otpRecordIsExpired(PasswordResetOtp $otpRecord): bool
    {
        $sentAt = $otpRecord->sent_at;

        if (! $sentAt) {
            $sentAt = $otpRecord->expires_at?->copy()->subMinutes(5);
        }

        if (! $sentAt) {
            return true;
        }

        return $sentAt->copy()->addMinutes(5)->isPast();
    }

    public function showVerifyForm(Request $request): View|RedirectResponse
    {
        if (
            ! $request->session()->has('password_reset_otp_requested') ||
            ! $request->session()->has('password_reset_email')
        ) {
            return redirect()
                ->route('password.request')
                ->withErrors(['email' => 'Request a verification code before opening this page.']);
        }

        if (
            $request->session()->has('password_reset_user_id') &&
            $request->session()->has('password_reset_verified_at')
        ) {
            return redirect()->route('password.reset.form');
        }

        $email = (string) $request->session()->get('password_reset_email');
        [$localPart, $domain] = array_pad(explode('@', $email, 2), 2, '');
        $emailHint = $domain === ''
            ? $email
            : substr($localPart, 0, 1).str_repeat('•', min(max(strlen($localPart) - 1, 3), 8)).'@'.$domain;

        return view('auth.verify-otp', compact('emailHint'));
    }

    /**
     * Send a password reset OTP to the registered email.
     */
    public function sendOtp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $email = $validated['email'];
        $now = now();

        $successMessage = 'If the account is active, a verification code may be sent. Check your inbox for the latest code; new codes can be requested once every 60 seconds.';

        // Find an active registered account.
        $user = User::where('email', $email)
            ->where('is_active', true)
            ->first();

        if (! $user) {
            $request->session()->forget([
                'password_reset_email',
                'password_reset_user_id',
                'password_reset_verified_at',
                'password_reset_otp_requested',
            ]);
            $request->session()->put('password_reset_email', $email);
            $request->session()->put('password_reset_otp_requested', true);
            $request->session()->put('password_reset_otp_resend_available_at', $now->copy()->addSeconds(60)->timestamp);

            return redirect()
                ->route('password.otp.form')
                ->with('success', $successMessage);
        }

        if ($this->otpFailuresAreLimited($user->id)) {
            $request->session()->put('password_reset_email', $email);
            $request->session()->put('password_reset_otp_requested', true);
            $request->session()->put('password_reset_otp_resend_available_at', $now->copy()->addSeconds(60)->timestamp);

            return redirect()
                ->route('password.otp.form')
                ->with('success', $successMessage);
        }

        // Check the 60-second resend cooldown.
        $existingOtp = PasswordResetOtp::where('user_id', $user->id)
            ->first();

        if (
            $existingOtp &&
            $existingOtp->sent_at?->gt($now->copy()->subSeconds(60))
        ) {
            $request->session()->put('password_reset_email', $email);
            $request->session()->put('password_reset_otp_requested', true);
            $request->session()->put(
                'password_reset_otp_resend_available_at',
                $existingOtp->sent_at->copy()->addSeconds(60)->timestamp
            );

            if ((int) $request->session()->get('password_reset_user_id') !== $user->id) {
                $request->session()->forget([
                    'password_reset_user_id',
                    'password_reset_verified_at',
                ]);
            }

            return redirect()
                ->route('password.otp.form')
                ->with('success', $successMessage);
        }

        // Generate a secure six-digit OTP.
        $otp = (string) random_int(100000, 999999);

        // Store only the hashed OTP.
        PasswordResetOtp::updateOrCreate(
            ['user_id' => $user->id],
            [
                'otp_hash' => Hash::make($otp),
                'sent_at' => $now,
                'expires_at' => $now->copy()->addMinutes(5),
                'attempts' => 0,
                'verified_at' => null,
            ]
        );

        // Start a fresh recovery session only after the resend check passes.
        $request->session()->forget([
            'password_reset_email',
            'password_reset_user_id',
            'password_reset_verified_at',
            'password_reset_otp_requested',
            'password_reset_otp_resend_available_at',
        ]);
        $request->session()->put('password_reset_email', $email);
        $request->session()->put('password_reset_otp_requested', true);
        $request->session()->put('password_reset_otp_resend_available_at', $now->copy()->addSeconds(60)->timestamp);

        // Send the OTP email.
        try {
            Mail::to($user->email)->send(
                new PasswordResetOtpMail($otp)
            );
        } catch (Throwable $exception) {
            PasswordResetOtp::where('user_id', $user->id)->delete();
            $request->session()->forget([
                'password_reset_otp_requested',
                'password_reset_otp_resend_available_at',
            ]);

            report($exception);

            return back()->withErrors([
                'email' => 'Unable to send the verification code. Please try again later.',
            ])->withInput();
        }

        return redirect()
            ->route('password.otp.form')
            ->with('success', $successMessage);
    }

    /**
     * Verify the submitted six-digit OTP.
     */
    public function verifyOtp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'otp' => ['required', 'digits:6'],
        ]);

        // Get the email from the session.
        $email = $request->session()->get('password_reset_email');

        if (! $email) {
            return redirect()
                ->route('password.request')
                ->withErrors([
                    'email' => 'Please request a new verification code.',
                ]);
        }

        $user = User::where('email', $email)
            ->where('is_active', true)
            ->first();

        if (! $user) {
            return back()->withErrors([
                'otp' => 'Invalid or expired verification code.',
            ]);
        }

        if ($this->otpFailuresAreLimited($user->id)) {
            return back()->withErrors([
                'otp' => 'Invalid or expired verification code.',
            ]);
        }

        // Check and update the OTP inside a database transaction.
        $verificationResult = DB::transaction(function () use ($user, $validated) {

            $otpRecord = PasswordResetOtp::where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if (
                ! $otpRecord ||
                $otpRecord->verified_at !== null ||
                $this->otpRecordIsExpired($otpRecord)
            ) {
                return 'invalid';
            }

            // Check the submitted OTP against the stored hash.
            if (! Hash::check($validated['otp'], $otpRecord->otp_hash)) {
                $otpRecord->increment('attempts');

                return 'failed';
            }

            // Mark OTP as verified.
            $otpRecord->update([
                'verified_at' => now(),
                'attempts' => 0,
            ]);

            return 'verified';
        });

        if ($verificationResult === 'failed') {
            $this->recordOtpFailure($user->id);
        }

        if ($verificationResult !== 'verified') {
            return back()->withErrors([
                'otp' => 'Invalid or expired verification code.',
            ]);
        }

        Cache::forget("password-reset-otp-failures:{$user->id}");

        // Regenerate session ID after successful verification.
        $request->session()->regenerate();

        // Store verified recovery information.
        $request->session()->put([
            'password_reset_user_id' => $user->id,
            'password_reset_verified_at' => now()->timestamp,
        ]);

        return redirect()
            ->route('password.reset.form')
            ->with('success', 'Your email has been verified successfully.');
    }

    /**
     * Display the new password form.
     */
    public function showResetForm(Request $request): View|RedirectResponse
    {
        $userId = $request->session()->get('password_reset_user_id');

        $verifiedAt = $request->session()->get('password_reset_verified_at');

        if (! $userId || ! $verifiedAt) {
            return redirect()
                ->route('password.request')
                ->withErrors([
                    'email' => 'Please verify your email first.',
                ]);
        }

        // Check the 10-minute recovery session expiration.
        if (now()->timestamp - $verifiedAt > 600) {
            $request->session()->forget([
                'password_reset_email',
                'password_reset_user_id',
                'password_reset_verified_at',
            ]);

            return redirect()
                ->route('password.request')
                ->withErrors([
                    'email' => 'Your password reset session has expired. Please request a new code.',
                ]);
        }

        $user = User::whereKey($userId)
            ->where('is_active', true)
            ->first();

        $otpRecord = PasswordResetOtp::where('user_id', $userId)
            ->first();

        if (
            ! $user ||
            ! $otpRecord ||
            $otpRecord->verified_at === null
        ) {
            $request->session()->forget([
                'password_reset_email',
                'password_reset_user_id',
                'password_reset_verified_at',
            ]);

            return redirect()
                ->route('password.request')
                ->withErrors([
                    'email' => 'Your password reset session is invalid. Please request a new code.',
                ]);
        }

        return view('auth.reset-password');
    }

    /**
     * Save the user's new password.
     */
    public function resetPassword(Request $request): RedirectResponse
    {
        $sessionUserId = $request->session()->get('password_reset_user_id');
        $sessionUser = $sessionUserId
            ? User::query()->whereKey($sessionUserId)->where('is_active', true)->first()
            : null;

        $validated = $request->validate([
            'password' => [
                'required',
                'confirmed',
                Password::min(8)
                    ->mixedCase()
                    ->numbers()
                    ->symbols(),
                function (string $attribute, mixed $value, Closure $fail) use ($sessionUser) {
                    if ($sessionUser && Hash::check($value, $sessionUser->password)) {
                        $fail('Your new password must be different from your current password.');
                    }
                },
            ],
        ]);

        $userId = $request->session()->get('password_reset_user_id');

        $verifiedAt = $request->session()->get('password_reset_verified_at');

        if (! $userId || ! $verifiedAt) {
            return redirect()
                ->route('password.request')
                ->withErrors([
                    'email' => 'Please verify your email first.',
                ]);
        }

        // Enforce the 10-minute recovery session expiration.
        if (now()->timestamp - $verifiedAt > 600) {
            $request->session()->forget([
                'password_reset_email',
                'password_reset_user_id',
                'password_reset_verified_at',
            ]);

            return redirect()
                ->route('password.request')
                ->withErrors([
                    'email' => 'Your password reset session has expired. Please request a new code.',
                ]);
        }

        // Update the password safely inside a transaction.
        DB::transaction(function () use ($userId, $validated) {

            $user = User::whereKey($userId)
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            $otpRecord = PasswordResetOtp::where('user_id', $userId)
                ->lockForUpdate()
                ->first();

            if (
                ! $user ||
                ! $otpRecord ||
                $otpRecord->verified_at === null
            ) {
                throw ValidationException::withMessages([
                    'password' => 'Your password reset session is invalid. Please request a new code.',
                ]);
            }

            if (Hash::check($validated['password'], $user->password)) {
                throw ValidationException::withMessages([
                    'password' => 'Your new password must be different from your current password.',
                ]);
            }

            // Update password using the User model's password hashing.
            $user->password = $validated['password'];
            $user->save();

            if (config('session.driver') === 'database') {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }

            ActivityLogger::log(
                'password_reset',
                'Account password was successfully reset through email OTP verification.',
                'User',
                $user->name
            );

            // Delete the OTP after successful password reset.
            $otpRecord->delete();
        });

        // Clear recovery session.
        $request->session()->forget([
            'password_reset_email',
            'password_reset_user_id',
            'password_reset_verified_at',
            'password_reset_otp_requested',
            'password_reset_otp_resend_available_at',
        ]);

        // Regenerate session ID.
        $request->session()->regenerate();

        return redirect()
            ->route('login')
            ->with(
                'success',
                'Your password has been reset successfully. You can now log in using your new password.'
            );
    }
}
