<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0f172a">
    <title>Login | Company Supplies Inventory System</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="flex min-h-screen items-center justify-center bg-slate-950 p-0 sm:p-5 lg:p-8">
    <main class="grid min-h-screen w-full overflow-hidden bg-white shadow-2xl shadow-slate-950/30 sm:min-h-0 sm:max-w-xl sm:rounded-3xl lg:min-h-[680px] lg:max-w-6xl lg:grid-cols-[1.05fr_0.95fr]">
        <aside
            aria-label="Inventory system introduction"
            class="relative hidden overflow-hidden bg-slate-900 bg-cover bg-center p-12 text-white lg:flex lg:flex-col lg:justify-between"
            style="background-image: linear-gradient(145deg, rgba(8, 47, 73, .70), rgba(15, 23, 42, .78)), url('{{ asset('images/login-side.webp') }}');">
            <div class="absolute inset-0 opacity-30" aria-hidden="true" style="background-image: radial-gradient(circle at 20% 20%, rgba(56,189,248,.7) 0, transparent 28%), radial-gradient(circle at 85% 80%, rgba(14,165,233,.65) 0, transparent 30%);"></div>
            <div class="relative z-10 flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-white/15 ring-1 ring-white/20 backdrop-blur">
                    <svg aria-hidden="true" class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="m4 7 8-4 8 4v10l-8 4-8-4V7Zm0 0 8 4m8-4-8 4m0 0v10" /></svg>
                </span>
                <span class="text-sm font-semibold tracking-wide text-white/90">Company Supplies Inventory System</span>
            </div>

            <div class="relative z-10 max-w-lg">
                <span class="mb-5 inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3.5 py-1.5 text-xs font-semibold text-sky-100 backdrop-blur">
                    <span class="h-1.5 w-1.5 rounded-full bg-sky-300"></span>
                    Inventory at a glance
                </span>
                <h1 class="text-4xl font-bold leading-tight tracking-tight xl:text-5xl">Keep every item<br>in its right place.</h1>
                <p class="mt-5 max-w-md text-base leading-7 text-slate-200">A clear view of available company supplies, recent movements, and team activity—all in one place.</p>
            </div>

            <p class="relative z-10 text-xs font-medium text-white/60">Organized supplies. Confident decisions.</p>
        </aside>

        <section class="flex items-center justify-center px-6 py-10 sm:px-10 sm:py-12 lg:px-14">
            <div class="w-full max-w-md">
                <div class="mb-9 lg:hidden">
                    <span class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-sky-50 text-sky-700 ring-1 ring-inset ring-sky-100">
                        <svg aria-hidden="true" class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="m4 7 8-4 8 4v10l-8 4-8-4V7Zm0 0 8 4m8-4-8 4m0 0v10" /></svg>
                    </span>
                </div>

                <p class="text-xs font-bold uppercase tracking-[0.18em] text-sky-700">Welcome back</p>
                <h2 class="mt-2 text-3xl font-bold tracking-tight text-slate-950">Sign in to your account</h2>
                <p class="mt-2 text-sm leading-6 text-slate-500">Enter your account details to continue to your inventory.</p>

                @if (session('success'))
                    <div role="status" class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('success') }}</div>
                @endif

                @if ($errors->any())
                    <div role="alert" class="mt-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        <p class="font-semibold">We couldn't sign you in.</p>
                        <ul class="mt-1.5 space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('login.submit') }}" class="mt-8 space-y-5" novalidate>
                    @csrf
                    <div>
                        <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">Email address</label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email" autofocus required placeholder="you@example.com" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-sky-500 focus:ring-4 focus:ring-sky-100">
                    </div>

                    <div>
                        <div class="mb-2 flex items-center justify-between gap-3">
                            <label for="password" class="text-sm font-semibold text-slate-700">Password</label>
                            <a href="{{ route('password.request') }}" class="text-xs font-semibold text-sky-700 transition hover:text-sky-800 hover:underline">Forgot password?</a>
                        </div>
                        <div class="relative">
                            <input type="password" id="password" name="password" autocomplete="current-password" required placeholder="Enter your password" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 pr-12 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-sky-500 focus:ring-4 focus:ring-sky-100">
                            <button type="button" data-password-toggle data-password-target="password" aria-label="Show password" title="Show password" class="absolute inset-y-0 right-0 inline-flex w-12 items-center justify-center rounded-r-xl text-slate-400 transition hover:text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-sky-500">
                                <svg data-eye-show aria-hidden="true" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M2.25 12s3.5-6.25 9.75-6.25S21.75 12 21.75 12 18.25 18.25 12 18.25 2.25 12 2.25 12Z"/><circle cx="12" cy="12" r="2.5" stroke-width="1.7"/></svg>
                                <svg data-eye-hide aria-hidden="true" class="hidden h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.9A10.7 10.7 0 0 1 12 5.75c6.25 0 9.75 6.25 9.75 6.25a17 17 0 0 1-3.05 3.65M6.15 6.15C3.65 7.8 2.25 12 2.25 12s3.5 6.25 9.75 6.25c1.15 0 2.2-.2 3.15-.55"/></svg>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-sky-700 px-4 py-3 text-sm font-semibold text-white shadow-lg shadow-sky-700/20 transition hover:bg-sky-800 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-sky-200">
                        Sign in
                        <svg aria-hidden="true" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4.75 12h14.5m0 0-6-6m6 6-6 6" /></svg>
                    </button>
                </form>

                <p class="mt-8 text-center text-xs text-slate-400">Secure access to your inventory workspace</p>
            </div>
        </section>
    </main>
</body>
</html>
