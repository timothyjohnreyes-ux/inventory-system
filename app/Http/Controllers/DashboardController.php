<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Department;
use App\Models\Product;
use App\Models\StockTransaction;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use LogicException;

class DashboardController extends Controller
{
    public function index(): View
    {
        $categories = Category::all();

        $totalProducts = Product::count();
        $totalQuantity = Product::query()
            ->where('is_active', true)
            ->sum('quantity');
        $totalDepartments = Department::count();

        $stockStatus = Product::toBase()
            ->where('is_active', true)
            ->selectRaw('count(case when quantity > 0 and quantity > reorder_level then 1 end) as in_stock')
            ->selectRaw('count(case when quantity > 0 and quantity <= reorder_level then 1 end) as low_stock')
            ->selectRaw('count(case when quantity = 0 then 1 end) as out_of_stock')
            ->first();

        $inStockProducts = (int) $stockStatus->in_stock;
        $lowStockProducts = (int) $stockStatus->low_stock;
        $outOfStockProducts = (int) $stockStatus->out_of_stock;

        $stockStatusTotal = $inStockProducts + $lowStockProducts + $outOfStockProducts;
        $inStockPercentage = $stockStatusTotal > 0
            ? round($inStockProducts / $stockStatusTotal * 100, 1)
            : 0;
        $lowStockPercentage = $stockStatusTotal > 0
            ? round($lowStockProducts / $stockStatusTotal * 100, 1)
            : 0;
        $outOfStockPercentage = $stockStatusTotal > 0
            ? round($outOfStockProducts / $stockStatusTotal * 100, 1)
            : 0;

        $driver = DB::connection()->getDriverName();
        $monthExpression = match ($driver) {
            'sqlite' => "strftime('%Y-%m', created_at)",
            'mysql', 'mariadb' => "DATE_FORMAT(created_at, '%Y-%m')",
            default => throw new LogicException("Unsupported dashboard database driver [{$driver}]."),
        };

        $chartStart = now()->startOfMonth()->subMonths(11);
        $chartEnd = now()->startOfMonth()->addMonth();

        $monthlyMovements = collect(range(0, 11))
            ->mapWithKeys(function (int $offset) use ($chartStart): array {
                $month = $chartStart->copy()->addMonths($offset);

                return [
                    $month->format('Y-m') => [
                        'label' => $month->format('M'),
                        'stock_in' => 0,
                        'stock_out' => 0,
                    ],
                ];
            })
            ->all();

        $movementTotals = StockTransaction::query()
            ->selectRaw("{$monthExpression} as month, type, SUM(quantity) as quantity")
            ->where('created_at', '>=', $chartStart)
            ->where('created_at', '<', $chartEnd)
            ->whereIn('type', ['in', 'out'])
            ->where(function (Builder $query): void {
                $query->whereNull('remarks')
                    ->orWhere('remarks', 'not like', 'Stock adjustment #%');
            })
            ->groupByRaw($monthExpression)
            ->groupBy('type')
            ->get();

        foreach ($movementTotals as $movementTotal) {
            if (isset($monthlyMovements[$movementTotal->month])) {
                $monthlyMovements[$movementTotal->month]['stock_'.$movementTotal->type] = (int) $movementTotal->quantity;
            }
        }

        $maxMonthlyMovement = max(array_map(
            fn (array $month): int => max($month['stock_in'], $month['stock_out']),
            $monthlyMovements
        ));

        $recentTransactions = StockTransaction::query()
            ->with(['product', 'user', 'department'])
            ->latest()
            ->take(6)
            ->get();

        $stockAlerts = Product::query()
            ->where('is_active', true)
            ->where(function (Builder $query): void {
                $query->where('quantity', 0)
                    ->orWhereColumn('quantity', '<=', 'reorder_level');
            })
            ->orderBy('quantity')
            ->orderBy('name')
            ->take(5)
            ->get();

        return view('dashboard', compact(
            'totalProducts',
            'totalQuantity',
            'totalDepartments',
            'lowStockProducts',
            'outOfStockProducts',
            'inStockProducts',
            'inStockPercentage',
            'lowStockPercentage',
            'outOfStockPercentage',
            'monthlyMovements',
            'maxMonthlyMovement',
            'recentTransactions',
            'stockAlerts',
            'categories'
        ));
    }
}
