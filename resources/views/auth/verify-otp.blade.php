<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0f172a">
    <title>Verify code | Company Supplies Inventory System</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-gradient-to-br from-slate-950 via-slate-900 to-sky-950 p-4 sm:p-6">
    <main class="w-full max-w-lg overflow-hidden rounded-3xl bg-white shadow-2xl shadow-slate-950/30 ring-1 ring-white/10">
        <div class="h-2 bg-gradient-to-r from-sky-500 via-cyan-400 to-sky-700"></div>
        <div class="p-7 sm:p-10">
            <a href="{{ route('login') }}" class="inline-flex items-center gap-3 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 focus-visible:ring-offset-4">
                <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-sky-50 text-sky-700 ring-1 ring-inset ring-sky-100">
                    <svg aria-hidden="true" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="m4 7 8-4 8 4v10l-8 4-8-4V7Zm0 0 8 4m8-4-8 4m0 0v10" /></svg>
                </span>
                <span class="text-sm font-bold tracking-tight text-slate-900">Company Supplies Inventory System</span>
            </a>

            <div class="mt-9 flex h-14 w-14 items-center justify-center rounded-2xl bg-sky-50 text-sky-700 ring-1 ring-inset ring-sky-100">
                <svg aria-hidden="true" class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="3.5" y="5.5" width="17" height="13" rx="2" stroke-width="1.7"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="m4.5 7 7.5 5.5L19.5 7"/></svg>
            </div>
            <p class="mt-6 text-xs font-bold uppercase tracking-[0.18em] text-sky-700">Step 2 of 3 · Verify email</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950">Check your inbox</h1>
            <p class="mt-3 text-sm leading-6 text-slate-500">Enter the six-digit code we sent to <span class="font-semibold text-slate-700">{{ $emailHint }}</span>. The code expires in five minutes.</p>

            @if (session('success'))
                <div role="status" class="mt-6 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm leading-5 text-sky-800">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div role="alert" class="mt-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <ul class="space-y-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif

            <form method="POST" action="{{ route('password.otp.verify') }}" class="mt-7 space-y-5" novalidate>
                @csrf
                <div>
                    <label for="otp" class="mb-2 block text-sm font-semibold text-slate-700">Verification code</label>
                    <input type="text" id="otp" name="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autofocus autocomplete="one-time-code" placeholder="000000" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-4 py-4 text-center font-mono text-3xl font-bold tracking-[0.45em] text-slate-900 shadow-inner outline-none transition placeholder:text-slate-300 focus:border-sky-500 focus:bg-white focus:ring-4 focus:ring-sky-100">
                    <p class="mt-2 text-xs text-slate-400">For your security, don’t share this code with anyone.</p>
                </div>
                <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-sky-700 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-sky-700/20 transition hover:bg-sky-800 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-sky-200">
                    Verify and continue
                    <svg aria-hidden="true" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m5 12 4 4L19 6" /></svg>
                </button>
            </form>

            <p class="mt-7 text-center text-sm text-slate-500">Didn’t receive it? <a href="{{ route('password.request') }}" class="font-semibold text-sky-700 transition hover:text-sky-800 hover:underline">Request another code</a></p>
        </div>
    </main>
</body>
</html>
