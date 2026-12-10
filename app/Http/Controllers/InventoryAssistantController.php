<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockTransaction;
use App\Services\NvidiaAssistant;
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
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['category_id', 'name', 'sku', 'quantity', 'price', 'reorder_level']);

            $inventoryProducts = $products
                ->map(fn (Product $product) => [
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'category' => $product->category?->name,
                    'quantity' => $product->quantity,
                    'reorder_level' => $product->reorder_level,
                    'unit_price' => (float) $product->price,
                    'status' => $product->quantity <= 0
                        ? 'out of stock'
                        : ($product->isLowStock() ? 'low stock' : 'in stock'),
                ]);

            $inStockCount = $products->filter(
                fn (Product $product) => $product->quantity > 0 && ! $product->isLowStock()
            )->count();
            $lowStockCount = $products->filter(
                fn (Product $product) => $product->quantity > 0 && $product->isLowStock()
            )->count();
            $outOfStockCount = $products->filter(
                fn (Product $product) => $product->quantity <= 0
            )->count();
            $stockValue = $products->sum(
                fn (Product $product) => (float) $product->price * (int) $product->quantity
            );

            $recentMovements = StockTransaction::query()
                ->with('product:id,name,sku')
                ->latest('created_at')
                ->limit(10)
                ->get(['product_id', 'type', 'quantity', 'created_at'])
                ->map(fn (StockTransaction $transaction) => [
                    'product' => $transaction->product?->name,
                    'sku' => $transaction->product?->sku,
                    'type' => $transaction->type,
                    'quantity' => (int) $transaction->quantity,
                    'date' => $transaction->created_at?->toIso8601String(),
                ]);

            $inventoryContext = json_encode([
                'summary' => [
                    'active_product_count' => $products->count(),
                    'total_units_on_hand' => (int) $products->sum('quantity'),
                    'in_stock_product_count' => $inStockCount,
                    'low_stock_product_count' => $lowStockCount,
                    'out_of_stock_product_count' => $outOfStockCount,
                    'stock_value_at_recorded_unit_prices' => round((float) $stockValue, 2),
                ],
                'products' => $inventoryProducts->values()->all(),
                'recent_stock_movements' => $recentMovements->values()->all(),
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
                'message' => 'The inventory assistant is temporarily unavailable.',
            ], 503);
        }
    }
}
