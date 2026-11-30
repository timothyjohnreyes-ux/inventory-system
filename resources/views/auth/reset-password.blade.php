<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0f172a">
    <title>Choose a new password | Company Supplies Inventory System</title>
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

            <div class="mt-9 flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-100">
                <svg aria-hidden="true" class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M7 10V7a5 5 0 0 1 10 0v3m-12 0h14l1 11H4l1-11Zm6 4v3" /></svg>
            </div>
            <p class="mt-6 text-xs font-bold uppercase tracking-[0.18em] text-sky-700">Step 3 of 3 · New password</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950">Secure your account</h1>
            <p class="mt-3 text-sm leading-6 text-slate-500">Your email is verified. Choose a strong password that is different from your current one.</p>

            @if ($errors->any())
                <div role="alert" class="mt-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <ul class="space-y-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif

            <form method="POST" action="{{ route('password.update') }}" class="mt-7 space-y-5" novalidate>
                @csrf
                <div>
                    <label for="password" class="mb-2 block text-sm font-semibold text-slate-700">New password</label>
                    <div class="relative">
                        <input type="password" id="password" name="password" autocomplete="new-password" required placeholder="At least 8 characters" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 pr-12 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-sky-500 focus:ring-4 focus:ring-sky-100">
                        <button type="button" data-password-toggle data-password-target="password" aria-label="Show password" title="Show password" class="absolute inset-y-0 right-0 inline-flex w-12 items-center justify-center rounded-r-xl text-slate-400 transition hover:text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-sky-500">
                            <svg data-eye-show aria-hidden="true" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M2.25 12s3.5-6.25 9.75-6.25S21.75 12 21.75 12 18.25 18.25 12 18.25 2.25 12 2.25 12Z"/><circle cx="12" cy="12" r="2.5" stroke-width="1.7"/></svg>
                            <svg data-eye-hide aria-hidden="true" class="hidden h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.9A10.7 10.7 0 0 1 12 5.75c6.25 0 9.75 6.25 9.75 6.25a17 17 0 0 1-3.05 3.65M6.15 6.15C3.65 7.8 2.25 12 2.25 12s3.5 6.25 9.75 6.25c1.15 0 2.2-.2 3.15-.55"/></svg>
                        </button>
                    </div>
                    <p class="mt-2 text-xs text-slate-400">Use uppercase and lowercase letters, a number, and a symbol.</p>
                </div>
                <div>
                    <label for="password_confirmation" class="mb-2 block text-sm font-semibold text-slate-700">Confirm new password</label>
                    <div class="relative">
                        <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required placeholder="Enter the password again" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 pr-12 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-sky-500 focus:ring-4 focus:ring-sky-100">
                        <button type="button" data-password-toggle data-password-target="password_confirmation" aria-label="Show password" title="Show password" class="absolute inset-y-0 right-0 inline-flex w-12 items-center justify-center rounded-r-xl text-slate-400 transition hover:text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-sky-500">
                            <svg data-eye-show aria-hidden="true" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M2.25 12s3.5-6.25 9.75-6.25S21.75 12 21.75 12 18.25 18.25 12 18.25 2.25 12 2.25 12Z"/><circle cx="12" cy="12" r="2.5" stroke-width="1.7"/></svg>
                            <svg data-eye-hide aria-hidden="true" class="hidden h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.9A10.7 10.7 0 0 1 12 5.75c6.25 0 9.75 6.25 9.75 6.25a17 17 0 0 1-3.05 3.65M6.15 6.15C3.65 7.8 2.25 12 2.25 12s3.5 6.25 9.75 6.25c1.15 0 2.2-.2 3.15-.55"/></svg>
                        </button>
                    </div>
                </div>
                <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-sky-700 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-sky-700/20 transition hover:bg-sky-800 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-sky-200">
                    Update password
                    <svg aria-hidden="true" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m5 12 4 4L19 6" /></svg>
                </button>
            </form>
        </div>
    </main>
</body>
</html>
