<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Product;
use App\Models\StockTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_displays_live_inventory_and_movement_data(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);
        $department = Department::create([
            'name' => 'Operations',
            'code' => 'OPS',
            'description' => 'Operations department',
            'is_active' => true,
        ]);

        $inStockProduct = Product::factory()->create([
            'quantity' => 10,
            'reorder_level' => 3,
            'is_active' => true,
        ]);
        $lowStockProduct = Product::factory()->create([
            'quantity' => 2,
            'reorder_level' => 5,
            'is_active' => true,
        ]);
        $outOfStockProduct = Product::factory()->create([
            'quantity' => 0,
            'reorder_level' => 0,
            'is_active' => true,
        ]);
        Product::factory()->create([
            'quantity' => 20,
            'reorder_level' => 2,
            'is_active' => false,
        ]);

        $this->createTransaction($inStockProduct, $user, $department, 'in', 7, null, now()->startOfMonth()->addDays(2));
        $this->createTransaction($lowStockProduct, $user, $department, 'out', 4, 'Issued to Operations', now()->startOfMonth()->addDays(3));
        $this->createTransaction($outOfStockProduct, $user, $department, 'out', 99, 'Stock adjustment #42', now()->startOfMonth()->addDays(4));

        $month = now()->format('Y-m');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSeeText('Total Products')
            ->assertSeeText('Stock Movement')
            ->assertSeeText('Stock Status')
            ->assertSeeText('Recent Transactions')
            ->assertSeeText('Low Stock Alerts')
            ->assertSeeText('Out of stock')
            ->assertViewHas('totalProducts', 4)
            ->assertViewHas('totalQuantity', 32)
            ->assertViewHas('totalDepartments', 1)
            ->assertViewHas('inStockProducts', 1)
            ->assertViewHas('lowStockProducts', 1)
            ->assertViewHas('outOfStockProducts', 1)
            ->assertViewHas('stockAlerts', fn ($alerts): bool => $alerts->contains('id', $outOfStockProduct->id))
            ->assertViewHas('monthlyMovements', function (array $monthlyMovements) use ($month): bool {
                return $monthlyMovements[$month]['stock_in'] === 7
                    && $monthlyMovements[$month]['stock_out'] === 4;
            })
            ->assertViewHas('maxMonthlyMovement', 7);
    }

    public function test_empty_inventory_has_zeroed_status_and_chart_data(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('totalProducts', 0)
            ->assertViewHas('totalDepartments', 0)
            ->assertViewHas('maxMonthlyMovement', 0)
            ->assertViewHas('monthlyMovements', fn (array $months): bool => count($months) === 12)
            ->assertViewHas('inStockPercentage', 0)
            ->assertViewHas('lowStockPercentage', 0)
            ->assertViewHas('outOfStockPercentage', 0);
    }

    private function createTransaction(
        Product $product,
        User $user,
        Department $department,
        string $type,
        int $quantity,
        ?string $remarks,
        Carbon $createdAt
    ): StockTransaction {
        $transaction = StockTransaction::create([
            'product_id' => $product->id,
            'user_id' => $user->id,
            'department_id' => $department->id,
            'type' => $type,
            'quantity' => $quantity,
            'remarks' => $remarks,
        ]);

        $transaction->forceFill([
            'created_at' => $createdAt,
        ])->save();

        return $transaction;
    }
}
