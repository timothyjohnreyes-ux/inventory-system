<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\StockTransaction;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function generate(Request $request): View
    {
        // Validate report filters.
        $dateRules = [
            'start_date' => [
                'nullable',
                'date_format:Y-m-d',
                'before_or_equal:today',
            ],
            'end_date' => [
                'nullable',
                'date_format:Y-m-d',
                'before_or_equal:today',
            ],
        ];

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $dateRules['end_date'][] = 'after_or_equal:start_date';
        }

        $filters = $request->validate(array_merge([
            'search' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', 'in:in,out,adjusted'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'user_id' => ['nullable', 'string'],
        ], $dateRules));

        $search = $filters['search'] ?? null;
        $type = $filters['type'] ?? null;
        $departmentId = $filters['department_id'] ?? null;
        $userInput = $filters['user_id'] ?? null;

        // Validate the recorded-by filter.
        $userIdFilter = null;

        if ($userInput === 'unassigned') {
            $userIdFilter = 'unassigned';
        } elseif (
            is_string($userInput) &&
            ctype_digit($userInput) &&
            (int) $userInput > 0
        ) {
            $userIdFilter = User::whereKey((int) $userInput)->exists()
                ? (int) $userInput
                : null;
        }

        // Retrieve all matching transactions without pagination.
        $transactions = StockTransaction::query()
            ->with(['product', 'user', 'department'])
            ->when($search, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('remarks', 'like', "%{$search}%")
                        ->orWhereHas('product', function ($query) use ($search) {
                            $query->where('name', 'like', "%{$search}%")
                                ->orWhere('sku', 'like', "%{$search}%");
                        });
                });
            })
            ->when($type, function ($query, $type) {
                if ($type === 'adjusted') {
                    $query->where('remarks', 'like', 'Stock adjustment #%');

                    return;
                }

                $query->where('type', $type)
                    ->where(function ($query) {
                        $query->whereNull('remarks')
                            ->orWhere('remarks', 'not like', 'Stock adjustment #%');
                    });
            })
            ->when($departmentId, function ($query) use ($departmentId) {
                $query->where('department_id', $departmentId);
            })
            ->when($userIdFilter === 'unassigned', function ($query) {
                $query->whereNull('user_id');
            })
            ->when(is_int($userIdFilter), function ($query) use ($userIdFilter) {
                $query->where('user_id', $userIdFilter);
            })
            ->when($filters['start_date'] ?? null, function ($query, $startDate) {
                $query->whereDate('created_at', '>=', $startDate);
            })
            ->when($filters['end_date'] ?? null, function ($query, $endDate) {
                $query->whereDate('created_at', '<=', $endDate);
            })
            ->latest()
            ->get();

        return view('stock-transactions.report', compact(
            'transactions',
            'filters'
        ));
    }

    public function print(Request $request)
    {
        ActivityLogger::log(
            'report_print_requested',
            'Requested to print a stock movement report.',
            'Reports',
            $request->user()->name
        );

        return response()->noContent();
    }
}
