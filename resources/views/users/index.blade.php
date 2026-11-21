@extends('layouts.app')

@section('content')
<div class="mb-7 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <p class="mb-2 text-xs font-bold uppercase tracking-[0.18em] text-sky-600">Administration</p>
        <h1 class="text-3xl font-bold tracking-tight text-slate-950">User Management</h1>
        <p class="mt-2 text-sm text-slate-500">Manage Admin, Staff, and Viewer accounts.</p>
    </div>
    <button type="button" data-modal-open="addUserModal" class="inline-flex w-fit items-center gap-2 rounded-xl bg-sky-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-sky-600/20 transition hover:bg-sky-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 focus-visible:ring-offset-2">
        <svg aria-hidden="true" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14m-7-7h14" /></svg>
        Add user
    </button>
</div>

@if ($errors->any() && ! in_array(old('form_context'), ['add_user', 'edit_user'], true))
<div role="alert" class="mb-6 rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm text-rose-800 shadow-sm">
    <p class="font-semibold">We couldn’t update this account.</p>
    <ul class="mt-1 list-inside list-disc">
        @foreach ($errors->all() as $error)
        <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif

<section class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="user-filters-heading">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 id="user-filters-heading" class="text-base font-semibold text-slate-900">Find users</h2>
            <p class="mt-1 text-sm text-slate-500">Search by name or email, then filter by role or account status.</p>
        </div>
        <span id="user-result-count" class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">{{ $users->total() }} {{ \Illuminate\Support\Str::plural('user', $users->total()) }}</span>
    </div>

    <form id="user-filters-form" action="{{ route('users.index') }}" method="GET" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_minmax(12rem,0.45fr)_minmax(12rem,0.45fr)_auto] sm:items-end">
        <div>
            <label for="user-search" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Search</label>
            <input id="user-search" type="search" name="search" value="{{ $search }}" placeholder="Name or email address" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-100">
        </div>
        <div>
            <label for="user-role" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Role</label>
            <select id="user-role" name="role" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-700 shadow-sm outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-100">
                <option value="">All roles</option>
                <option value="admin" @selected($role === 'admin')>Admin</option>
                <option value="staff" @selected($role === 'staff')>Staff</option>
                <option value="viewer" @selected($role === 'viewer')>Viewer</option>
            </select>
        </div>
        <div>
            <label for="user-status" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Account status</label>
            <select id="user-status" name="status" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-700 shadow-sm outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-100">
                <option value="">All statuses</option>
                <option value="active" @selected($status === 'active')>Active</option>
                <option value="inactive" @selected($status === 'inactive')>Inactive</option>
            </select>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('users.index') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-400 focus-visible:ring-offset-2">Clear</a>
        </div>
    </form>
</section>

<div id="active-user-filters">
    @if (filled($search) || filled($role) || filled($status))
    <div class="mb-4 flex flex-wrap items-center gap-2" aria-label="Active filters">
        <span class="text-sm font-medium text-slate-500">Active filters:</span>
        @if (filled($search))
        <a href="{{ route('users.index', array_filter(['role' => $role, 'status' => $status])) }}" class="inline-flex items-center gap-2 rounded-full bg-sky-50 px-3 py-1.5 text-sm font-medium text-sky-800 ring-1 ring-inset ring-sky-200 hover:bg-sky-100">
            Search: {{ $search }} <span aria-hidden="true" class="text-sky-600">&times;</span>
        </a>
        @endif
        @if (filled($role))
        <a href="{{ route('users.index', array_filter(['search' => $search, 'status' => $status])) }}" class="inline-flex items-center gap-2 rounded-full bg-violet-50 px-3 py-1.5 text-sm font-medium capitalize text-violet-800 ring-1 ring-inset ring-violet-200 hover:bg-violet-100">
            Role: {{ $role }} <span aria-hidden="true" class="text-violet-600">&times;</span>
        </a>
        @endif
        @if (filled($status))
        <a href="{{ route('users.index', array_filter(['search' => $search, 'role' => $role])) }}" class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1.5 text-sm font-medium capitalize text-emerald-800 ring-1 ring-inset ring-emerald-200 hover:bg-emerald-100">
            Status: {{ $status }} <span aria-hidden="true" class="text-emerald-600">&times;</span>
        </a>
        @endif
        <a href="{{ route('users.index') }}" class="px-2 py-1.5 text-sm font-semibold text-slate-600 underline decoration-slate-300 underline-offset-4 hover:text-slate-900">Clear all</a>
    </div>
    @endif
