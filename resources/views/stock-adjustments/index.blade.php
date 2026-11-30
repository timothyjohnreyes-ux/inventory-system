@extends('layouts.app')

@section('content')
<div class="mb-7 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <p class="mb-2 text-xs font-bold uppercase tracking-[0.18em] text-sky-600">Inventory activity</p>
        <h1 class="text-3xl font-bold tracking-tight text-slate-950">Inventory Adjustments</h1>
        <p class="mt-2 text-sm text-slate-500">Review requested changes to remaining inventory quantities.</p>
    </div>
    <div class="inline-flex items-center gap-2 self-start rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm sm:self-auto">
        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-sky-50 text-sky-700">
            <svg aria-hidden="true" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 5v14m-7-7h14" />
            </svg>
        </span>
        {{ number_format($adjustments->total()) }} {{ \Illuminate\Support\Str::plural('adjustment', $adjustments->total()) }}
    </div>
</div>

<section class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="stock-adjustment-filters-heading">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 id="stock-adjustment-filters-heading" class="text-base font-semibold text-slate-900">Find adjustments</h2>
            <p class="mt-1 text-sm text-slate-500">Search by supply, SKU, or remarks, then filter by reason and date range.</p>
        </div>
        <span id="stock-adjustment-result-count" class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">{{ $adjustments->total() }} {{ \Illuminate\Support\Str::plural('result', $adjustments->total()) }}</span>
    </div>

    <form id="stock-adjustment-filters-form" action="{{ route('stock-adjustments.index') }}" method="GET" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_minmax(12rem,0.4fr)_minmax(10rem,0.35fr)_minmax(10rem,0.35fr)_auto] sm:items-end">
        <div>
            <label for="stock-adjustment-search" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Search</label>
            <input id="stock-adjustment-search" type="search" name="search" value="{{ $search }}" placeholder="Supply, SKU, or remarks" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-100">
        </div>
        <div>
            <label for="stock-adjustment-reason" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Reason</label>
            <select name="reason" id="stock-adjustment-reason" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-700 shadow-sm outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-100">
                <option value="">All reasons</option>
                @foreach ($reasons as $adjustmentReason)
                <option value="{{ $adjustmentReason }}" @selected($reason===$adjustmentReason)>{{ $adjustmentReason }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="stock-adjustment-start-date" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Start date</label>
            <input id="stock-adjustment-start-date" type="date" name="start_date" value="{{ $startDate }}" max="{{ now()->toDateString() }}" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-700 shadow-sm outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-100">
        </div>
        <div>
            <label for="stock-adjustment-end-date" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">End date</label>
            <input id="stock-adjustment-end-date" type="date" name="end_date" value="{{ $endDate }}" max="{{ now()->toDateString() }}" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-700 shadow-sm outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-100">
        </div>
        <div class="flex gap-2">
            <a href="{{ route('stock-adjustments.index') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-400 focus-visible:ring-offset-2">Clear</a>
        </div>
    </form>
</section>

<div id="active-stock-adjustment-filters">
    @if (filled($search) || filled($reason) || filled($startDate) || filled($endDate))
    <div class="mb-4 flex flex-wrap items-center gap-2" aria-label="Active filters">
        <span class="text-sm font-medium text-slate-500">Active filters:</span>
        @if (filled($search))
        <a href="{{ route('stock-adjustments.index', array_filter(['reason' => $reason, 'start_date' => $startDate, 'end_date' => $endDate])) }}" class="inline-flex items-center gap-2 rounded-full bg-sky-50 px-3 py-1.5 text-sm font-medium text-sky-800 ring-1 ring-inset ring-sky-200 hover:bg-sky-100">
            Search: {{ $search }} <span aria-hidden="true" class="text-sky-600">&times;</span>
        </a>
        @endif
        @if (filled($reason))
        <a href="{{ route('stock-adjustments.index', array_filter(['search' => $search, 'start_date' => $startDate, 'end_date' => $endDate])) }}" class="inline-flex items-center gap-2 rounded-full bg-violet-50 px-3 py-1.5 text-sm font-medium text-violet-800 ring-1 ring-inset ring-violet-200 hover:bg-violet-100">
            Reason: {{ $reason }} <span aria-hidden="true" class="text-violet-600">&times;</span>
        </a>
        @endif
        @if (filled($startDate))
        <a href="{{ route('stock-adjustments.index', array_filter(['search' => $search, 'reason' => $reason, 'end_date' => $endDate])) }}" class="inline-flex items-center gap-2 rounded-full bg-amber-50 px-3 py-1.5 text-sm font-medium text-amber-800 ring-1 ring-inset ring-amber-200 hover:bg-amber-100">
            From: {{ $startDate }} <span aria-hidden="true" class="text-amber-600">&times;</span>
        </a>
        @endif
        @if (filled($endDate))
        <a href="{{ route('stock-adjustments.index', array_filter(['search' => $search, 'reason' => $reason, 'start_date' => $startDate])) }}" class="inline-flex items-center gap-2 rounded-full bg-amber-50 px-3 py-1.5 text-sm font-medium text-amber-800 ring-1 ring-inset ring-amber-200 hover:bg-amber-100">
            To: {{ $endDate }} <span aria-hidden="true" class="text-amber-600">&times;</span>
        </a>
        @endif
        <a href="{{ route('stock-adjustments.index') }}" class="px-2 py-1.5 text-sm font-semibold text-slate-600 underline decoration-slate-300 underline-offset-4 hover:text-slate-900">Clear all</a>
    </div>
    @endif
</div>

<section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <div>
            <h2 class="text-base font-semibold text-slate-950">Adjustment history</h2>
            <p class="mt-1 text-sm text-slate-500">Newest adjustments are listed first.</p>
        </div>
        <span class="inline-flex w-fit items-center gap-2 rounded-full bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-600 ring-1 ring-inset ring-slate-200">Page {{ $adjustments->currentPage() }} of {{ max($adjustments->lastPage(), 1) }}</span>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-[900px] w-full divide-y divide-slate-200 text-left text-sm">
            <thead class="bg-slate-50/80 text-[11px] uppercase tracking-[0.12em] text-slate-500">
                <tr>
                    <th scope="col" class="px-4 py-3.5 font-semibold">Supply</th>
                    <th scope="col" class="px-4 py-3.5 font-semibold">SKU</th>
                    <th scope="col" class="px-4 py-3.5 text-right font-semibold">Previous</th>
                    <th scope="col" class="px-4 py-3.5 text-right font-semibold">New</th>
                    <th scope="col" class="px-4 py-3.5 text-right font-semibold">Change</th>
                    <th scope="col" class="px-4 py-3.5 text-right font-semibold">Held</th>
                    <th scope="col" class="px-4 py-3.5 font-semibold">Reason</th>
                    <th scope="col" class="px-4 py-3.5 font-semibold">Remarks</th>
                    <th scope="col" class="px-4 py-3.5 font-semibold">Created at</th>
                    <th scope="col" class="px-4 py-3.5 font-semibold">Status</th>
                    @if (auth()->user()->isAdmin())
                    <th scope="col" class="px-4 py-3.5 font-semibold">Actions</th>
                    @endif
                </tr>
            </thead>
            <tbody id="stock-adjustment-results-body" class="divide-y divide-slate-100 bg-white">
                @forelse ($adjustments as $adjustment)
                @php($difference = $adjustment->new_quantity - $adjustment->old_quantity)
                <tr class="transition-colors hover:bg-sky-50/50">
                    <td class="max-w-56 truncate px-4 py-3.5 font-semibold text-slate-900" title="{{ $adjustment->product?->name ?? 'Supply unavailable' }}">{{ $adjustment->product?->name ?? 'Supply unavailable' }}</td>
                    <td class="max-w-36 truncate px-4 py-3.5 font-mono text-xs text-slate-500">{{ $adjustment->product?->sku ?? 'N/A' }}</td>
                    <td class="px-4 py-3.5 text-right font-semibold text-slate-700">{{ number_format($adjustment->old_quantity) }}</td>
                    <td class="px-4 py-3.5 text-right font-semibold text-slate-900">{{ number_format($adjustment->new_quantity) }}</td>
                    <td class="px-4 py-3.5 text-right font-semibold {{ $difference >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">{{ $difference > 0 ? '+' : '' }}{{ number_format($difference) }}</td>
                    <td class="px-4 py-3.5 text-right">
                        @if ($adjustment->held_quantity > 0)
                        <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700 ring-1 ring-inset ring-amber-200">{{ number_format($adjustment->held_quantity) }}</span>
                        @else
                        <span class="text-slate-400">—</span>
                        @endif
                    </td>
                    <td class="px-4 py-3.5"><span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">{{ $adjustment->reason }}</span></td>
                    <td class="px-4 py-3.5">
                        <span>{{ $adjustment->remarks ?? 'N/A' }}</span>
                        @if ($adjustment->review_notes)
                        <span class="mt-1 block text-xs text-slate-500">Review: {{ $adjustment->review_notes }}</span>
                        @endif
                    </td>
                    <td class="px-4 py-3.5 text-xs">
                        <span class="block font-medium text-slate-700">{{ ($adjustment->submitted_at ?? $adjustment->created_at)?->format('M d, Y') }}</span>
                        <span class="mt-0.5 block text-slate-400">{{ ($adjustment->submitted_at ?? $adjustment->created_at)?->format('h:i A') }}</span>
                        <span class="mt-1 block text-slate-500">By {{ $adjustment->creator?->name ?? 'Unknown' }}</span>
                        @if ($adjustment->reviewer)
                        <span class="mt-1 block text-slate-500">Reviewed by {{ $adjustment->reviewer->name }}</span>
                        @endif
                    </td>

                    <td class="px-4 py-3.5">
                        @if ($adjustment->status === 'pending')
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700 ring-1 ring-inset ring-amber-200">
                            <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                            Pending
                        </span>
                        @elseif ($adjustment->status === 'approved')
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                            Approved
                        </span>
                        @else
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700 ring-1 ring-inset ring-rose-200">
                            <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>
                            Rejected
                        </span>
                        @endif
                    </td>

                    @if (auth()->user()->isAdmin())
                    <td class="min-w-48 px-4 py-3.5">
                        @if ($adjustment->status === 'pending')
                        <div class="flex min-w-36 flex-col gap-2">
                            <button type="button" data-modal-open="approve-adjustment-modal" data-form-action="{{ route('stock-adjustments.approve', $adjustment) }}" data-product-name="{{ $adjustment->product?->name ?? 'this supply' }}" data-old-quantity="{{ number_format($adjustment->old_quantity) }}" data-new-quantity="{{ number_format($adjustment->new_quantity) }}" data-adjustment-change="{{ $difference > 0 ? '+' : '' }}{{ number_format($difference) }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-3 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2">
                                <svg aria-hidden="true" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m5 12 4 4L19 6" /></svg>
                                Approve
                            </button>
                            <button type="button" data-modal-open="reject-adjustment-modal" data-form-action="{{ route('stock-adjustments.reject', $adjustment) }}" data-product-name="{{ $adjustment->product?->name ?? 'this supply' }}" data-old-quantity="{{ number_format($adjustment->old_quantity) }}" data-new-quantity="{{ number_format($adjustment->new_quantity) }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-rose-600 bg-rose-600 px-3 py-2.5 text-xs font-semibold text-white shadow-sm shadow-rose-600/20 transition hover:border-rose-700 hover:bg-rose-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 focus-visible:ring-offset-2">
                                <svg aria-hidden="true" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18 18 6M6 6l12 12" /></svg>
                                Reject
                            </button>
                        </div>
                        @else
                        <span class="text-xs text-slate-400">No actions available</span>
                        @endif
                    </td>
                    @endif
                </tr>
                @empty
                <tr>
                    <td colspan="{{ auth()->user()->isAdmin() ? 11 : 10 }}" class="px-6 py-16 text-center">
                        <p class="text-base font-semibold text-slate-900">No inventory adjustments found</p>
                        <p class="mt-1 text-sm text-slate-500">Try a different search or reason.</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<div id="stock-adjustment-pagination" class="mt-6">{{ $adjustments->links() }}</div>

@if (auth()->user()->isAdmin())
<div id="approve-adjustment-modal" data-modal class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 p-4" role="dialog" aria-modal="true" aria-labelledby="approve-adjustment-title">
    <div class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-slate-900/10">
        <div class="flex items-start gap-4 border-b border-slate-100 px-6 py-5">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-700">
                <svg aria-hidden="true" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m5 12 4 4L19 6" /></svg>
            </span>
            <div class="min-w-0 flex-1">
                <h2 id="approve-adjustment-title" class="text-lg font-bold text-slate-950">Approve inventory adjustment?</h2>
                <p class="mt-1 text-sm text-slate-500">This will update the remaining quantity and create a supply movement history entry.</p>
            </div>
            <button type="button" data-modal-close aria-label="Close approval dialog" class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">&times;</button>
        </div>
        <div class="space-y-4 px-6 py-5">
            <p class="font-semibold text-slate-900" data-modal-field="productName"></p>
            <div class="grid grid-cols-3 items-center rounded-xl bg-slate-50 px-4 py-3 text-center">
                <div><span class="block text-[11px] font-semibold uppercase tracking-wide text-slate-400">Current</span><span class="mt-1 block font-semibold text-slate-700" data-modal-field="oldQuantity"></span></div>
                <span class="text-slate-300" aria-hidden="true">→</span>
                <div><span class="block text-[11px] font-semibold uppercase tracking-wide text-slate-400">New quantity</span><span class="mt-1 block font-semibold text-slate-900" data-modal-field="newQuantity"></span></div>
            </div>
            <p class="text-sm text-slate-600">Change: <span class="font-bold text-emerald-700" data-modal-field="adjustmentChange"></span> units</p>
        </div>
        <form method="POST" class="flex justify-end gap-3 border-t border-slate-100 bg-slate-50/70 px-6 py-4">
            @csrf
            @method('PATCH')
            <button type="button" data-modal-close class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Cancel</button>
            <button type="submit" class="rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2">Approve adjustment</button>
        </form>
    </div>
</div>

<div id="reject-adjustment-modal" data-modal class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 p-4" role="dialog" aria-modal="true" aria-labelledby="reject-adjustment-title">
    <div class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-slate-900/10">
        <div class="flex items-start gap-4 border-b border-slate-100 px-6 py-5">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-rose-50 text-rose-700">
                <svg aria-hidden="true" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18 18 6M6 6l12 12" /></svg>
            </span>
            <div class="min-w-0 flex-1">
                <h2 id="reject-adjustment-title" class="text-lg font-bold text-slate-950">Reject inventory adjustment?</h2>
                <p class="mt-1 text-sm text-slate-500">The requested quantity will not be applied. Add a reason for the record.</p>
            </div>
            <button type="button" data-modal-close aria-label="Close rejection dialog" class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">&times;</button>
        </div>
        <form method="POST" class="space-y-4 px-6 py-5">
            @csrf
            @method('PATCH')
            <p class="font-semibold text-slate-900" data-modal-field="productName"></p>
            <div class="grid grid-cols-2 gap-3 rounded-xl bg-slate-50 px-4 py-3 text-sm">
                <p><span class="block text-xs text-slate-400">Current quantity</span><span class="mt-1 block font-semibold text-slate-700" data-modal-field="oldQuantity"></span></p>
                <p><span class="block text-xs text-slate-400">Requested quantity</span><span class="mt-1 block font-semibold text-slate-900" data-modal-field="newQuantity"></span></p>
            </div>
            <div>
                <label for="adjustment-review-notes" class="mb-1.5 block text-sm font-semibold text-slate-700">Rejection reason <span class="text-rose-600">*</span></label>
                <textarea id="adjustment-review-notes" name="review_notes" required maxlength="1000" rows="3" placeholder="Explain why this request is being rejected" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-3 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-rose-400 focus:ring-2 focus:ring-rose-100"></textarea>
            </div>
            <div class="flex justify-end gap-3 border-t border-slate-100 pt-4">
                <button type="button" data-modal-close class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Cancel</button>
                <button type="submit" class="rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 focus-visible:ring-offset-2">Reject adjustment</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection
