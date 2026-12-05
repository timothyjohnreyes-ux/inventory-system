<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Department;
use App\Models\Product;
use App\Models\StockTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StockTransactionControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_filters_transactions_by_department(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);
        $product = Product::factory()->create();
        $operations = Department::create([
            'name' => 'Operations',
            'code' => 'OPS',
            'is_active' => true,
        ]);
        $humanResources = Department::create([
            'name' => 'Human Resources',
            'code' => 'HR',
            'is_active' => true,
        ]);

        StockTransaction::create([
            'product_id' => $product->id,
            'user_id' => $admin->id,
            'department_id' => $operations->id,
            'type' => 'out',
            'quantity' => 3,
            'remarks' => 'Issued to Operations',
        ]);
        StockTransaction::create([
            'product_id' => $product->id,
            'user_id' => $admin->id,
            'department_id' => $humanResources->id,
            'type' => 'out',
            'quantity' => 2,
            'remarks' => 'Issued to Human Resources',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('stock-transactions.index', [
                'department_id' => $operations->id,
                'search' => 'Issued to',
            ]));

        $response->assertOk()
            ->assertSeeText('Department: Operations')
            ->assertSeeText('Issued to Operations')
            ->assertDontSeeText('Issued to Human Resources')
            ->assertSee('department_id='.$operations->id, false)
            ->assertSee('search=Issued', false);
    }

    public static function regularMovementTypes(): array
    {
        return [
            'received supplies' => ['in', 'Regular restock', 'Stock adjustment #12: Physical count'],
            'issued supplies' => ['out', 'Issued to Operations', 'Stock adjustment #13: Correction'],
        ];
    }

    #[DataProvider('regularMovementTypes')]
    public function test_regular_movement_filters_exclude_stock_adjustments(
        string $type,
        string $regularRemarks,
        string $adjustmentRemarks
    ): void {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);
        $product = Product::factory()->create();

        StockTransaction::create([
            'product_id' => $product->id,
            'user_id' => $admin->id,
            'type' => $type,
            'quantity' => 3,
            'remarks' => $regularRemarks,
        ]);
        StockTransaction::create([
            'product_id' => $product->id,
            'user_id' => $admin->id,
            'type' => $type,
            'quantity' => 1,
            'remarks' => $adjustmentRemarks,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('stock-transactions.index', ['type' => $type]));

        $response->assertOk()
            ->assertSeeText($regularRemarks)
            ->assertDontSeeText($adjustmentRemarks);
    }

    public function test_index_filters_stock_adjustment_transactions(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);
        $product = Product::factory()->create();

        StockTransaction::create([
            'product_id' => $product->id,
            'user_id' => $admin->id,
            'type' => 'in',
            'quantity' => 3,
            'remarks' => 'Stock adjustment #12: Physical count',
        ]);
        StockTransaction::create([
            'product_id' => $product->id,
            'user_id' => $admin->id,
            'type' => 'out',
            'quantity' => 1,
            'remarks' => 'Stock adjustment #13: Correction',
        ]);
        StockTransaction::create([
            'product_id' => $product->id,
            'user_id' => $admin->id,
            'type' => 'in',
            'quantity' => 2,
            'remarks' => 'Regular restock',
        ]);
        StockTransaction::create([
            'product_id' => $product->id,
            'user_id' => $admin->id,
            'type' => 'out',
            'quantity' => 1,
            'remarks' => 'Issued to Operations',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('stock-transactions.index', ['type' => 'adjusted']));

        $response->assertOk()
            ->assertSee('value="adjusted" selected', false)
            ->assertSeeText('Movement: Stock adjusted')
            ->assertSee('<span class="hidden sm:inline">Adjusted</span>', false)
            ->assertSeeText('Stock adjustment #12: Physical count')
            ->assertSeeText('Stock adjustment #13: Correction')
            ->assertDontSeeText('Regular restock')
            ->assertDontSeeText('Issued to Operations');
    }

    public function test_index_displays_generic_remarks_for_stock_in_without_remarks(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);
        $product = Product::factory()->create();

        StockTransaction::create([
            'product_id' => $product->id,
            'user_id' => $admin->id,
            'type' => 'in',
            'quantity' => 3,
            'remarks' => null,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('stock-transactions.index'));

        $response->assertOk()
            ->assertSeeText('Stock received')
            ->assertSee('title="Stock received"', false);
    }
}
