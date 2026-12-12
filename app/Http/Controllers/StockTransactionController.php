<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Product;
use App\Models\StockTransaction;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\StockLevelAlertNotifier;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StockTransactionController extends Controller
{
    public function store(Request $request, StockLevelAlertNotifier $stockAlertNotifier): RedirectResponse
    {
        // Step 1: Validate the submitted data
        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'type' => ['required', Rule::in(['in', 'out'])],
            'quantity' => ['required', 'integer', 'min:1'],
            'department_id' => [
                'nullable',
                'required_if:type,out',
                'integer',
                Rule::exists('departments', 'id')
                    ->where('is_active', true),
            ],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        // Step 2: Process the stock movement safely
        $previousQuantity = null;
        $previousReorderLevel = null;
        $product = DB::transaction(function () use ($request, $validated, &$previousQuantity, &$previousReorderLevel) {
            $product = Product::whereKey($validated['product_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $quantity = (int) $validated['quantity'];
            $previousQuantity = (int) $product->quantity;
            $previousReorderLevel = (int) $product->reorder_level;

            $department = null;

            if ($validated['type'] === 'out') {
                $department = Department::findOrFail(
                    $validated['department_id']
                );
            }

            if ($validated['type'] === 'in' && ! $product->is_active) {
                throw ValidationException::withMessages([
                    'quantity' => 'Stock in is not allowed for archived products.',
                ]);
            }

            // Step 3: Update the product quantity

            if ($validated['type'] === 'out') {
                $availableStock = $product->getAvailableStock();

                if ($availableStock < $quantity) {
                    throw ValidationException::withMessages([
                        'quantity' => 'Insufficient available stock. Available quantity: '
                            .$availableStock,
                    ]);
                }

                $product->decrement('quantity', $quantity);
            } else {
                $product->increment('quantity', $quantity);
            }

            // Step 4: Save the transaction history
            $transactionRemarks = $validated['remarks'] ?? null;

            if ($department) {
                $transactionRemarks = 'Issued to '.$department->name;
            }

            StockTransaction::create([
                'product_id' => $product->id,
                'user_id' => $request->user()->id,
                'department_id' => $department?->id,
                'type' => $validated['type'],
                'quantity' => $quantity,
                'remarks' => $transactionRemarks,
            ]);

            $action = $validated['type'] === 'in' ? 'stock_in' : 'stock_out';
            $label = $validated['type'] === 'in' ? 'Stock In' : 'Stock Out';

            $remarks = $department
                ? " Department: {$department->name}."
                : (! empty($validated['remarks'])
                    ? " Remarks: {$validated['remarks']}"
                    : '');

            ActivityLogger::log(
                $action,
                "{$label}: {$validated['quantity']} units of product {$product->name} (SKU: {$product->sku}).{$remarks}",
                'Stock',
                $request->user()->name
            );

            return $product->fresh();
        });

        $stockAlertNotifier->notifyIfStatusWorsened(
            $product,
            $previousQuantity,
            $previousReorderLevel
        );

        // Step 5: Return a success message
        return redirect()
            ->route('products.index', [
                'status' => $request->input('return_status', 'active'),
            ])
            ->with('success', 'Stock transaction recorded successfully.');
    }

    public function index(Request $request): View
    {
        $request->session()->put(
            StockTransaction::LAST_VIEWED_SESSION_KEY,
            StockTransaction::max('id') ?? 0
        );

        $search = $request->input('search');
        $type = $request->input('type');
        $userInput = $request->input('user_id');
        $userIdFilter = null;

        if ($userInput === 'unassigned') {
            $userIdFilter = 'unassigned';
        } elseif (is_string($userInput) && ctype_digit($userInput) && (int) $userInput > 0) {
            $userIdFilter = User::query()
                ->whereKey((int) $userInput)
                ->exists()
                ? (int) $userInput
                : null;
        }

        $users = User::query()
            ->where(function ($query) {
                $query->whereIn('role', [User::ROLE_ADMIN, User::ROLE_STAFF])
                    ->orWhereIn('id', StockTransaction::query()
                        ->select('user_id')
                        ->whereNotNull('user_id')
                        ->distinct());
            })
            ->orderBy('name')
            ->get(['id', 'name']);

        $departments = Department::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        $departmentId = $request->integer('department_id') ?: null;

        if (
            $departmentId &&
            ! Department::whereKey($departmentId)->exists()
        ) {
            $departmentId = null;
        }

        $dateRules = [
            'start_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
        ];

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $dateRules['end_date'][] = 'after_or_equal:start_date';
        }

        $dateFilters = $request->validate($dateRules);
        $startDate = $dateFilters['start_date'] ?? '';
        $endDate = $dateFilters['end_date'] ?? '';

        if (! is_string($search)) {
            $search = null;
        }

        if (! in_array($type, ['in', 'out', 'adjusted'], true)) {
            $type = null;
        }

        $transactions = StockTransaction::query()
            ->with(['product', 'user'])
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
            })->when($departmentId, function ($query) use ($departmentId) {
                $query->where('department_id', $departmentId);
            })
            ->when($userIdFilter === 'unassigned', function ($query) {
                $query->whereNull('user_id');
            })
            ->when(is_int($userIdFilter), function ($query) use ($userIdFilter) {
                $query->where('user_id', $userIdFilter);
            })
            ->when($dateFilters['start_date'] ?? null, function ($query, $startDate) {
                $query->whereDate('created_at', '>=', $startDate);
            })
            ->when($dateFilters['end_date'] ?? null, function ($query, $endDate) {
                $query->whereDate('created_at', '<=', $endDate);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('stock-transactions.index', compact(
            'transactions',
            'search',
            'type',
            'users',
            'departments',
            'departmentId',
            'userIdFilter',
            'startDate',
            'endDate'
        ));
    }
}