</div>

<section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="users-list-heading">
    <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <div>
            <h2 id="users-list-heading" class="text-sm font-semibold text-slate-900">All users</h2>
            <p class="mt-0.5 text-xs text-slate-500">Review account details and assigned access level.</p>
        </div>
        <span id="users-total-count" class="w-fit rounded-full bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-600 ring-1 ring-inset ring-slate-200">{{ number_format($users->total()) }} total</span>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-[760px] w-full divide-y divide-slate-200 text-left text-sm">
            <thead class="bg-slate-50/80 text-[11px] uppercase tracking-[0.12em] text-slate-500">
                <tr>
                    <th scope="col" class="w-20 px-5 py-3.5 font-semibold sm:px-6">ID</th>
                    <th scope="col" class="px-5 py-3.5 font-semibold">User</th>
                    <th scope="col" class="px-5 py-3.5 font-semibold">Role</th>
                    <th scope="col" class="px-5 py-3.5 font-semibold">Status</th>
                    <th scope="col" class="px-5 py-3.5 font-semibold">Date created</th>
                    <th scope="col" class="w-24 px-5 py-3.5 text-right font-semibold sm:px-6">Actions</th>
                </tr>
            </thead>
            <tbody id="users-results-body" class="divide-y divide-slate-100">
                @forelse ($users as $user)
                <tr class="transition-colors hover:bg-sky-50/50">
                    <td class="whitespace-nowrap px-5 py-4 text-xs font-semibold text-slate-400 sm:px-6">#{{ $user->id }}</td>
                    <td class="px-5 py-4">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-sky-50 text-sm font-bold uppercase text-sky-700 ring-1 ring-inset ring-sky-100">{{ \Illuminate\Support\Str::substr($user->name, 0, 1) }}</span>
                            <span class="min-w-0">
                                <span class="block truncate font-semibold text-slate-900">{{ $user->name }}</span>
                                <span class="mt-0.5 block truncate text-xs text-slate-500">{{ $user->email }}</span>
                            </span>
                        </div>
                    </td>
                    <td class="whitespace-nowrap px-5 py-4">
                        <span @class([
                            'inline-flex rounded-full px-2.5 py-1 text-xs font-semibold capitalize ring-1 ring-inset',
                            'bg-violet-50 text-violet-700 ring-violet-200' => $user->role === 'admin',
                            'bg-sky-50 text-sky-700 ring-sky-200' => $user->role === 'staff',
                            'bg-slate-100 text-slate-600 ring-slate-200' => $user->role === 'viewer',
                        ])>{{ $user->role }}</span>
                    </td>
                    <td class="whitespace-nowrap px-5 py-4">
                        @if ($user->is_active)
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>Active</span>
                        @else
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600 ring-1 ring-inset ring-slate-200"><span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>Inactive</span>
                        @endif
                    </td>
                    <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600">{{ $user->created_at?->format('M d, Y') ?? '—' }}</td>
                    <td class="whitespace-nowrap px-5 py-4 text-right sm:px-6">
                        <button type="button" data-modal-open="editUserModal" data-form-action="{{ route('users.update', $user->id) }}" data-user-id="{{ $user->id }}" data-user-name="{{ $user->name }}" data-user-email="{{ $user->email }}" data-user-role="{{ $user->role }}" data-user-status="{{ $user->is_active ? '1' : '0' }}" aria-label="Edit {{ $user->name }}" title="Edit user" class="inline-flex h-9 w-9 items-center justify-center rounded-xl text-slate-500 transition hover:bg-slate-100 hover:text-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-400">
                            <svg aria-hidden="true" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m16.862 4.487 1.688-1.688a2.121 2.121 0 0 1 3 3l-9.193 9.193-4.125 1.125 1.125-4.125 7.505-7.505Z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19.5 7.5 16.5 4.5"/></svg>
                        </button>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-6 py-16 text-center">
                        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                            <svg aria-hidden="true" class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2m16 0v-2a4 4 0 0 0-3-3.87M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm8-1a4 4 0 0 0 0-8"/></svg>
                        </span>
                        <p class="mt-4 text-base font-semibold text-slate-900">No users found</p>
                        <p class="mt-1 text-sm text-slate-500">Try changing your search or filters.</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<div id="users-pagination" class="mt-6 {{ $users->hasPages() ? '' : 'hidden' }}">{{ $users->links() }}</div>

