<?php

namespace App\Console\Commands;

use App\Models\Product;
use Illuminate\Console\Command;

class LowStockReport extends Command
{
    protected $signature = 'inventory:low-stock-report';

    protected $description = 'Display products with low stock levels';

    public function handle(): int
    {
        $products = Product::with('category')
            ->where('is_active', true)
            ->whereColumn('quantity', '<=', 'reorder_level')
            ->orderBy('name')
            ->get();

        if ($products->isEmpty()) {
            $this->info('No low-stock products found.');

            return self::SUCCESS;
        }

        $rows = $products->map(function ($product) {
            return [
                $product->name,
                $product->sku,
                $product->category?->name ?? 'Uncategorized',
                $product->quantity,
                $product->reorder_level,
            ];
        });

        $this->table(
            ['Product', 'SKU', 'Category', 'Current Stock', 'Reorder Level'],
            $rows->toArray()
        );

        $this->newLine();

        $this->info('Total low-stock products: '.$products->count());

        return self::SUCCESS;
    }
}
