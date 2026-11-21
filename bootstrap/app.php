<?php

use App\Http\Middleware\InitializeUnreadHistoryCursors;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use App\Http\Middleware\RoleMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [InitializeUnreadHistoryCursors::class]);
        $middleware->alias([
            'role' => RoleMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn(Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (ThrottleRequestsException $exception, Request $request) {
            $retryAfter = max(1, (int) ($exception->getHeaders()['Retry-After'] ?? 60));
            $wait = $retryAfter >= 60
                ? ceil($retryAfter / 60).' minute'.(ceil($retryAfter / 60) === 1 ? '' : 's')
                : $retryAfter.' seconds';

            $errors = match ($request->route()?->getName()) {
                'password.email' => ['email' => "You've reached the verification code request limit. Please wait {$wait} before requesting another code."],
                'password.otp.verify' => ['otp' => "You've reached the OTP verification request limit. Please wait {$wait} before trying again."],
                'password.update' => ['password' => "You've reached the password reset request limit. Please wait {$wait} before trying again."],
                default => null,
            };

            if ($errors === null) {
                return null;
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => reset($errors),
                    'errors' => $errors,
                ], 429, $exception->getHeaders());
            }

            return back()
                ->withErrors($errors)
                ->withInput($request->except([
                    '_token',
                    'otp',
                    'password',
                    'password_confirmation',
                ]));
        });
    })->create();