<div id="addUserModal" data-modal role="dialog" aria-modal="true" aria-labelledby="add-user-title" class="fixed inset-0 z-50 {{ $errors->any() && old('form_context') === 'add_user' ? 'flex' : 'hidden' }} items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm">
    <div class="w-full max-w-xl overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl shadow-slate-900/20">
        <div class="flex items-center justify-between border-b border-slate-200 px-6 py-5">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-sky-600">New account</p>
                <h2 id="add-user-title" class="mt-1 text-xl font-bold tracking-tight text-slate-950">Add user</h2>
            </div>
            <button type="button" data-modal-close aria-label="Close add user dialog" class="rounded-xl p-2 text-xl text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500">&times;</button>
        </div>
        <form id="add-user-form" action="{{ route('users.store') }}" method="POST" novalidate class="space-y-5 p-6">
            @csrf
            <input type="hidden" name="form_context" value="add_user">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="new-user-name" class="mb-1.5 block text-sm font-medium text-slate-700">Full name</label>
                    <input id="new-user-name" name="name" type="text" value="{{ old('name') }}" required maxlength="255" autocomplete="name" aria-describedby="new-user-name-error" placeholder="e.g. Timothy John Reyes" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-100">
                    <p id="new-user-name-error" data-user-error="name" role="alert" class="{{ $errors->has('name') ? 'mt-1.5 text-xs font-medium text-rose-600' : 'hidden' }}">{{ $errors->first('name') }}</p>
                </div>
                <div>
                    <label for="new-user-email" class="mb-1.5 block text-sm font-medium text-slate-700">Email address</label>
                    <input id="new-user-email" name="email" type="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email" aria-describedby="new-user-email-error" placeholder="name@example.com" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-100">
                    <p id="new-user-email-error" data-user-error="email" role="alert" class="{{ $errors->has('email') ? 'mt-1.5 text-xs font-medium text-rose-600' : 'hidden' }}">{{ $errors->first('email') }}</p>
                </div>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="new-user-password" class="mb-1.5 block text-sm font-medium text-slate-700">Password</label>
                    <div class="relative">
                        <input id="new-user-password" name="password" type="password" required minlength="8" autocomplete="new-password" aria-describedby="new-user-password-error password-requirements-title" placeholder="At least 8 characters" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 pr-12 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-100">
                        <button type="button" data-password-toggle data-password-target="new-user-password" aria-label="Show password" title="Show password" class="absolute inset-y-0 right-0 inline-flex w-11 items-center justify-center rounded-r-xl text-slate-400 transition hover:text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-sky-500">
                            <svg data-eye-show aria-hidden="true" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7Z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                            <svg data-eye-hide aria-hidden="true" class="hidden h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 3l18 18M10.584 10.587a2 2 0 0 0 2.829 2.829"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9.88 5.08A10.9 10.9 0 0 1 12 4.875c4.478 0 8.268 2.943 9.542 7a10.95 10.95 0 0 1-3.03 4.56M6.61 6.61A10.96 10.96 0 0 0 2.458 12c1.274 4.057 5.065 7 9.542 7 1.293 0 2.53-.25 3.66-.704"/></svg>
                        </button>
                    </div>
                    <p id="new-user-password-error" data-user-error="password" role="alert" class="{{ $errors->has('password') ? 'mt-1.5 text-xs font-medium text-rose-600' : 'hidden' }}">{{ $errors->first('password') }}</p>
                </div>
                <div>
                    <label for="new-user-password-confirmation" class="mb-1.5 block text-sm font-medium text-slate-700">Confirm password</label>
                    <div class="relative">
                        <input id="new-user-password-confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password" placeholder="Re-enter password" aria-describedby="new-user-confirmation-error" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 pr-12 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-100">
                        <button type="button" data-password-toggle data-password-target="new-user-password-confirmation" aria-label="Show confirmation password" title="Show password" class="absolute inset-y-0 right-0 inline-flex w-11 items-center justify-center rounded-r-xl text-slate-400 transition hover:text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-sky-500">
                            <svg data-eye-show aria-hidden="true" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7Z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                            <svg data-eye-hide aria-hidden="true" class="hidden h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 3l18 18M10.584 10.587a2 2 0 0 0 2.829 2.829"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9.88 5.08A10.9 10.9 0 0 1 12 4.875c4.478 0 8.268 2.943 9.542 7a10.95 10.95 0 0 1-3.03 4.56M6.61 6.61A10.96 10.96 0 0 0 2.458 12c1.274 4.057 5.065 7 9.542 7 1.293 0 2.53-.25 3.66-.704"/></svg>
                        </button>
                    </div>
                    <p id="new-user-confirmation-error" data-user-error="password_confirmation" role="alert" class="hidden mt-1.5 text-xs font-medium text-rose-600"></p>
                </div>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="new-user-role" class="mb-1.5 block text-sm font-medium text-slate-700">Role</label>
                    <select id="new-user-role" name="role" required aria-describedby="new-user-role-error" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-700 shadow-sm outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-100">
                        <option value="staff" @selected(old('role', 'staff') === 'staff')>Staff</option>
                        <option value="admin" @selected(old('role') === 'admin')>Admin</option>
                        <option value="viewer" @selected(old('role') === 'viewer')>Viewer</option>
                    </select>
                    <p id="new-user-role-error" data-user-error="role" role="alert" class="{{ $errors->has('role') ? 'mt-1.5 text-xs font-medium text-rose-600' : 'hidden' }}">{{ $errors->first('role') }}</p>
                </div>
                <div>
                    <label for="new-user-status" class="mb-1.5 block text-sm font-medium text-slate-700">Account status</label>
                    <select id="new-user-status" name="is_active" required aria-describedby="new-user-status-error" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-700 shadow-sm outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-100">
                        <option value="1" @selected(old('is_active', '1') === '1')>Active</option>
                        <option value="0" @selected(old('is_active') === '0')>Inactive</option>
                    </select>
                    <p id="new-user-status-error" data-user-error="is_active" role="alert" class="{{ $errors->has('is_active') ? 'mt-1.5 text-xs font-medium text-rose-600' : 'hidden' }}">{{ $errors->first('is_active') }}</p>
                </div>
            </div>
            <section class="rounded-2xl border border-slate-200 bg-slate-50 p-4" aria-labelledby="password-requirements-title">
                <div class="flex items-center justify-between gap-3">
                    <h3 id="password-requirements-title" class="text-xs font-bold uppercase tracking-wide text-slate-600">Password strength</h3>
                    <span id="password-strength-label" class="text-xs font-semibold text-slate-500" aria-live="polite">Enter a password</span>
                </div>
                <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-200" role="meter" aria-label="Password strength" aria-valuemin="0" aria-valuemax="5" aria-valuenow="0">
                    <div id="password-strength-meter" class="h-full w-0 rounded-full bg-slate-400 transition-all duration-300"></div>
                </div>
                <ul class="mt-3 grid gap-2 text-xs sm:grid-cols-2" aria-label="Password requirements">
                    <li data-password-rule="length" class="flex items-center gap-2 text-slate-500"><span data-rule-icon class="flex h-4 w-4 items-center justify-center rounded-full bg-slate-200 text-[10px] font-bold text-slate-500">•</span>At least 8 characters</li>
                    <li data-password-rule="lowercase" class="flex items-center gap-2 text-slate-500"><span data-rule-icon class="flex h-4 w-4 items-center justify-center rounded-full bg-slate-200 text-[10px] font-bold text-slate-500">•</span>One lowercase letter</li>
                    <li data-password-rule="uppercase" class="flex items-center gap-2 text-slate-500"><span data-rule-icon class="flex h-4 w-4 items-center justify-center rounded-full bg-slate-200 text-[10px] font-bold text-slate-500">•</span>One uppercase letter</li>
                    <li data-password-rule="number" class="flex items-center gap-2 text-slate-500"><span data-rule-icon class="flex h-4 w-4 items-center justify-center rounded-full bg-slate-200 text-[10px] font-bold text-slate-500">•</span>One number</li>
                    <li data-password-rule="symbol" class="flex items-center gap-2 text-slate-500"><span data-rule-icon class="flex h-4 w-4 items-center justify-center rounded-full bg-slate-200 text-[10px] font-bold text-slate-500">•</span>One symbol</li>
                </ul>
            </section>
            <div class="flex flex-col-reverse gap-2 border-t border-slate-200 pt-4 sm:flex-row sm:justify-end">
                <button type="button" data-modal-close class="rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Cancel</button>
                <button type="submit" class="rounded-xl bg-sky-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-sky-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 focus-visible:ring-offset-2">Create user</button>
            </div>
        </form>
    </div>
