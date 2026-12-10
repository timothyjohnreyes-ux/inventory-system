<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockAdjustment;
use App\Models\StockTransaction;
use App\Services\NvidiaAssistant;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class InventoryAssistantController extends Controller
{
    public function chat(
        Request $request,
        NvidiaAssistant $assistant
    ): JsonResponse {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
            'history' => ['sometimes', 'array', 'max:8'],
            'history.*.role' => ['required', 'string', 'in:user,assistant'],
            'history.*.content' => ['required', 'string', 'max:1000'],
        ]);

        try {
            $products = Product::query()
                ->with('category:id,name')
                ->orderBy('name')
                ->get(['id', 'category_id', 'name', 'sku', 'quantity', 'price', 'reorder_level', 'description', 'is_active']);

            $inventoryProducts = $products
                ->map(fn (Product $product) => [
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'category' => $product->category?->name,
                    'quantity' => $product->quantity,
                    'reorder_level' => $product->reorder_level,
                    'unit_price' => (float) $product->price,
                    'description' => $product->description,
                    'is_active' => $product->is_active,
                    'status' => $product->quantity <= 0
                        ? 'out of stock'
                        : ($product->isLowStock() ? 'low stock' : 'in stock'),
                ]);

            $activeProducts = $products->where('is_active', true);
            $inStockCount = $activeProducts->filter(
                fn (Product $product) => $product->quantity > 0 && ! $product->isLowStock()
            )->count();
            $lowStockCount = $activeProducts->filter(
                fn (Product $product) => $product->quantity > 0 && $product->isLowStock()
            )->count();
            $outOfStockCount = $activeProducts->filter(
                fn (Product $product) => $product->quantity <= 0
            )->count();
            $stockValue = $activeProducts->sum(
                fn (Product $product) => (float) $product->price * (int) $product->quantity
            );

            $movementTotals = StockTransaction::query()
                ->select('type', DB::raw('COUNT(*) as transaction_count'), DB::raw('SUM(quantity) as unit_count'))
                ->groupBy('type')
                ->get()
                ->keyBy('type');

            $monthlyMovements = StockTransaction::query()
                ->where('created_at', '>=', now()->subMonths(23)->startOfMonth())
                ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as month, type, COUNT(*) as transaction_count, SUM(quantity) as unit_count")
                ->groupBy('month', 'type')
                ->orderBy('month')
                ->get();

            $monthlyProductMovements = StockTransaction::query()
                ->select('product_id', 'type', DB::raw("DATE_FORMAT(created_at, '%Y-%m') as month"), DB::raw('COUNT(*) as transaction_count'), DB::raw('SUM(quantity) as unit_count'))
                ->with('product:id,name,sku,category_id')
                ->groupBy('month', 'product_id', 'type')
                ->orderBy('month')
                ->get()
                ->map(fn (StockTransaction $transaction) => [
                    'month' => $transaction->month,
                    'product' => $transaction->product?->name,
                    'sku' => $transaction->product?->sku,
                    'type' => $transaction->type,
                    'transaction_count' => (int) $transaction->transaction_count,
                    'unit_count' => (int) $transaction->unit_count,
                ]);

            $topProductsByTransactions = StockTransaction::query()
                ->select('product_id', DB::raw('COUNT(*) as transaction_count'), DB::raw('SUM(quantity) as unit_count'))
                ->with('product:id,name,sku')
                ->groupBy('product_id')
                ->orderByDesc('transaction_count')
                ->limit(10)
                ->get()
                ->map(fn (StockTransaction $transaction) => [
                    'product' => $transaction->product?->name,
                    'sku' => $transaction->product?->sku,
                    'transaction_count' => (int) $transaction->transaction_count,
                    'unit_count' => (int) $transaction->unit_count,
                ]);

            $topIssuedProducts = StockTransaction::query()
                ->where('type', 'out')
                ->select('product_id', DB::raw('SUM(quantity) as units_issued'), DB::raw('COUNT(*) as transaction_count'))
                ->with('product:id,name,sku')
                ->groupBy('product_id')
                ->orderByDesc('units_issued')
                ->limit(10)
                ->get()
                ->map(fn (StockTransaction $transaction) => [
                    'product' => $transaction->product?->name,
                    'sku' => $transaction->product?->sku,
                    'units_issued' => (int) $transaction->units_issued,
                    'transaction_count' => (int) $transaction->transaction_count,
                ]);

            $topDepartments = StockTransaction::query()
                ->where('type', 'out')
                ->whereNotNull('department_id')
                ->select('department_id', DB::raw('SUM(quantity) as units_issued'), DB::raw('COUNT(*) as transaction_count'))
                ->with('department:id,name')
                ->groupBy('department_id')
                ->orderByDesc('units_issued')
                ->limit(10)
                ->get()
                ->map(fn (StockTransaction $transaction) => [
                    'department' => $transaction->department?->name,
                    'units_issued' => (int) $transaction->units_issued,
                    'transaction_count' => (int) $transaction->transaction_count,
                ]);

            $recentMovements = StockTransaction::query()
                ->with(['product:id,name,sku', 'department:id,name'])
                ->latest('created_at')
                ->limit(50)
                ->get(['product_id', 'department_id', 'type', 'quantity', 'created_at'])
                ->map(fn (StockTransaction $transaction) => [
                    'product' => $transaction->product?->name,
                    'sku' => $transaction->product?->sku,
                    'type' => $transaction->type,
                    'quantity' => (int) $transaction->quantity,
                    'department' => $transaction->department?->name,
                    'date' => $transaction->created_at?->toIso8601String(),
                ]);

            $categories = DB::table('categories')
                ->leftJoin('products', 'products.category_id', '=', 'categories.id')
                ->select('categories.name', DB::raw('COUNT(products.id) as product_count'), DB::raw('SUM(CASE WHEN products.is_active = 1 THEN 1 ELSE 0 END) as active_product_count'))
                ->groupBy('categories.id', 'categories.name')
                ->orderBy('categories.name')
                ->get();

            $departments = DB::table('departments')
                ->select('name', 'code', 'description', 'is_active')
                ->orderBy('name')
                ->get();

            $adjustmentSummary = StockAdjustment::query()
                ->select('status', DB::raw('COUNT(*) as adjustment_count'))
                ->groupBy('status')
                ->get()
                ->keyBy('status');

            $recentAdjustments = StockAdjustment::query()
                ->with('product:id,name,sku')
                ->latest('created_at')
                ->limit(25)
                ->get(['product_id', 'old_quantity', 'new_quantity', 'held_quantity', 'reason', 'remarks', 'status', 'review_notes', 'created_at', 'reviewed_at'])
                ->map(fn (StockAdjustment $adjustment) => [
                    'product' => $adjustment->product?->name,
                    'sku' => $adjustment->product?->sku,
                    'old_quantity' => $adjustment->old_quantity,
                    'new_quantity' => $adjustment->new_quantity,
                    'held_quantity' => $adjustment->held_quantity,
                    'reason' => $adjustment->reason,
                    'remarks' => $adjustment->remarks,
                    'status' => $adjustment->status,
                    'review_notes' => $adjustment->review_notes,
                    'submitted_at' => $adjustment->created_at?->toIso8601String(),
                    'reviewed_at' => $adjustment->reviewed_at?->toIso8601String(),
                ]);

            $inventoryContext = json_encode([
                'summary' => [
                    'active_product_count' => $activeProducts->count(),
                    'archived_product_count' => $products->where('is_active', false)->count(),
                    'total_units_on_hand' => (int) $activeProducts->sum('quantity'),
                    'in_stock_product_count' => $inStockCount,
                    'low_stock_product_count' => $lowStockCount,
                    'out_of_stock_product_count' => $outOfStockCount,
                    'stock_value_at_recorded_unit_prices' => round((float) $stockValue, 2),
                    'all_time_stock_movements' => $movementTotals->map(fn ($row) => [
                        'transaction_count' => (int) $row->transaction_count,
                        'unit_count' => (int) $row->unit_count,
                    ]),
                ],
                'products' => $inventoryProducts->values()->all(),
                'categories' => $categories,
                'departments' => $departments,
                'monthly_stock_movements_last_24_months' => $monthlyMovements,
                'monthly_stock_movements_by_product_all_history' => $monthlyProductMovements,
                'top_products_by_all_time_transaction_count' => $topProductsByTransactions,
                'top_products_by_all_time_units_issued' => $topIssuedProducts,
                'top_departments_by_all_time_units_issued' => $topDepartments,
                'recent_stock_movements' => $recentMovements->values()->all(),
                'stock_adjustment_counts_by_status' => $adjustmentSummary->map(fn ($row) => (int) $row->adjustment_count),
                'recent_stock_adjustments' => $recentAdjustments->values()->all(),
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

            $answer = $assistant->ask(
                $validated['message'],
                $inventoryContext,
                $validated['history'] ?? []
            );

            return response()->json(['answer' => $answer]);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => 'Hindi ko makuha ang sagot ngayon dahil pansamantalang hindi available ang assistant. Pakisubukan ulit mamaya.',
            ], 503);
        }
    }
}
