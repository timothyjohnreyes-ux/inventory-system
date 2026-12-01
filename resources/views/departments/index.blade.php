
@extends('layouts.app')

@php($status = $status ?? null)

@section('content')
<div class="mb-7 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <p class="mb-2 text-xs font-bold uppercase tracking-[0.18em] text-sky-600">Administration</p>
        <h1 class="text-3xl font-bold tracking-tight text-slate-950">Department Management</h1>
        <p class="mt-2 text-sm text-slate-500">Manage the departments that receive company supplies.</p>
    </div>
    @if (auth()->user()->isAdmin())
        <button type="button" data-modal-open="addDepartmentModal" class="inline-flex w-fit items-center gap-2 rounded-xl bg-sky-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-sky-600/20 transition hover:bg-sky-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 focus-visible:ring-offset-2">
            <svg aria-hidden="true" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14m-7-7h14" /></svg>
            Add department
        </button>
    @endif
</div>

<section class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="department-filters-heading">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 id="department-filters-heading" class="text-base font-semibold text-slate-900">Find departments</h2>
            <p class="mt-1 text-sm text-slate-500">Search by department name, code, or description.</p>
        </div>
        <span id="department-result-count" class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">{{ number_format($departments->total()) }} {{ \Illuminate\Support\Str::plural('department', $departments->total()) }}</span>
    </div>
    <form id="department-filters-form" action="{{ route('departments.index') }}" method="GET" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_minmax(12rem,0.4fr)_minmax(12rem,0.4fr)] sm:items-end">
        <div>
            <label for="department-search" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Search</label>
            <input id="department-search" type="search" name="search" value="{{ $search }}" placeholder="Name, code, or description" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-100">
        </div>
        <div>
            <label for="department-sort" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Sort by</label>
            <select id="department-sort" name="sort" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-700 shadow-sm outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-100">
                <option value="newest" @selected($sort === 'newest')>Newest first</option>
                <option value="oldest" @selected($sort === 'oldest')>Oldest first</option>
                <option value="name_asc" @selected($sort === 'name_asc')>Name: A-Z</option>
                <option value="name_desc" @selected($sort === 'name_desc')>Name: Z-A</option>
            </select>
        </div>
        <div>
            <label for="department-status" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Status</label>
            <select id="department-status" name="status" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-700 shadow-sm outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-100">
                <option value="" @selected($status === null)>All statuses</option>
                <option value="active" @selected($status === 'active')>Active</option>
                <option value="inactive" @selected($status === 'inactive')>Inactive</option>
            </select>
        </div>
    </form>
</section>

<div id="active-department-filters">
@if (filled($search) || $sort !== 'newest' || filled($status))
<div class="mb-4 flex flex-wrap items-center gap-2" aria-label="Active filters">
    <span class="text-sm font-medium text-slate-500">Active filters:</span>
    @if (filled($search))
    <a href="{{ route('departments.index', array_filter(['sort' => $sort !== 'newest' ? $sort : null, 'status' => $status])) }}" class="inline-flex items-center gap-2 rounded-full bg-sky-50 px-3 py-1.5 text-sm font-medium text-sky-800 ring-1 ring-inset ring-sky-200 hover:bg-sky-100">
        Search: {{ $search }} <span aria-hidden="true" class="text-sky-600">&times;</span>
    </a>
    @endif
    @if ($sort !== 'newest')
    @php($sortLabels = ['oldest' => 'Oldest first', 'name_asc' => 'Name: A-Z', 'name_desc' => 'Name: Z-A'])
    <a href="{{ route('departments.index', array_filter(['search' => $search, 'status' => $status], fn ($value) => filled($value))) }}" class="inline-flex items-center gap-2 rounded-full bg-violet-50 px-3 py-1.5 text-sm font-medium text-violet-800 ring-1 ring-inset ring-violet-200 hover:bg-violet-100">
        Sort: {{ $sortLabels[$sort] ?? $sort }} <span aria-hidden="true" class="text-violet-600">&times;</span>
    </a>
    @endif
    @if (filled($status))
    <a href="{{ route('departments.index', array_filter(['search' => $search, 'sort' => $sort !== 'newest' ? $sort : null], fn ($value) => filled($value))) }}" class="inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-sm font-medium ring-1 ring-inset {{ $status === 'active' ? 'bg-emerald-50 text-emerald-800 ring-emerald-200 hover:bg-emerald-100' : 'bg-slate-100 text-slate-700 ring-slate-200 hover:bg-slate-200' }}">
        Status: {{ ucfirst($status) }} <span aria-hidden="true" class="{{ $status === 'active' ? 'text-emerald-600' : 'text-slate-500' }}">&times;</span>
    </a>
    @endif
    <a href="{{ route('departments.index') }}" class="px-2 py-1.5 text-sm font-semibold text-slate-600 underline decoration-slate-300 underline-offset-4 hover:text-slate-900">Clear all</a>