</div>

<div id="editUserModal" data-modal role="dialog" aria-modal="true" aria-labelledby="edit-user-title" class="fixed inset-0 z-50 {{ $errors->any() && old('form_context') === 'edit_user' ? 'flex' : 'hidden' }} items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm">
    <div class="w-full max-w-xl overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl shadow-slate-900/20">
        <div class="flex items-center justify-between border-b border-slate-200 px-6 py-5">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-sky-600">Account details</p>
                <h2 id="edit-user-title" class="mt-1 text-xl font-bold tracking-tight text-slate-950">Edit user</h2>
            </div>
            <button type="button" data-modal-close aria-label="Close edit user dialog" class="rounded-xl p-2 text-xl text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500">&times;</button>
        </div>
        <form id="edit-user-form" action="{{ route('users.update', old('edit_user_id', 0)) }}" method="POST" novalidate class="space-y-5 p-6">
            @csrf
            @method('PUT')
            <input type="hidden" name="form_context" value="edit_user">
            <input type="hidden" name="edit_user_id" value="{{ old('edit_user_id') }}" data-modal-field="userId">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="edit-user-name" class="mb-1.5 block text-sm font-medium text-slate-700">Full name</label>
                    <input id="edit-user-name" name="name" type="text" value="{{ old('name') }}" data-modal-field="userName" required maxlength="255" autocomplete="name" aria-describedby="edit-user-name-error" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-100">
                    <p id="edit-user-name-error" data-edit-user-error="name" role="alert" class="{{ $errors->has('name') ? 'mt-1.5 text-xs font-medium text-rose-600' : 'hidden' }}">{{ $errors->first('name') }}</p>
                </div>
                <div>
                    <label for="edit-user-email" class="mb-1.5 block text-sm font-medium text-slate-700">Email address</label>
                    <input id="edit-user-email" name="email" type="email" value="{{ old('email') }}" data-modal-field="userEmail" required maxlength="255" autocomplete="email" aria-describedby="edit-user-email-error" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-100">
                    <p id="edit-user-email-error" data-edit-user-error="email" role="alert" class="{{ $errors->has('email') ? 'mt-1.5 text-xs font-medium text-rose-600' : 'hidden' }}">{{ $errors->first('email') }}</p>
                </div>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="edit-user-role" class="mb-1.5 block text-sm font-medium text-slate-700">Role</label>
                    <select id="edit-user-role" name="role" data-modal-field="userRole" required aria-describedby="edit-user-role-error" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-700 shadow-sm outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-100">
                        <option value="admin" @selected(old('role') === 'admin')>Admin</option>
                        <option value="staff" @selected(old('role') === 'staff')>Staff</option>
                        <option value="viewer" @selected(old('role') === 'viewer')>Viewer</option>
                    </select>
                    <p id="edit-user-role-error" data-edit-user-error="role" role="alert" class="{{ $errors->has('role') ? 'mt-1.5 text-xs font-medium text-rose-600' : 'hidden' }}">{{ $errors->first('role') }}</p>
                </div>
                <div>
                    <label for="edit-user-status" class="mb-1.5 block text-sm font-medium text-slate-700">Account status</label>
                    <select id="edit-user-status" name="is_active" data-modal-field="userStatus" required aria-describedby="edit-user-status-error" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-700 shadow-sm outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-100">
                        <option value="1" @selected(old('is_active', '1') === '1')>Active</option>
                        <option value="0" @selected(old('is_active') === '0')>Inactive</option>
                    </select>
                    <p id="edit-user-status-error" data-edit-user-error="is_active" role="alert" class="{{ $errors->has('is_active') ? 'mt-1.5 text-xs font-medium text-rose-600' : 'hidden' }}">{{ $errors->first('is_active') }}</p>
                </div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                <label for="edit-user-password" class="mb-1.5 block text-sm font-medium text-slate-700">New password <span class="font-normal text-slate-400">(optional)</span></label>
                <div class="relative">
                    <input id="edit-user-password" name="password" type="password" autocomplete="new-password" aria-describedby="edit-user-password-help edit-user-password-error" placeholder="Leave blank to keep current password" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 pr-12 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-100">
                    <button type="button" data-password-toggle data-password-target="edit-user-password" aria-label="Show password" title="Show password" class="absolute inset-y-0 right-0 inline-flex w-11 items-center justify-center rounded-r-xl text-slate-400 transition hover:text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-sky-500">
                        <svg data-eye-show aria-hidden="true" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7Z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                        <svg data-eye-hide aria-hidden="true" class="hidden h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 3l18 18M10.584 10.587a2 2 0 0 0 2.829 2.829"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9.88 5.08A10.9 10.9 0 0 1 12 4.875c4.478 0 8.268 2.943 9.542 7a10.95 10.95 0 0 1-3.03 4.56M6.61 6.61A10.96 10.96 0 0 0 2.458 12c1.274 4.057 5.065 7 9.542 7 1.293 0 2.53-.25 3.66-.704"/></svg>
                    </button>
                </div>
                <p id="edit-user-password-help" class="mt-1.5 text-xs text-slate-500">If provided, use 8+ characters with uppercase, lowercase, a number, and a symbol.</p>
                <p id="edit-user-password-error" data-edit-user-error="password" role="alert" class="{{ $errors->has('password') ? 'mt-1.5 text-xs font-medium text-rose-600' : 'hidden' }}">{{ $errors->first('password') }}</p>
                <label for="edit-user-password-confirmation" class="mb-1.5 mt-4 block text-sm font-medium text-slate-700">Confirm new password</label>
                <div class="relative">
                    <input id="edit-user-password-confirmation" name="password_confirmation" type="password" autocomplete="new-password" aria-describedby="edit-user-confirmation-error" placeholder="Repeat the new password" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 pr-12 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-100">
                    <button type="button" data-password-toggle data-password-target="edit-user-password-confirmation" aria-label="Show confirmation password" title="Show password" class="absolute inset-y-0 right-0 inline-flex w-11 items-center justify-center rounded-r-xl text-slate-400 transition hover:text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-sky-500">
                        <svg data-eye-show aria-hidden="true" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7Z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                        <svg data-eye-hide aria-hidden="true" class="hidden h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 3l18 18M10.584 10.587a2 2 0 0 0 2.829 2.829"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9.88 5.08A10.9 10.9 0 0 1 12 4.875c4.478 0 8.268 2.943 9.542 7a10.95 10.95 0 0 1-3.03 4.56M6.61 6.61A10.96 10.96 0 0 0 2.458 12c1.274 4.057 5.065 7 9.542 7 1.293 0 2.53-.25 3.66-.704"/></svg>
                    </button>
                </div>
                <p id="edit-user-confirmation-error" data-edit-user-error="password_confirmation" role="alert" class="hidden mt-1.5 text-xs font-medium text-rose-600"></p>
            </div>
            <div class="flex flex-col-reverse gap-2 border-t border-slate-200 pt-4 sm:flex-row sm:justify-end">
                <button type="button" data-modal-close class="rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Cancel</button>
                <button type="submit" class="rounded-xl bg-sky-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-sky-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 focus-visible:ring-offset-2">Save changes</button>
            </div>
        </form>
    </div>
</div>
@endsection
