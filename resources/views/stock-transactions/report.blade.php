
@extends('layouts.app')

@section('content')
@php
    $showDepartment = !in_array($filters['type'] ?? null, ['in', 'adjusted'], true);
@endphp
<div class="mx-auto max-w-7xl space-y-6">

    <div class="flex items-center justify-between print:hidden">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">
                Stock Movement Report
            </h1>
            <p class="text-sm text-slate-500">
                Generated from Supplies Movement History
            </p>
        </div>

        <div class="flex gap-2">
            <a href="{{ route('stock-transactions.index') }}"
                class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                Back to Stock History
            </a>

            <form action="{{ route('stock-transactions.report.print') }}" method="POST" class="hidden" data-report-print-form>
                @csrf
            </form>

            <button type="button" data-report-print-button
                class="rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white">
                Print Report
            </button>
        </div>
    </div>

    <div class="report-paper ui-card p-6 sm:p-8">

        <div class="border-b pb-5 text-center">
            <div class="flex flex-col items-center justify-center gap-2 sm:flex-row sm:gap-3">
                <img
                    src="{{ asset('images/Streamlined%20Business%20Operations%20Icon.png') }}"
                    alt=""
                    class="h-6 w-6 shrink-0 object-contain"
                >
                <h2 class="text-lg font-bold uppercase sm:text-xl">
                    Company Supplies Inventory System
                </h2>
            </div>
            <p class="mt-2 font-semibold text-slate-700">
                Stock Movement Report
            </p>
            <p class="mt-1 text-sm text-slate-500">
                Generated: {{ now()->format('F d, Y h:i A') }}
            </p>
        </div>

        <div class="my-6 grid grid-cols-2 gap-4 text-sm">
            <div>
                <p class="text-slate-500">Movement</p>
                <p class="font-semibold">
                    {{ match($filters['type'] ?? '') {
                        'in' => 'Receive Supplies',
                        'out' => 'Issue Supplies',
                        'adjusted' => 'Stock Adjusted',
                        default => 'All Movements'
                    } }}
                </p>
            </div>

            @if ($showDepartment)
                <div>
                    <p class="text-slate-500">Department</p>
                    <p class="font-semibold">
                        {{ !empty($filters['department_id'])
                            ? \App\Models\Department::find($filters['department_id'])?->name ?? 'Unknown'
                            : 'All Departments' }}
                    </p>
                </div>
            @endif

            <div>
                <p class="text-slate-500">Start Date</p>
                <p class="font-semibold">
                    {{ $filters['start_date'] ?? 'All dates' }}
                </p>
            </div>

            <div>
                <p class="text-slate-500">End Date</p>
                <p class="font-semibold">
                    {{ $filters['end_date'] ?? 'All dates' }}
                </p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[700px] text-left text-sm">
                <thead class="ui-table-heading">
                    <tr class="border-y bg-slate-50">
                        <th class="px-3 py-3">Date</th>
                        <th class="px-3 py-3">Supply</th>
                        <th class="px-3 py-3">Movement</th>
                        <th class="px-3 py-3 text-right">Quantity</th>
                        @if ($showDepartment)
                            <th class="px-3 py-3">Department</th>
                        @endif
                        <th class="px-3 py-3">Remarks</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($transactions as $transaction)
                        @php
                            $isAdjustment = str_starts_with(
                                (string) $transaction->remarks,
                                'Stock adjustment #'
                            );
                        @endphp

                        <tr class="border-b">
                            <td class="px-3 py-3 whitespace-nowrap">
                                {{ $transaction->created_at->format('M d, Y') }}
                            </td>

                            <td class="px-3 py-3">
                                {{ $transaction->product?->name ?? 'Unavailable' }}
                            </td>

                            <td class="px-3 py-3">
                                {{ $isAdjustment
                                    ? 'Adjusted'
                                    : ($transaction->type === 'in' ? 'Received' : 'Issued') }}
                            </td>

                            <td class="px-3 py-3 text-right font-semibold">
                                {{ number_format($transaction->quantity) }}
                            </td>

                            @if ($showDepartment)
                                <td class="px-3 py-3">
                                    {{ $transaction->department?->name ?? '—' }}
                                </td>
                            @endif

                            <td class="px-3 py-3">
                                {{ $transaction->remarks ?: '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $showDepartment ? 6 : 5 }}" class="px-3 py-10 text-center text-slate-500">
                                No transactions found for the selected filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-5 border-t pt-4 text-right">
            <p class="text-sm text-slate-500">Total Transactions</p>
            <p class="text-xl font-bold">
                {{ number_format($transactions->count()) }}
            </p>
        </div>

        <div class="mt-10 border-t pt-4 text-center text-xs text-slate-500">
            End of Report
        </div>

    </div>
</div>
@endsection

@push('styles')
<style>
    @media print {
        @page {
            size: landscape;
            margin: 12mm;
        }

        body {
            background: white !important;
        }

        body * {
            visibility: hidden;
        }

        main, main * {
            visibility: visible;
        }

        main {
            position: absolute;
            inset: 0;
            width: 100%;
            padding: 0 !important;
        }

        .report-paper {
            border: 0 !important;
            box-shadow: none !important;
        }

        .overflow-x-auto {
            overflow: visible !important;
        }

        table {
            min-width: 0 !important;
        }

        thead {
            display: table-header-group;
        }

        tr {
            break-inside: avoid;
        }

        .print\:hidden {
            display: none !important;
        }
    }
</style>
@endpush
