<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockAdjustment;
use App\Models\StockTransaction;
use App\Services\ActivityLogger;
use App\Services\StockLevelAlertNotifier;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StockAdjustmentController extends Controller
{
    public function index(Request $request): View
    {
        $request->session()->put(
            StockAdjustment::LAST_VIEWED_SESSION_KEY,
            StockAdjustment::max('id') ?? 0
        );

        $search = $request->input('search');
        $reason = $request->input('reason');
        $reasons = ['Physical Count', 'Damaged', 'Other'];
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

        if (! in_array($reason, $reasons, true)) {
            $reason = null;
        }

        $adjustments = StockAdjustment::query()
            ->with(['product', 'creator', 'reviewer'])
            ->when($search, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('remarks', 'like', "%{$search}%")
                        ->orWhereHas('product', function ($query) use ($search) {
                            $query->where('name', 'like', "%{$search}%")
                                ->orWhere('sku', 'like', "%{$search}%");
                        });
                });
            })
            ->when($reason, function ($query, $reason) {
                $query->where('reason', $reason);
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

        return view('stock-adjustments.index', compact(
            'adjustments',
            'search',
            'reason',
            'reasons',
            'startDate',
            'endDate'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],

            'reason' => [
                'required',
                Rule::in(['Physical Count', 'Damaged', 'Other']),
            ],

            'counted_quantity' => [
                'required_if:reason,Physical Count',
                'nullable',
                'integer',
                'min:0',
            ],

            'deduct_quantity' => [
                'required_if:reason,Damaged',
                'nullable',
                'integer',
                'min:1',
            ],

            'adjustment_action' => [
                'required_if:reason,Other',
                'nullable',
                Rule::in(['add', 'deduct']),
            ],

            'other_quantity' => [
                'required_if:reason,Other',
                'nullable',
                'integer',
                'min:1',
            ],

            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($validated, $request) {
            $product = Product::where('is_active', true)
                ->lockForUpdate()
                ->findOrFail($validated['product_id']);

            if ($product->hasPendingAdjustment()) {
                throw ValidationException::withMessages([
                    'product_id' => 'This product already has a pending stock adjustment request.',
                ]);
            }

            $oldQuantity = (int) $product->quantity;

            $newQuantity = 0;

            switch ($validated['reason']) {
                case 'Physical Count':
                    $newQuantity = (int) $validated['counted_quantity'];
                    break;

                case 'Damaged':
                    $deductQuantity = (int) $validated['deduct_quantity'];

                    if ($deductQuantity > $oldQuantity) {
                        throw ValidationException::withMessages([
                            'deduct_quantity' => 'The deduction cannot exceed the current stock.',
                        ]);
                    }

                    $newQuantity = $oldQuantity - $deductQuantity;
                    break;

                case 'Other':
                    $quantity = (int) $validated['other_quantity'];

                    if ($validated['adjustment_action'] === 'add') {
                        $newQuantity = $oldQuantity + $quantity;
                    } else {
                        if ($quantity > $oldQuantity) {
                            throw ValidationException::withMessages([
                                'other_quantity' => 'The deduction cannot exceed the current stock.',
                            ]);
                        }

                        $newQuantity = $oldQuantity - $quantity;
                    }
                    break;
            }

            if ($newQuantity === $oldQuantity) {
                throw ValidationException::withMessages([
                    'reason' => 'The proposed quantity must be different from current stock.',
                ]);
            }

            $heldQuantity = max(0, $oldQuantity - $newQuantity);

            StockAdjustment::create([
                'product_id' => $product->id,
                'old_quantity' => $oldQuantity,
                'new_quantity' => $newQuantity,
                'held_quantity' => $heldQuantity,
                'reason' => $validated['reason'],
                'remarks' => $validated['remarks'] ?? null,
                'status' => StockAdjustment::STATUS_PENDING,
                'created_by' => $request->user()->id,
                'submitted_at' => now(),
            ]);

            ActivityLogger::log(
                'Stock Adjustment Request',
                "Submitted stock adjustment for {$product->name}. Current stock: {$oldQuantity}, proposed stock: {$newQuantity}. Reason: {$validated['reason']}",
                'Inventory',
                $request->user()->name
            );
        });

        return back()->with(
            'success',
            'Stock adjustment request submitted for Admin approval.'
        );
    }

    public function approve(
        Request $request,
        StockAdjustment $stockAdjustment,
        StockLevelAlertNotifier $stockAlertNotifier
    ): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        if ((int) $stockAdjustment->created_by === (int) $request->user()->id) {
            throw ValidationException::withMessages([
                'adjustment' => 'You cannot approve your own adjustment request.',
            ]);
        }

        $validated = $request->validate([
            'review_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $previousQuantity = null;
        $previousReorderLevel = null;
        $product = DB::transaction(function () use (
            $stockAdjustment,
            $request,
            $validated,
            &$previousQuantity,
            &$previousReorderLevel
        ) {
            $adjustment = StockAdjustment::whereKey($stockAdjustment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($adjustment->status !== StockAdjustment::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'adjustment' => 'This adjustment has already been reviewed.',
                ]);
            }

            $product = Product::whereKey($adjustment->product_id)
                ->lockForUpdate()
                ->firstOrFail();

            $previousQuantity = (int) $product->quantity;
            $previousReorderLevel = (int) $product->reorder_level;

            $quantityChange = (int) $adjustment->new_quantity - (int) $adjustment->old_quantity;

            if ($quantityChange === 0) {
                throw ValidationException::withMessages([
                    'adjustment' => 'This adjustment does not change the recorded stock.',
                ]);
            }

            $transactionType = $quantityChange > 0 ? 'in' : 'out';
            $transactionQuantity = abs($quantityChange);

            if ($quantityChange < 0 && $product->quantity < $transactionQuantity) {
                throw ValidationException::withMessages([
                    'adjustment' => 'There is not enough recorded stock to approve this adjustment. Review the pending stock movements first.',
                ]);
            }

            $product->quantity += $quantityChange;
            $product->save();

            $transactionRemarks = "Stock adjustment #{$adjustment->id}: {$adjustment->reason}";

            if (filled($adjustment->remarks)) {
                $transactionRemarks .= ". {$adjustment->remarks}";
            }

            StockTransaction::create([
                'product_id' => $product->id,
                'user_id' => $request->user()->id,
                'type' => $transactionType,
                'quantity' => $transactionQuantity,
                'remarks' => $transactionRemarks,
            ]);

            $adjustment->update([
                'status' => StockAdjustment::STATUS_APPROVED,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_notes' => $validated['review_notes'] ?? null,
            ]);

            ActivityLogger::log(
                'Stock Adjustment Approved',
                "Approved adjustment for {$product->name}. Applied {$transactionType} movement of {$transactionQuantity} units. Current recorded stock: {$product->quantity}.",
                'Inventory',
                $request->user()->name
            );

            return $product->fresh();
        });

        $stockAlertNotifier->notifyIfStatusWorsened(
            $product,
            $previousQuantity,
            $previousReorderLevel
        );

        return back()->with('success', 'Stock adjustment approved successfully.');
    }

    public function reject(Request $request, StockAdjustment $stockAdjustment): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $validated = $request->validate([
            'review_notes' => ['required', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $stockAdjustment, $validated) {
            $adjustment = StockAdjustment::whereKey($stockAdjustment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($adjustment->status !== StockAdjustment::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'adjustment' => 'This adjustment has already been reviewed.',
                ]);
            }

            $adjustment->update([
                'status' => StockAdjustment::STATUS_REJECTED,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_notes' => $validated['review_notes'],
            ]);

            ActivityLogger::log(
                'Stock Adjustment Rejected',
                "Rejected stock adjustment request #{$adjustment->id}. Reason: {$validated['review_notes']}",
                'Inventory',
                $request->user()->name
            );
        });

        return back()->with(
            'success',
            'Stock adjustment rejected successfully.'
        );
    }
}
