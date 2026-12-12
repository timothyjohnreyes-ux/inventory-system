@php
$currentSection = match (true) {
request()->routeIs('dashboard') => 'Dashboard',
request()->routeIs('products.*') => 'Supplies',
request()->routeIs('categories.*') => 'Supply Categories',
request()->routeIs('departments.*') => 'Departments',
request()->routeIs('stock-transactions.*') => 'Supplies Movement History',
request()->routeIs('stock-adjustments.*') => 'Inventory Adjustments',
request()->routeIs('activity-logs.*') => 'Activity Log',
request()->routeIs('users.*') => 'User Management',
default => 'Inventory',
};
@endphp
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f8fafc">
    <title>{{ $title ?? $currentSection.' | '.config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen overflow-x-hidden bg-slate-50 text-slate-800 antialiased">
    <div class="flex min-h-screen flex-col lg:flex-row">
        <aside class="relative z-40 w-full shrink-0 border-b border-slate-200 bg-white lg:sticky lg:top-0 lg:flex lg:h-screen lg:w-64 lg:flex-col lg:border-b-0 lg:border-r">
            <div class="flex items-center justify-between">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-5 py-5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-sky-500 lg:px-6 lg:py-6">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-sky-600 text-white shadow-sm shadow-sky-600/25">
                        <img
                            src="{{ asset('images/Streamlined%20Business%20Operations%20Icon.png') }}"
                            alt=""
                            class="h-6 w-6 rounded object-contain"
                        >
                    </span>
                    <span class="min-w-0">
                        <span class="block truncate text-lg font-bold tracking-tight text-slate-950">Company Supplies</span>
                        <span class="mt-0.5 block text-[11px] font-semibold uppercase tracking-[0.16em] text-slate-400">Inventory System</span>
                    </span>
                </a>

                <button type="button" class="mr-4 inline-flex h-11 w-11 items-center justify-center rounded-xl text-slate-600 transition hover:bg-slate-100 hover:text-slate-950 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 lg:hidden" aria-label="Open navigation menu" aria-expanded="false" aria-controls="main-navigation" data-mobile-nav-toggle>
                    <svg aria-hidden="true" class="h-6 w-6" data-menu-open-icon fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                    <svg aria-hidden="true" class="hidden h-6 w-6" data-menu-close-icon fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m6 6 12 12M18 6 6 18" />
                    </svg>
                </button>
            </div>

            <nav id="main-navigation" class="pointer-events-none absolute inset-x-0 top-full z-50 flex max-h-[80vh] -translate-y-2 flex-col gap-1 overflow-y-auto border-t border-slate-100 bg-white px-4 py-4 opacity-0 shadow-xl transition-[opacity,transform] duration-200 ease-out lg:pointer-events-auto lg:static lg:z-auto lg:max-h-none lg:flex-1 lg:translate-y-0 lg:space-y-1.5 lg:overflow-y-auto lg:border-t-0 lg:px-4 lg:py-5 lg:opacity-100 lg:shadow-none" aria-label="Main navigation">
                <a href="{{ route('dashboard') }}" @class([ 'group flex w-full items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 focus-visible:ring-offset-2' , 'bg-sky-600 text-white shadow-sm shadow-sky-600/20'=> request()->routeIs('dashboard'),
                    'text-slate-600 hover:bg-slate-100 hover:text-slate-950' => ! request()->routeIs('dashboard'),
                    ]) @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                    <svg aria-hidden="true" class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3.75 13.5h7.5V3.75h-7.5v9.75Zm9 6.75h7.5V10.5h-7.5v9.75Zm0-12h7.5V3.75h-7.5v4.5Zm-9 12h7.5v-4.5h-7.5v4.5Z" />
                    </svg>
                    Dashboard
                </a>

                <a href="{{ route('products.index') }}" @class([ 'group flex w-full items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 focus-visible:ring-offset-2' , 'bg-sky-600 text-white shadow-sm shadow-sky-600/20'=> request()->routeIs('products.*'),
                    'text-slate-600 hover:bg-slate-100 hover:text-slate-950' => ! request()->routeIs('products.*'),
                    ]) @if (request()->routeIs('products.*')) aria-current="page" @endif>
                    <svg aria-hidden="true" class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Zm0 0v9m8-4.5-8 4.5m-8-4.5 8 4.5m0 0V21" />
                    </svg>
                    Supplies
                </a>

                <a href="{{ route('categories.index') }}" @class([ 'group flex w-full items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 focus-visible:ring-offset-2' , 'bg-sky-600 text-white shadow-sm shadow-sky-600/20'=> request()->routeIs('categories.*'),
                    'text-slate-600 hover:bg-slate-100 hover:text-slate-950' => ! request()->routeIs('categories.*'),
                    ]) @if (request()->routeIs('categories.*')) aria-current="page" @endif>
                    <svg aria-hidden="true" class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 4.75A1.75 1.75 0 0 1 5.75 3h4.5A1.75 1.75 0 0 1 12 4.75v4.5A1.75 1.75 0 0 1 10.25 11h-4.5A1.75 1.75 0 0 1 4 9.25v-4.5Zm8 10A1.75 1.75 0 0 1 13.75 13h4.5A1.75 1.75 0 0 1 20 14.75v4.5A1.75 1.75 0 0 1 18.25 21h-4.5A1.75 1.75 0 0 1 12 19.25v-4.5Zm0-10A1.75 1.75 0 0 1 13.75 3h4.5A1.75 1.75 0 0 1 20 4.75v4.5A1.75 1.75 0 0 1 18.25 11h-4.5A1.75 1.75 0 0 1 12 9.25v-4.5Zm-8 10A1.75 1.75 0 0 1 5.75 13h4.5A1.75 1.75 0 0 1 12 14.75v4.5A1.75 1.75 0 0 1 10.25 21h-4.5A1.75 1.75 0 0 1 4 19.25v-4.5Z" />
                    </svg>
                    Supply Categories
                </a>

                <a href="{{ route('stock-transactions.index') }}" @class([ 'group flex w-full items-center justify-between gap-5 rounded-xl px-4 py-3 text-sm font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 focus-visible:ring-offset-2' , 'bg-sky-600 text-white shadow-sm shadow-sky-600/20'=> request()->routeIs('stock-transactions.*'),
                    'text-slate-600 hover:bg-slate-100 hover:text-slate-950' => ! request()->routeIs('stock-transactions.*'),
                    ]) @if (request()->routeIs('stock-transactions.*')) aria-current="page" @endif>
                    <span class="flex items-center gap-3">
                        <svg aria-hidden="true" class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4l2.5 1.5M20.25 12a8.25 8.25 0 1 1-2.42-5.83M20.25 4.5v4.75H15.5" />
                        </svg>
                        Supplies Movement History
                    </span>
                    @if ($unreadStockTransactionCount > 0)
                    <span class="inline-flex min-w-6 items-center justify-center rounded-full bg-rose-600 px-2 py-1 text-xs font-bold leading-none text-white ring-2 ring-white" aria-label="{{ $unreadStockTransactionCount }} unread transactions">
                        {{ $unreadStockTransactionCount > 99 ? '99+' : $unreadStockTransactionCount }}
                    </span>
                    @endif
                </a>

                <a href="{{ route('stock-adjustments.index') }}" @class([ 'group flex w-full items-center justify-between gap-5 rounded-xl px-4 py-3 text-sm font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 focus-visible:ring-offset-2' , 'bg-sky-600 text-white shadow-sm shadow-sky-600/20'=> request()->routeIs('stock-adjustments.*'),
                    'text-slate-600 hover:bg-slate-100 hover:text-slate-950' => ! request()->routeIs('stock-adjustments.*'),
                    ]) @if (request()->routeIs('stock-adjustments.*')) aria-current="page" @endif>
                    <span class="flex items-center gap-3">
                        <svg aria-hidden="true" class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 5v14m-7-7h14" />
                        </svg>
                        Inventory Adjustments
                    </span>
                    @if ($unreadStockAdjustmentCount > 0)
                    <span class="inline-flex min-w-6 items-center justify-center rounded-full bg-rose-600 px-2 py-1 text-xs font-bold leading-none text-white ring-2 ring-white" aria-label="{{ $unreadStockAdjustmentCount }} unread inventory adjustments">
                        {{ $unreadStockAdjustmentCount > 99 ? '99+' : $unreadStockAdjustmentCount }}
                    </span>
                    @endif
                </a>

                @if (auth()->user()->isAdmin())
                <a href="{{ route('activity-logs.index') }}" @class([ 'group flex w-full items-center justify-between gap-5 rounded-xl px-4 py-3 text-sm font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 focus-visible:ring-offset-2' , 'bg-sky-600 text-white shadow-sm shadow-sky-600/20'=> request()->routeIs('activity-logs.*'),
                    'text-slate-600 hover:bg-slate-100 hover:text-slate-950' => ! request()->routeIs('activity-logs.*'),
                    ]) @if (request()->routeIs('activity-logs.*')) aria-current="page" @endif>
                    <span class="flex items-center gap-3">
                        <svg aria-hidden="true" class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6.75A2.75 2.75 0 0 1 6.75 4h10.5A2.75 2.75 0 0 1 20 6.75v10.5A2.75 2.75 0 0 1 17.25 20H6.75A2.75 2.75 0 0 1 4 17.25V6.75ZM8 8h8m-8 4h8m-8 4h4" />
                        </svg>
                        Activity Log
                    </span>
                    @if ($unreadActivityLogCount > 0)
                    <span class="inline-flex min-w-6 items-center justify-center rounded-full bg-rose-600 px-2 py-1 text-xs font-bold leading-none text-white ring-2 ring-white" aria-label="{{ $unreadActivityLogCount }} unread activity records">
                        {{ $unreadActivityLogCount > 99 ? '99+' : $unreadActivityLogCount }}
                    </span>
                    @endif
                </a>

                <a href="{{ route('users.index') }}" @class([ 'group flex w-full items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 focus-visible:ring-offset-2', 'bg-sky-600 text-white shadow-sm shadow-sky-600/20' => request()->routeIs('users.*'), 'text-slate-600 hover:bg-slate-100 hover:text-slate-950' => ! request()->routeIs('users.*') ]) @if (request()->routeIs('users.*')) aria-current="page" @endif>
                    <svg aria-hidden="true" class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2m16 0v-2a4 4 0 0 0-3-3.87M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm8-1a4 4 0 1 0 0-8" />
                    </svg>
                    User Management
                </a>

                <a href="{{ route('departments.index') }}" @class([ 'group flex w-full items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 focus-visible:ring-offset-2', 'bg-sky-600 text-white shadow-sm shadow-sky-600/20' => request()->routeIs('departments.*'), 'text-slate-600 hover:bg-slate-100 hover:text-slate-950' => ! request()->routeIs('departments.*') ]) @if (request()->routeIs('departments.*')) aria-current="page" @endif>
                    <svg aria-hidden="true" class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 21h18M5 21V7l8-4v18m0-12h6v12M8 9v.01M8 12v.01M8 15v.01M8 18v.01M16 13v.01M16 16v.01M16 19v.01" />
                    </svg>
                    Departments
                </a>
                @endif

                <button
                    type="button"
                    data-modal-open="logoutConfirmModal"
                    class="mt-3 inline-flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-600 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 focus-visible:ring-offset-2 lg:hidden">
                    <svg aria-hidden="true" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15.75 8.25V5.5A1.75 1.75 0 0 0 14 3.75H6.5A1.75 1.75 0 0 0 4.75 5.5v13A1.75 1.75 0 0 0 6.5 20.25H14a1.75 1.75 0 0 0 1.75-1.75v-2.75M10 12h10m0 0-3.5-3.5M20 12l-3.5 3.5" />
                    </svg>
                    Log out
                </button>

            </nav>

            <div class="hidden border-t border-slate-100 p-5 lg:block">
                <div class="rounded-2xl bg-slate-50 p-4">
                    <p class="text-xs font-bold uppercase tracking-[0.14em] text-slate-500">Supplies Management</p>
                    <p class="mt-2 text-xs leading-5 text-slate-500">Manage company supplies, categories, departments, and recent inventory movements.</p>
                </div>


                <button
                    type="button"
                    data-modal-open="logoutConfirmModal"
                    class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-600 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 focus-visible:ring-offset-2">
                    <svg aria-hidden="true" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15.75 8.25V5.5A1.75 1.75 0 0 0 14 3.75H6.5A1.75 1.75 0 0 0 4.75 5.5v13A1.75 1.75 0 0 0 6.5 20.25H14a1.75 1.75 0 0 0 1.75-1.75v-2.75M10 12h10m0 0-3.5-3.5M20 12l-3.5 3.5" />
                    </svg>
                    Log out
                </button>

            </div>
        </aside>

        <div class="flex min-h-screen min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 shadow-sm shadow-slate-900/[0.02] backdrop-blur">
                <div class="mx-auto flex h-16 w-full max-w-7xl items-center justify-between gap-4 px-5 sm:px-8">
                    <div class="min-w-0">
                        <p class="hidden text-[10px] font-bold uppercase tracking-[0.18em] text-slate-400 sm:block">Company Supplies Inventory System</p>
                        <p class="truncate text-sm font-semibold text-slate-800">{{ $currentSection }}</p>
                    </div>

                    @auth
                    <div class="flex max-w-[min(14rem,52vw)] items-center gap-2 sm:max-w-72 sm:gap-3 sm:px-3 sm:py-2">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sm font-bold uppercase text-sky-700 ring-1 ring-inset ring-sky-100 sm:h-10 sm:w-10 sm:rounded-2xl" aria-hidden="true">
                            {{ \Illuminate\Support\Str::substr(auth()->user()->name, 0, 1) }}
                        </div>

                        <div class="min-w-0 flex-1">
                            <p class="hidden text-[10px] font-bold uppercase tracking-[0.14em] text-slate-400 sm:block">Signed in as</p>
                            <p class="truncate text-sm font-semibold leading-5 text-slate-900" title="{{ auth()->user()->name }}">
                                {{ auth()->user()->name }}
                            </p>
                        </div>

                        <span class="shrink-0 rounded-full bg-emerald-50 px-2 py-1 text-[9px] font-bold uppercase tracking-wide text-emerald-700 ring-1 ring-inset ring-emerald-100 sm:px-2.5 sm:text-[10px]">
                            {{ auth()->user()->role }}
                        </span>
                    </div>
                    @endauth
                </div>
            </header>

            <main class="mx-auto w-full min-w-0 max-w-7xl flex-1 overflow-x-hidden px-4 py-6 sm:px-8 sm:py-8">
                @if (session('success'))
                <div role="status" class="mb-6 flex items-start justify-between gap-4 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-sm font-medium text-emerald-900 shadow-sm shadow-emerald-900/[0.03] sm:px-5">
                    <div class="flex items-start gap-3">
                        <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                            <svg aria-hidden="true" class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 20 20">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m5 10 3 3 7-7" />
                            </svg>
                        </span>
                        <span>{{ session('success') }}</span>
                    </div>
                    <button type="button" class="-mr-1 -mt-1 rounded-lg p-1 text-lg leading-none text-emerald-700 transition hover:bg-emerald-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500" aria-label="Dismiss success message" onclick="this.parentElement.remove()">&times;</button>
                </div>
                @endif

                @if (session('error'))
                <div role="alert" class="mb-6 flex items-start justify-between gap-4 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-sm font-medium text-rose-900 shadow-sm shadow-rose-900/[0.03] sm:px-5">
                    <div class="flex items-start gap-3">
                        <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-rose-100 text-rose-700">
                            <svg aria-hidden="true" class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 20 20">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6v4m0 4h.01M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Z" />
                            </svg>
                        </span>
                        <span>{{ session('error') }}</span>
                    </div>
                    <button type="button" class="-mr-1 -mt-1 rounded-lg p-1 text-lg leading-none text-rose-700 transition hover:bg-rose-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500" aria-label="Dismiss error message" onclick="this.parentElement.remove()">&times;</button>
                </div>
                @endif

                @if (session('info'))
                <div role="status" class="mb-6 flex items-start justify-between gap-4 rounded-2xl border border-sky-200 bg-sky-50 px-4 py-3.5 text-sm font-medium text-sky-900 shadow-sm shadow-sky-900/[0.03] sm:px-5">
                    <div class="flex items-start gap-3">
                        <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-sky-100 text-sky-700">
                            <svg aria-hidden="true" class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 20 20">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v5m0-8h.01M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Z" />
                            </svg>
                        </span>
                        <span>{{ session('info') }}</span>
                    </div>
                    <button type="button" class="-mr-1 -mt-1 rounded-lg p-1 text-lg leading-none text-sky-700 transition hover:bg-sky-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500" aria-label="Dismiss information message" onclick="this.parentElement.remove()">&times;</button>
                </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    @auth
    <div id="inventoryAssistantWidget" class="fixed bottom-4 right-4 z-40 flex flex-col items-end sm:bottom-6 sm:right-6">
        <section
            id="inventoryAssistantPanel"
            role="dialog"
            aria-modal="false"
            aria-labelledby="inventoryAssistantTitle"
            aria-hidden="true"
            class="mb-3 hidden w-[90vw] max-w-sm overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl shadow-slate-900/20 sm:mb-4">
            <header class="flex items-center justify-between gap-3 bg-sky-700 px-4 py-3 text-white">
                <div>
                    <h2 id="inventoryAssistantTitle" class="text-sm font-semibold">Inventory Assistant</h2>
                    <p class="mt-0.5 text-xs text-sky-100">Ask about current stock levels</p>
                </div>
                <button
                    type="button"
                    id="inventoryAssistantClose"
                    class="rounded-lg p-2 text-sky-100 transition hover:bg-sky-600 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                    aria-label="Close Inventory Assistant">
                    <svg aria-hidden="true" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m6 6 12 12M18 6 6 18" />
                    </svg>
                </button>
                <button
                    type="button"
                    id="inventoryAssistantHide"
                    class="rounded-lg p-2 text-sky-100 transition hover:bg-sky-600 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                    aria-label="Hide Inventory Assistant"
                    title="Hide assistant">
                    <svg aria-hidden="true" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7" />
                    </svg>
                </button>
            </header>

            <div id="assistantMessages" class="flex max-h-72 min-h-44 flex-col gap-3 overflow-y-auto bg-slate-50 p-3" role="log" aria-live="polite" aria-relevant="additions text">
                <div class="mr-auto max-w-[90%]">
                    <p class="mb-1 px-1 text-[11px] font-semibold text-slate-500">Inventory Assistant</p>
                    <p class="whitespace-pre-wrap break-words rounded-2xl rounded-tl-md bg-white px-3 py-2.5 text-sm text-slate-700 shadow-sm">Hello! I can check stock, compare supplies, review recent movements, and estimate stock value from recorded prices.</p>
                </div>
            </div>

            <div class="flex flex-wrap gap-2 border-t border-slate-100 bg-white px-3 pt-3" aria-label="Suggested questions">
                <button type="button" data-assistant-prompt="List the supplies that are low on stock and how many are left." class="rounded-full border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-600 transition hover:border-sky-300 hover:bg-sky-50 hover:text-sky-700">Low stock</button>
                <button type="button" data-assistant-prompt="Which supplies are out of stock?" class="rounded-full border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-600 transition hover:border-sky-300 hover:bg-sky-50 hover:text-sky-700">Out of stock</button>
                <button type="button" data-assistant-prompt="Summarize the most recent stock movements." class="rounded-full border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-600 transition hover:border-sky-300 hover:bg-sky-50 hover:text-sky-700">Recent movements</button>
            </div>

            <form id="inventoryAssistantForm" action="{{ route('assistant.chat') }}" method="POST" class="border-t border-slate-200 bg-white p-3">
                @csrf
                <label for="assistantMessage" class="sr-only">Your question</label>
                <div class="flex items-end gap-2">
                    <textarea
                        id="assistantMessage"
                        name="message"
                        rows="2"
                        maxlength="1000"
                        required
                        placeholder="Ask about your inventory..."
                        class="min-h-11 min-w-0 flex-1 resize-none rounded-xl border border-slate-300 px-3 py-2.5 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-100"></textarea>
                    <button
                        id="assistantSendButton"
                        type="submit"
                        class="inline-flex h-11 shrink-0 items-center justify-center rounded-xl bg-sky-600 px-4 text-sm font-semibold text-white transition hover:bg-sky-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60">
                        Send
                    </button>
                </div>
                <p id="assistantStatus" class="mt-2 min-h-4 text-xs text-slate-500" role="status" aria-live="polite"></p>
            </form>
        </section>

        <button
            id="inventoryAssistantToggle"
            type="button"
            aria-label="Open Inventory Assistant"
            aria-controls="inventoryAssistantPanel"
            aria-expanded="false"
            class="inline-flex h-14 w-14 items-center justify-center rounded-full bg-sky-700 text-white shadow-lg shadow-sky-900/25 transition hover:-translate-y-0.5 hover:bg-sky-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 focus-visible:ring-offset-2">
            <svg aria-hidden="true" class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8M8 14h5m7-2a8 8 0 0 1-8 8 8.7 8.7 0 0 1-4-.98L4 20l.98-4A8 8 0 1 1 20 12Z" />
            </svg>
            <span class="sr-only">Open Inventory Assistant</span>
        </button>
    </div>
    <button
        type="button"
        id="inventoryAssistantRestore"
        class="fixed right-0 top-1/2 z-40 hidden h-12 w-9 -translate-y-1/2 items-center justify-center rounded-l-xl bg-sky-700 text-white shadow-lg shadow-sky-900/20 transition hover:w-11 hover:bg-sky-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 focus-visible:ring-offset-2"
        aria-label="Show Inventory Assistant"
        title="Show Inventory Assistant">
        <svg aria-hidden="true" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="m15 5-7 7 7 7" />
        </svg>
    </button>
    @endauth

    <div id="logoutConfirmModal" data-modal role="alertdialog" aria-modal="true" aria-labelledby="logout-confirm-title" aria-describedby="logout-confirm-description" class="fixed inset-0 z-[100] hidden items-start justify-center overflow-y-auto overscroll-contain bg-slate-950/60 p-4 backdrop-blur-sm sm:items-center">
        <div class="w-full max-w-md overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-2xl shadow-slate-950/25">
            <div class="p-6 sm:p-7">
                <div>
                    <h2 id="logout-confirm-title" class="text-lg font-semibold text-slate-950">Log out?</h2>
                    <p id="logout-confirm-description" class="mt-2 text-sm leading-6 text-slate-600">Are you sure you want to log out?</p>
                </div>

                <div class="mt-7 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <button type="button" data-modal-close class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-400 focus-visible:ring-offset-2">Cancel</button>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-rose-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-rose-600/20 transition hover:bg-rose-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 focus-visible:ring-offset-2 sm:w-auto">
                            <svg aria-hidden="true" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15.75 8.25V5.5A1.75 1.75 0 0 0 14 3.75H6.5A1.75 1.75 0 0 0 4.75 5.5v13A1.75 1.75 0 0 0 6.5 20.25H14a1.75 1.75 0 0 0 1.75-1.75v-2.75M10 12h10m0 0-3.5-3.5M20 12l-3.5 3.5" />
                            </svg>
                            Log out
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>

</html>
