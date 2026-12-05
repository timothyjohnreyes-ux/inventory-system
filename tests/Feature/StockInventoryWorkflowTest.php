<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\StockAdjustment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockInventoryWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_stock_out_cannot_exceed_available_stock_after_a_pending_reduction(): void
    {
        $staff = User::factory()->create(['role' => User::ROLE_STAFF, 'is_active' => true]);
        $product = Product::factory()->create(['quantity' => 10]);
        $this->createPendingAdjustment($product, $staff, 4);

        $this->actingAs($staff)->post(route('stock-transactions.store'), [
            'product_id' => $product->id,
            'type' => 'out',
            'quantity' => 5,
        ])->assertSessionHasErrors([
            'quantity' => 'Insufficient available stock. Available quantity: 4',
        ]);

        $this->assertSame(10, $product->fresh()->quantity);
        $this->assertDatabaseCount('stock_transactions', 0);
    }

    public function test_stock_in_is_blocked_for_an_archived_product(): void
    {
        $staff = User::factory()->create(['role' => User::ROLE_STAFF, 'is_active' => true]);
        $product = Product::factory()->create(['quantity' => 5, 'is_active' => false]);

        $this->actingAs($staff)->post(route('stock-transactions.store'), [
            'product_id' => $product->id,
            'type' => 'in',
            'quantity' => 3,
        ])->assertSessionHasErrors('quantity');

        $this->assertSame(5, $product->fresh()->quantity);
        $this->assertDatabaseCount('stock_transactions', 0);
    }

    public function test_submitting_an_adjustment_creates_a_pending_request_with_held_quantity(): void
    {
        $staff = User::factory()->create(['role' => User::ROLE_STAFF, 'is_active' => true]);
        $product = Product::factory()->create(['quantity' => 10]);

        $this->actingAs($staff)->post(route('stock-adjustments.store'), [
            'product_id' => $product->id,
            'reason' => 'Physical Count',
            'counted_quantity' => 7,
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('stock_adjustments', [
            'product_id' => $product->id,
            'old_quantity' => 10,
            'new_quantity' => 7,
            'held_quantity' => 3,
            'status' => StockAdjustment::STATUS_PENDING,
            'created_by' => $staff->id,
        ]);
        $this->assertSame(7, $product->fresh()->getAvailableStock());
    }

    public function test_second_pending_adjustment_for_the_same_product_is_rejected(): void
    {
        $staff = User::factory()->create(['role' => User::ROLE_STAFF, 'is_active' => true]);
        $product = Product::factory()->create(['quantity' => 10]);
        $this->createPendingAdjustment($product, $staff, 7);

        $this->actingAs($staff)->post(route('stock-adjustments.store'), [
            'product_id' => $product->id,
            'reason' => 'Physical Count',
            'counted_quantity' => 6,
        ])->assertSessionHasErrors('product_id');

        $this->assertDatabaseCount('stock_adjustments', 1);
    }

    public function test_approval_applies_quantity_creates_a_transaction_and_cannot_be_repeated(): void
    {
        $staff = User::factory()->create(['role' => User::ROLE_STAFF, 'is_active' => true]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $product = Product::factory()->create(['quantity' => 10]);
        $adjustment = $this->createPendingAdjustment($product, $staff, 7);

        $this->actingAs($admin)->patch(route('stock-adjustments.approve', $adjustment), [
            'review_notes' => 'Count verified',
        ])->assertSessionHas('success');

        $this->assertSame(7, $product->fresh()->quantity);
        $this->assertDatabaseHas('stock_adjustments', [
            'id' => $adjustment->id,
            'status' => StockAdjustment::STATUS_APPROVED,
            'reviewed_by' => $admin->id,
        ]);
        $this->assertDatabaseHas('stock_transactions', [
            'product_id' => $product->id,
            'user_id' => $admin->id,
            'type' => 'out',
            'quantity' => 3,
        ]);

        $this->patch(route('stock-adjustments.approve', $adjustment))
            ->assertSessionHasErrors('adjustment');
    }

    public function test_admin_cannot_approve_their_own_adjustment(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $product = Product::factory()->create(['quantity' => 10]);
        $adjustment = $this->createPendingAdjustment($product, $admin, 7);

        $this->actingAs($admin)
            ->from(route('stock-adjustments.index'))
            ->followingRedirects()
            ->patch(route('stock-adjustments.approve', $adjustment))
            ->assertOk()
            ->assertSeeText('You cannot approve your own adjustment request.')
            ->assertSee('aria-label="Cancel and dismiss error message"', false);
    }

    public function test_admin_can_reject_their_own_adjustment(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $product = Product::factory()->create(['quantity' => 10]);
        $adjustment = $this->createPendingAdjustment($product, $admin, 7);

        $this->actingAs($admin)
            ->patch(route('stock-adjustments.reject', $adjustment), [
                'review_notes' => 'Rejected after review',
            ])->assertSessionHas('success');

        $this->assertDatabaseHas('stock_adjustments', [
            'id' => $adjustment->id,
            'status' => StockAdjustment::STATUS_REJECTED,
            'review_notes' => 'Rejected after review',
        ]);
    }

    public function test_reject_requires_review_notes(): void
    {
        $staff = User::factory()->create(['role' => User::ROLE_STAFF, 'is_active' => true]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $product = Product::factory()->create(['quantity' => 10]);
        $adjustment = $this->createPendingAdjustment($product, $staff, 7);

        $this->actingAs($admin)
            ->patch(route('stock-adjustments.reject', $adjustment))
            ->assertSessionHasErrors('review_notes');

        $this->assertDatabaseHas('stock_adjustments', [
            'id' => $adjustment->id,
            'status' => StockAdjustment::STATUS_PENDING,
        ]);
    }

    private function createPendingAdjustment(Product $product, User $creator, int $newQuantity): StockAdjustment
    {
        return StockAdjustment::create([
            'product_id' => $product->id,
            'old_quantity' => $product->quantity,
            'new_quantity' => $newQuantity,
            'held_quantity' => $product->quantity - $newQuantity,
            'reason' => 'Physical Count',
            'status' => StockAdjustment::STATUS_PENDING,
            'created_by' => $creator->id,
            'submitted_at' => now(),
        ]);
    }
}
