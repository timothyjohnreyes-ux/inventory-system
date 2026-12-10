<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f1f5f9">
    <title>Reset password | Company Supplies Inventory System</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-100 p-4 sm:p-6">
    <main class="w-full max-w-lg overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl shadow-slate-900/10">
        <div class="h-1 bg-sky-600"></div>
        <div class="p-7 sm:p-10">
            <a href="{{ route('login') }}" class="inline-flex items-center gap-3 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 focus-visible:ring-offset-4">
                <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-sky-50 text-sky-700 ring-1 ring-inset ring-sky-100">
                    <img src="{{ asset('images/Streamlined%20Business%20Operations%20Icon.png') }}" alt="" class="h-6 w-6 object-contain">
                </span>
                <span class="text-sm font-bold tracking-tight text-slate-900">Company Supplies Inventory System</span>
            </a>

            <div class="mt-9 flex h-14 w-14 items-center justify-center rounded-2xl bg-sky-50 text-sky-700 ring-1 ring-inset ring-sky-100">
                <svg aria-hidden="true" class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M16 8V6a4 4 0 0 0-8 0v2m-2 0h12l1 12H5L6 8Zm3 4v1m6-1v1" /></svg>
            </div>
            <p class="mt-6 text-xs font-bold uppercase tracking-[0.18em] text-sky-700">Account recovery</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950">Reset your password</h1>
            <p class="mt-3 text-sm leading-6 text-slate-500">Enter the email address linked to your account. We’ll send a one-time code to verify it’s you.</p>

            @if (session('success'))
                <div role="status" class="mt-6 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm leading-5 text-sky-800">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div role="alert" class="mt-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <ul class="space-y-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif

            @php
                $resendAvailableAt = (int) session('password_reset_otp_resend_available_at', 0);
                $resendSeconds = max(0, $resendAvailableAt - now()->timestamp);
            @endphp

            <form method="POST" action="{{ route('password.email') }}" class="mt-7 space-y-5" novalidate>
                @csrf
                <div>
                    <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">Email address</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus placeholder="you@example.com" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-sky-500 focus:ring-4 focus:ring-sky-100">
                </div>
                <button type="submit" data-otp-resend-control data-resend-available-at="{{ $resendAvailableAt }}" data-default-label="Send verification code" @disabled($resendSeconds > 0) class="inline-flex w-full items-center justify-center gap-2 rounded-xl px-4 py-3 text-sm font-semibold text-white transition focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-sky-200 {{ $resendSeconds > 0 ? 'cursor-not-allowed bg-slate-400 shadow-none' : 'bg-sky-700 shadow-lg shadow-sky-700/20 hover:bg-sky-800' }}">
                    <span data-otp-resend-label>{{ $resendSeconds > 0 ? "Send code in {$resendSeconds}s" : 'Send verification code' }}</span>
                    <svg aria-hidden="true" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4.75 12h14.5m0 0-6-6m6 6-6 6" /></svg>
                </button>
            </form>

            <a href="{{ route('login') }}" class="mt-7 inline-flex w-full items-center justify-center gap-2 text-sm font-semibold text-slate-500 transition hover:text-slate-800">
                <svg aria-hidden="true" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19.25 12H4.75m0 0 6 6m-6-6 6-6" /></svg>
                Back to sign in
            </a>
        </div>
    </main>
</body>
</html>
