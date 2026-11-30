<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_rejects_a_name_longer_than_255_characters(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $category = Category::factory()->create();

        $this->actingAs($admin)->post(route('products.store'), [
            'name' => str_repeat('a', 256),
            'category_id' => $category->id,
            'quantity' => 1,
            'reorder_level' => 0,
            'price' => '1.00',
        ])->assertSessionHasErrors('name');

        $this->assertDatabaseCount('products', 0);
    }

    public function test_update_rejects_a_name_longer_than_255_characters(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'is_active' => true]);
        $product = Product::factory()->create();

        $this->actingAs($admin)->put(route('products.update', $product), [
            'name' => str_repeat('a', 256),
            'category_id' => $product->category_id,
            'reorder_level' => 0,
            'price' => '1.00',
        ])->assertSessionHasErrors('name');

        $this->assertSame($product->name, $product->fresh()->name);
    }
}
