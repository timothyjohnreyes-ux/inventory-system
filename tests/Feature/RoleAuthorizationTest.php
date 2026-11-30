<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockAdjustment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_viewer_cannot_create_stock_transactions_or_adjustments(): void
    {
        $viewer = User::factory()->create(['role' => User::ROLE_VIEWER, 'is_active' => true]);
        $product = Product::factory()->create();

        $this->actingAs($viewer)
            ->post(route('stock-transactions.store'), [
                'product_id' => $product->id,
                'type' => 'in',
                'quantity' => 1,
            ])->assertForbidden();

        $this->post(route('stock-adjustments.store'), [
            'product_id' => $product->id,
            'reason' => 'Physical Count',
            'counted_quantity' => 1,
        ])->assertForbidden();
    }

    public function test_staff_cannot_access_admin_routes(): void
    {
        $staff = User::factory()->create(['role' => User::ROLE_STAFF, 'is_active' => true]);
        $category = Category::factory()->create();
        $product = Product::factory()->create();
        $adjustment = StockAdjustment::create([
            'product_id' => $product->id,
            'old_quantity' => 10,
            'new_quantity' => 9,
            'held_quantity' => 1,
            'reason' => 'Physical Count',
            'status' => StockAdjustment::STATUS_PENDING,
            'created_by' => $staff->id,
            'submitted_at' => now(),
        ]);

        $this->actingAs($staff)
            ->get(route('products.create'))->assertForbidden();
        $this->get(route('categories.create'))->assertForbidden();
        $this->get(route('users.index'))->assertForbidden();
        $this->get(route('activity-logs.index'))->assertForbidden();
        $this->post(route('products.store'), [
            'name' => 'New Product',
            'category_id' => $category->id,
            'quantity' => 1,
            'reorder_level' => 0,
            'price' => '1.00',
        ])->assertForbidden();
        $this->post(route('categories.store'), ['name' => 'New Category'])
            ->assertForbidden();
        $this->patch(route('stock-adjustments.approve', $adjustment))
            ->assertForbidden();
        $this->patch(route('stock-adjustments.reject', $adjustment), [
            'review_notes' => 'Rejected',
        ])->assertForbidden();
    }

    public function test_admin_can_access_admin_pages_and_actions(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $creator = User::factory()->create(['role' => User::ROLE_STAFF, 'is_active' => true]);
        $category = Category::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'quantity' => 10,
        ]);
        $approvedAdjustment = $this->pendingAdjustment($product, $creator, 9);
        $rejectedAdjustment = $this->pendingAdjustment($product, $creator, 8);

        $this->actingAs($admin)
            ->get(route('products.create'))->assertOk();
        $this->get(route('categories.create'))->assertOk();
        $this->get(route('users.index'))->assertOk();
        $this->get(route('activity-logs.index'))->assertOk();
        $this->post(route('products.store'), [
            'name' => 'New Product',
            'category_id' => $category->id,
            'quantity' => 1,
            'reorder_level' => 0,
            'price' => '1.00',
        ])->assertRedirect(route('products.index'));
        $this->post(route('categories.store'), ['name' => 'New Category'])
            ->assertRedirect(route('categories.index'));
        $this->patch(route('stock-adjustments.approve', $approvedAdjustment), [
            'review_notes' => 'Approved',
        ])->assertRedirect();
        $this->patch(route('stock-adjustments.reject', $rejectedAdjustment), [
            'review_notes' => 'Rejected',
        ])->assertRedirect();
    }

    private function pendingAdjustment(Product $product, User $creator, int $newQuantity): StockAdjustment
    {
        return StockAdjustment::create([
            'product_id' => $product->id,
            'old_quantity' => 10,
            'new_quantity' => $newQuantity,
            'held_quantity' => 10 - $newQuantity,
            'reason' => 'Physical Count',
            'status' => StockAdjustment::STATUS_PENDING,
            'created_by' => $creator->id,
            'submitted_at' => now(),
        ]);
    }
}
