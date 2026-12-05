@extends('layouts.app')

@section('content')

<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-sky-700">Inventory overview</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-950">Dashboard</h1>
            <p class="mt-1 text-sm text-slate-500">Current stock position and recent activity.</p>
        </div>
    </div>

    <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Inventory summary">
        <div class="ui-card p-4">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-medium text-slate-500">Total Products</p>
                    <p class="mt-1 text-2xl font-bold tracking-tight text-slate-950">{{ number_format($totalProducts) }}</p>
                </div>
                <div class="rounded-xl bg-sky-50 p-2.5 text-sky-700">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 7.5 12 3 4 7.5m16 0v9L12 21l-8-4.5v-9m16 0-8 4.5m-8-4.5 8 4.5m0 0V21" />
                    </svg>
                </div>
            </div>
        </div>

        <div class="ui-card p-4">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-medium text-slate-500">Total Stock Quantity</p>
                    <p class="mt-1 text-2xl font-bold tracking-tight text-slate-950">{{ number_format($totalQuantity) }}</p>
                </div>
                <div class="rounded-xl bg-emerald-50 p-2.5 text-emerald-700">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 9.5 12 5l7 4.5M5 9.5v7L12 21l7-4.5v-7M5 9.5l7 4.5m7-4.5-7 4.5m0 0V21" />
                    </svg>
                </div>
            </div>
        </div>

        <div class="ui-card p-4">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-medium text-slate-500">Low Stock Items</p>
                    <p class="mt-1 text-2xl font-bold tracking-tight text-amber-600">{{ number_format($lowStockProducts) }}</p>
                </div>
                <div class="rounded-xl bg-amber-50 p-2.5 text-amber-700">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008M10.29 4.86 3.82 16.5A1.75 1.75 0 0 0 5.34 19h13.32a1.75 1.75 0 0 0 1.52-2.5L13.71 4.86a1.95 1.95 0 0 0-3.42 0Z" />
                    </svg>
                </div>
            </div>
        </div>

        <div class="ui-card p-4">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-medium text-slate-500">Total Departments</p>
                    <p class="mt-1 text-2xl font-bold tracking-tight text-slate-950">{{ number_format($totalDepartments) }}</p>
                </div>
                <div class="rounded-xl bg-indigo-50 p-2.5 text-indigo-700">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V7l8-4v18m0-12h6v12M8 9v.01M8 12v.01M8 15v.01M8 18v.01M16 13v.01M16 16v.01M16 19v.01" />
                    </svg>
                </div>
            </div>
        </div>

    </section>

    <section class="grid gap-4 xl:grid-cols-5" aria-label="Inventory analytics">
        <article class="ui-card min-w-0 p-4 sm:p-5 xl:col-span-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900">Stock Movement</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Monthly quantities · last 12 months</p>
                </div>
                <div class="flex items-center gap-3 text-xs text-slate-600">
                    <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-emerald-500"></span>Stock In</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-sky-500"></span>Stock Out</span>
                </div>
            </div>
            @if ($maxMonthlyMovement > 0)
            <div class="mt-4 overflow-x-auto">
                <div role="img" aria-label="Monthly stock in and stock out quantities for the last 12 months" class="flex h-36 min-w-[34rem] items-end justify-between gap-2 border-b border-slate-100 px-1">
                    @foreach ($monthlyMovements as $month)
                    <div class="flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-1">
                        <div class="flex h-28 w-full items-end justify-center gap-1">
                            <span title="Stock In: {{ number_format($month['stock_in']) }}" class="w-2.5 rounded-t bg-emerald-500 sm:w-3" style="height: {{ $month['stock_in'] > 0 ? max(4, round($month['stock_in'] / $maxMonthlyMovement * 100)) : 0 }}%"></span>
                            <span title="Stock Out: {{ number_format($month['stock_out']) }}" class="w-2.5 rounded-t bg-sky-500 sm:w-3" style="height: {{ $month['stock_out'] > 0 ? max(4, round($month['stock_out'] / $maxMonthlyMovement * 100)) : 0 }}%"></span>
                        </div>
                        <span class="pb-2 text-[10px] font-medium text-slate-500">{{ $month['label'] }}</span>
                    </div>
                    @endforeach
                </div>
            </div>
            @else
            <div class="mt-4 flex h-36 items-center justify-center rounded-xl bg-slate-50 text-sm text-slate-500">
                No stock movements recorded in the last 12 months.
            </div>
            @endif
        </article>

        <article class="ui-card p-4 sm:p-5 xl:col-span-2">
            <div>
                <h2 class="text-sm font-semibold text-slate-900">Stock Status</h2>
                <p class="mt-0.5 text-xs text-slate-500">Active products by current quantity</p>
            </div>
            <div class="mt-5 h-3 overflow-hidden rounded-full bg-slate-100" role="img" aria-label="Stock status: {{ $inStockProducts }} in stock, {{ $lowStockProducts }} low stock, {{ $outOfStockProducts }} out of stock">
                <div class="flex h-full">
                    <span class="bg-emerald-500" style="width: {{ $inStockPercentage }}%"></span>
                    <span class="bg-amber-400" style="width: {{ $lowStockPercentage }}%"></span>
                    <span class="bg-rose-500" style="width: {{ $outOfStockPercentage }}%"></span>
                </div>
            </div>
            <ul class="mt-4 space-y-3">
                <li class="flex items-center justify-between gap-3 text-sm">
                    <span class="inline-flex items-center gap-2 text-slate-600"><span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>In Stock</span>
                    <span class="font-semibold text-slate-900">{{ number_format($inStockProducts) }}</span>
                </li>
                <li class="flex items-center justify-between gap-3 text-sm">
                    <span class="inline-flex items-center gap-2 text-slate-600"><span class="h-2.5 w-2.5 rounded-full bg-amber-400"></span>Low Stock</span>
                    <span class="font-semibold text-slate-900">{{ number_format($lowStockProducts) }}</span>
                </li>
                <li class="flex items-center justify-between gap-3 text-sm">
                    <span class="inline-flex items-center gap-2 text-slate-600"><span class="h-2.5 w-2.5 rounded-full bg-rose-500"></span>Out of Stock</span>
                    <span class="font-semibold text-slate-900">{{ number_format($outOfStockProducts) }}</span>
                </li>
            </ul>
        </article>
    </section>

    <section class="grid gap-4 xl:grid-cols-2" aria-label="Recent activity and stock alerts">
        <article class="ui-card overflow-hidden">
        <div class="flex flex-col gap-4 border-b border-slate-200 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div>
                <h2 class="text-lg font-bold text-slate-950">Recent Transactions</h2>
                <p class="mt-1 text-sm text-slate-500">Latest stock activity.</p>
            </div>
            <div class="flex flex-col gap-2 sm:flex-row">
                <a href="{{ route('stock-transactions.index') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:ring-offset-2">
                    View all
                </a>
                @if (auth()->user()->isAdmin())
                <button
                    type="button"
                    id="openAddProductModal"
                    data-modal-open="addProductModal"
                    class="inline-flex w-fit items-center gap-2 rounded-xl bg-sky-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-sky-600/20 transition hover:bg-sky-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 focus-visible:ring-offset-2">
                    <svg aria-hidden="true" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14m-7-7h14" /></svg>
                    Add Supply
                </button>
                @endif
            </div>
        </div>

        @if ($recentTransactions->isNotEmpty())
        <ul class="divide-y divide-slate-100">
                    @foreach ($recentTransactions as $transaction)
                    <li class="flex items-center justify-between gap-3 px-4 py-3 sm:px-5">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $transaction->type === 'in' ? 'bg-emerald-50 text-emerald-700' : 'bg-sky-50 text-sky-700' }}">
                                <svg aria-hidden="true" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $transaction->type === 'in' ? 'M12 19V5m-7 7 7-7 7 7' : 'M12 5v14m-7-7 7 7 7-7' }}" />
                                </svg>
                            </span>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-slate-900">{{ $transaction->product?->name ?? 'Supply unavailable' }}</p>
                                <p class="truncate text-xs text-slate-500">
                                    {{ $transaction->user?->name ?? 'User unavailable' }}
                                    @if ($transaction->department)
                                    · {{ $transaction->department->name }}
                                    @endif
                                    · {{ $transaction->created_at->format('M j, g:i A') }}
                                </p>
                            </div>
                        </div>
                        <div class="shrink-0 text-right">
                            <p class="text-sm font-semibold {{ $transaction->type === 'in' ? 'text-emerald-700' : 'text-slate-700' }}">
                                {{ $transaction->type === 'in' ? '+' : '−' }}{{ number_format($transaction->quantity) }}
                            </p>
                            <p class="text-[10px] font-medium uppercase tracking-wide text-slate-500">
                                {{ str_starts_with((string) $transaction->remarks, 'Stock adjustment #') ? 'Adjusted' : ($transaction->type === 'in' ? 'Stock In' : 'Stock Out') }}
                            </p>
                        </div>
                    </li>
                    @endforeach
        </ul>
        @else
        <div class="px-6 py-14 text-center">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 7.5 12 3 4 7.5m16 0v9L12 21l-8-4.5v-9m16 0-8 4.5m-8-4.5 8 4.5m0 0V21" />
                </svg>
            </div>
            <p class="mt-4 text-sm font-medium text-slate-600">No stock transactions yet.</p>
        </div>
        @endif
        </article>

        <article class="ui-card overflow-hidden">
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900">Low Stock Alerts</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Low and out-of-stock supplies</p>
                </div>
                <a href="{{ route('products.index') }}" class="text-xs font-semibold text-sky-700 hover:text-sky-800">View supplies</a>
            </div>
            @if ($stockAlerts->isNotEmpty())
            <ul class="divide-y divide-slate-100">
                @foreach ($stockAlerts as $product)
                <li class="flex items-center justify-between gap-3 px-5 py-3">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium text-slate-900">{{ $product->name }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $product->sku }} · Reorder at {{ number_format($product->reorder_level) }}</p>
                    </div>
                    <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold {{ $product->quantity === 0 ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700' }}">
                        {{ $product->quantity === 0 ? 'Out of stock' : number_format($product->quantity).' left' }}
                    </span>
                </li>
                @endforeach
            </ul>
            @else
            <p class="px-5 py-8 text-center text-sm text-slate-500">No low-stock supplies. Inventory levels are healthy.</p>
            @endif
        </article>
    </section>
</div>

@if (auth()->user()->isAdmin())
{{-- Add Product Modal --}}
<div
    id="addProductModal"
    data-modal
    class="fixed inset-0 z-50 items-start justify-center overflow-y-auto overscroll-contain bg-slate-950/60 p-4 sm:items-center {{ $errors->any() && old('form_type') !== 'edit_product' ? 'flex' : 'hidden' }}">
    <div class="w-full max-w-xl overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl shadow-slate-900/20">

        {{-- Modal Header --}}
        <div class="flex items-center justify-between border-b border-slate-200 px-6 py-5">
            <div>
                <h2 class="text-xl font-bold text-slate-900">
                    Add Supply
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Add a new supply to your company inventory.
                </p>
            </div>

            <button
                type="button"
                id="closeAddProductModal"
                data-modal-close
                class="rounded-lg px-3 py-2 text-xl text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                &times;
            </button>
        </div>

        {{-- Modal Body --}}
        <div class="max-h-[70dvh] overscroll-contain overflow-y-auto p-6">

            <form
                action="{{ route('products.store') }}"
                method="POST"
                class="space-y-5">

                @csrf
                <input type="hidden" name="form_type" value="add_product">

                {{-- Product Name --}}
                <div>
                    <label
                        class="mb-2 block text-sm font-semibold text-slate-700"
                        for="modal_name">
                        Supply Name
                    </label>

                    <input
                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-100"
                        type="text"
                        name="name"
                        id="modal_name"
                        value="{{ old('name') }}">

                    @error('name')
                    <p class="mt-2 text-sm font-medium text-rose-600">
                        {{ $message }}
                    </p>
                    @enderror
                </div>


                {{-- Category --}}
                <div>
                    <label
                        class="mb-2 block text-sm font-semibold text-slate-700"
                        for="modal_category_id">
                        Supply Category
                    </label>

                    <select
                        class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 shadow-sm outline-none transition focus:border-sky-500 focus:ring-2 focus:ring-sky-100"
                        name="category_id"
                        id="modal_category_id">
                        <option value="">Select Supply Category</option>

                        @foreach($categories as $category)
                        <option
                            value="{{ $category->id }}"
                            {{ old('category_id') == $category->id ? 'selected' : '' }}>
                            {{ $category->name }}
                        </option>
                        @endforeach
                    </select>

                    @error('category_id')
                    <p class="mt-2 text-sm font-medium text-rose-600">
                        {{ $message }}
                    </p>
                    @enderror
                </div>

                {{-- Quantity, Reorder Level, and Price --}}
                <div class="grid gap-5 sm:grid-cols-2">

                    {{-- Quantity --}}
                    <div>
                        <label
                            class="mb-2 block text-sm font-semibold text-slate-700"
                            for="modal_quantity">
                            Quantity
                        </label>

                        <input
                            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-100"
                            type="number"
                            name="quantity"
                            id="modal_quantity"
                            min="0"
                            value="{{ old('quantity') }}">

                        @error('quantity')
                        <p class="mt-2 text-sm font-medium text-rose-600">
                            {{ $message }}
                        </p>
                        @enderror
                    </div>

                    {{-- Reorder Level --}}
                    <div>
                        <label
                            class="mb-2 block text-sm font-semibold text-slate-700"
                            for="modal_reorder_level">
                            Reorder Level <span class="text-rose-500">*</span>
                        </label>

                        <input
                            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-100"
                            type="number"
                            name="reorder_level"
                            id="modal_reorder_level"
                            min="0"
                            value="{{ old('reorder_level', 10) }}"
                            required>

                        @error('reorder_level')
                        <p class="mt-2 text-sm font-medium text-rose-600">
                            {{ $message }}
                        </p>
                        @enderror
                    </div>

                    {{-- Price --}}
                    <div>
                        <label
                            class="mb-2 block text-sm font-semibold text-slate-700"
                            for="modal_price">
                            Price (&#8369;)
                        </label>

                        <input
                            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-100"
                            type="number"
                            name="price"
                            id="modal_price"
                            min="0"
                            step="0.01"
                            value="{{ old('price') }}">

                        @error('price')
                        <p class="mt-2 text-sm font-medium text-rose-600">
                            {{ $message }}
                        </p>
                        @enderror
                    </div>

                </div>

                {{-- Description --}}
                <div>
                    <label
                        class="mb-2 block text-sm font-semibold text-slate-700"
                        for="modal_description">
                        Description
                    </label>

                    <textarea
                        class="min-h-32 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-sky-500 focus:ring-2 focus:ring-sky-100"
                        name="description"
                        id="modal_description">{{ old('description') }}</textarea>

                    @error('description')
                    <p class="mt-2 text-sm font-medium text-rose-600">
                        {{ $message }}
                    </p>
                    @enderror
                </div>

                {{-- Buttons --}}
                <div class="flex justify-end gap-3 border-t border-slate-200 pt-5">

                    <button
                        type="button"
                        id="cancelAddProductModal"
                        data-modal-close
                        class="rounded-xl border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">
                        Cancel
                    </button>

                    <button
                        type="submit"
                        class="rounded-xl bg-sky-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-sky-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 focus-visible:ring-offset-2">
                        Add Supply
                    </button>

                </div>

            </form>

        </div>

    </div>
</div>


@endif
@endsection