</div>
@endif
</div>

<section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="departments-list-heading">
    <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <div>
            <h2 id="departments-list-heading" class="text-sm font-semibold text-slate-900">All departments</h2>
            <p class="mt-0.5 text-xs text-slate-500">Browse and manage company departments.</p>
        </div>
        <span id="departments-total-count" class="w-fit rounded-full bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-600 ring-1 ring-inset ring-slate-200">{{ number_format($departments->total()) }} total</span>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-[760px] w-full divide-y divide-slate-200 text-left text-sm">
            <thead class="bg-slate-50/80 text-[11px] uppercase tracking-[0.12em] text-slate-500">
                <tr>
                    <th scope="col" class="w-20 px-5 py-3.5 font-semibold sm:px-6">ID</th>
                    <th scope="col" class="px-5 py-3.5 font-semibold">Department</th>
                    <th scope="col" class="px-5 py-3.5 font-semibold">Code</th>
                    <th scope="col" class="px-5 py-3.5 font-semibold">Description</th>
                    <th scope="col" class="px-5 py-3.5 font-semibold">Status</th>
                    <th scope="col" class="w-32 px-5 py-3.5 text-right font-semibold sm:px-6">Actions</th>
                </tr>
            </thead>
            <tbody id="department-results-body" class="divide-y divide-slate-100">
                @forelse ($departments as $department)
                    <tr class="transition-colors hover:bg-sky-50/50">
                        <td class="whitespace-nowrap px-5 py-4 text-xs font-semibold text-slate-400 sm:px-6">#{{ $department->id }}</td>
                        <td class="max-w-56 truncate px-5 py-4 font-semibold text-slate-900" title="{{ $department->name }}">{{ $department->name }}</td>
                        <td class="whitespace-nowrap px-5 py-4">
                            <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600 ring-1 ring-inset ring-slate-200">{{ $department->code }}</span>
                        </td>
                        <td class="max-w-lg truncate px-5 py-4 text-slate-600" title="{{ $department->description }}">{{ filled($department->description) ? $department->description : '—' }}</td>
                        <td class="whitespace-nowrap px-5 py-4">
                            @if ($department->is_active)
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>Active</span>
                            @else
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600 ring-1 ring-inset ring-slate-200"><span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>Inactive</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-5 py-4 text-right sm:px-6">
                            @if (auth()->user()->isAdmin())
                            <div class="flex items-center justify-end gap-1">
                                <button type="button" data-modal-open="editDepartmentModal" data-form-action="{{ route('departments.update', $department->id) }}" data-edit-department-id="{{ $department->id }}" data-name="{{ $department->name }}" data-code="{{ $department->code }}" data-description="{{ $department->description }}" aria-label="Edit {{ $department->name }}" title="Edit department" class="inline-flex h-9 w-9 items-center justify-center rounded-xl text-slate-500 transition hover:bg-slate-100 hover:text-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-400">
                                    <svg aria-hidden="true" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m16.862 4.487 1.688-1.688a2.121 2.121 0 0 1 3 3l-9.193 9.193-4.125 1.125 1.125-4.125 7.505-7.505Z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19.5 7.5 16.5 4.5"/></svg>
                                </button>
                                <form action="{{ route('departments.toggle-status', $department) }}" method="POST" onsubmit="return confirm('Are you sure you want to change this department status?');">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" aria-label="{{ $department->is_active ? 'Deactivate' : 'Activate' }} {{ $department->name }}" title="{{ $department->is_active ? 'Deactivate department' : 'Activate department' }}" class="inline-flex h-9 w-9 items-center justify-center rounded-xl transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 {{ $department->is_active ? 'text-rose-600 hover:bg-rose-50 focus-visible:ring-rose-400' : 'text-emerald-700 hover:bg-emerald-50 focus-visible:ring-emerald-400' }}">
                                        <svg aria-hidden="true" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 3v9m6.36-6.36a9 9 0 1 1-12.72 0"/></svg>
                                    </button>
                                </form>
                            </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-16 text-center">
                            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                <svg aria-hidden="true" class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 21h18M5 21V7l8-4v18m0-12h6v12"/></svg>
                            </span>
                            <p class="mt-4 text-base font-semibold text-slate-900">No departments found</p>
                            <p class="mt-1 text-sm text-slate-500">Add your first department to start organizing supplies.</p>
                            @if (auth()->user()->isAdmin())
                            <button type="button" data-modal-open="addDepartmentModal" class="mt-4 inline-flex items-center rounded-xl bg-sky-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-sky-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 focus-visible:ring-offset-2">Add department</button>
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<div id="department-pagination" class="mt-6 {{ $departments->hasPages() ? '' : 'hidden' }}">{{ $departments->links() }}</div>

@if (auth()->user()->isAdmin())
<div
    id="addDepartmentModal"
    data-modal
    role="dialog"
    aria-modal="true"
    aria-labelledby="add-department-title"
    class="fixed inset-0 z-50 {{ $errors->any() && old('form_type') === 'add_department' ? 'flex' : 'hidden' }} items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm"
>
    <div class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl shadow-slate-900/20">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
            <h2 id="add-department-title" class="text-lg font-semibold text-slate-900">Add department</h2>
            <button type="button" data-modal-close aria-label="Close add department dialog" class="rounded-xl p-2 text-xl text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500">&times;</button>
        </div>
        <form action="{{ route('departments.store') }}" method="POST" class="space-y-4 p-5">
            @csrf
            <input type="hidden" name="form_type" value="add_department">
            <div>
                <label for="add_department_name" class="mb-1 block text-sm font-medium text-slate-700">Department name</label>
                <input id="add_department_name" type="text" name="name" value="{{ old('form_type') === 'add_department' ? old('name') : '' }}" required maxlength="255" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-100">
                @if (old('form_type') === 'add_department')
                    @error('name') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                @endif
            </div>
            <div>
                <label for="add_department_code" class="mb-1 block text-sm font-medium text-slate-700">Department code</label>
                <input id="add_department_code" type="text" name="code" value="{{ old('form_type') === 'add_department' ? old('code') : '' }}" required maxlength="50" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-100">
                @if (old('form_type') === 'add_department')
                    @error('code') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                @endif
            </div>
            <div>
                <label for="add_department_description" class="mb-1 block text-sm font-medium text-slate-700">Description</label>
                <textarea id="add_department_description" name="description" rows="3" class="min-h-24 w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-100">{{ old('form_type') === 'add_department' ? old('description') : '' }}</textarea>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-200 pt-4">
                <button type="button" data-modal-close class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Cancel</button>
                <button type="submit" class="rounded-xl bg-sky-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-sky-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 focus-visible:ring-offset-2">Add department</button>
            </div>
        </form>
    </div>
</div>
<div
    id="editDepartmentModal"
    data-modal
    role="dialog"
    aria-modal="true"
    aria-labelledby="edit-department-title"
    class="fixed inset-0 z-50 {{ $errors->any() && old('form_type') === 'edit_department' ? 'flex' : 'hidden' }} items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm"
>
    <div class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl shadow-slate-900/20">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
            <h2 id="edit-department-title" class="text-lg font-semibold text-slate-900">Edit department</h2>
            <button type="button" data-modal-close aria-label="Close edit department dialog" class="rounded-xl p-2 text-xl text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500">&times;</button>
        </div>
        <form action="{{ route('departments.update', old('edit_department_id', 0)) }}" method="POST" class="space-y-4 p-5">
            @csrf
            @method('PUT')
            <input type="hidden" name="form_type" value="edit_department">
            <input type="hidden" name="edit_department_id" value="{{ old('edit_department_id') }}" data-modal-field="editDepartmentId">
            <div>
                <label for="edit_department_name" class="mb-1 block text-sm font-medium text-slate-700">Department name</label>
                <input id="edit_department_name" name="name" value="{{ old('form_type') === 'edit_department' ? old('name') : '' }}" data-modal-field="name" required maxlength="255" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-100">
                @if (old('form_type') === 'edit_department')
                    @error('name') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                @endif
            </div>
            <div>
                <label for="edit_department_code" class="mb-1 block text-sm font-medium text-slate-700">Department code</label>
                <input id="edit_department_code" name="code" value="{{ old('form_type') === 'edit_department' ? old('code') : '' }}" data-modal-field="code" required maxlength="50" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-100">
                @if (old('form_type') === 'edit_department')
                    @error('code') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                @endif
            </div>
            <div>
                <label for="edit_department_description" class="mb-1 block text-sm font-medium text-slate-700">Description</label>
                <textarea id="edit_department_description" name="description" rows="3" data-modal-field="description" class="min-h-24 w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-100">{{ old('form_type') === 'edit_department' ? old('description') : '' }}</textarea>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-200 pt-4">
                <button type="button" data-modal-close class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Cancel</button>
                <button type="submit" class="rounded-xl bg-sky-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-sky-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 focus-visible:ring-offset-2">Save changes</button>
            </div>
        </form>
    </div>
</div>
@endif

@endsection
