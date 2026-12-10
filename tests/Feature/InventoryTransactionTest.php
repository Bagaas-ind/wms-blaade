<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryTransactionTest extends TestCase
{
    use RefreshDatabase;

    private function createProduct(int $stock = 10): Product
    {
        $category = Category::create(['name' => 'Bahan Baku']);

        return Product::create([
            'category_id' => $category->id,
            'sku' => 'SKU-' . fake()->unique()->numerify('#####'),
            'name' => 'Produk Uji',
            'stock' => $stock,
            'min_stock' => 2,
            'price' => 12500,
        ]);
    }

    public function test_inbound_transaction_increases_stock_and_creates_ledger_record(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct();

        $response = $this->actingAs($user)->post(route('transactions.store'), [
            'product_id' => $product->id,
            'type' => 'in',
            'quantity' => 5,
            'date' => now()->toDateString(),
            'note' => 'Penerimaan supplier',
        ]);

        $response->assertRedirect(route('transactions.index'));
        $this->assertSame(15, $product->fresh()->stock);
        $this->assertDatabaseHas('transactions', [
            'product_id' => $product->id,
            'user_id' => $user->id,
            'type' => 'in',
            'quantity' => 5,
            'note' => 'Penerimaan supplier',
        ]);
    }

    public function test_outbound_transaction_decreases_stock_atomically(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct(10);

        $response = $this->actingAs($user)->post(route('transactions.store'), [
            'product_id' => $product->id,
            'type' => 'out',
            'quantity' => 4,
            'date' => now()->toDateString(),
        ]);

        $response->assertRedirect(route('transactions.index'));
        $this->assertSame(6, $product->fresh()->stock);
        $this->assertDatabaseHas('transactions', [
            'product_id' => $product->id,
            'type' => 'out',
            'quantity' => 4,
        ]);
    }

    public function test_outbound_transaction_cannot_make_stock_negative(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct(3);

        $response = $this->actingAs($user)
            ->from(route('transactions.create'))
            ->post(route('transactions.store'), [
                'product_id' => $product->id,
                'type' => 'out',
                'quantity' => 4,
                'date' => now()->toDateString(),
            ]);

        $response->assertSessionHasErrors('quantity');
        $this->assertSame(3, $product->fresh()->stock);
        $this->assertSame(0, Transaction::where('product_id', $product->id)->count());
    }

    public function test_guest_cannot_create_stock_transactions(): void
    {
        $product = $this->createProduct();

        $this->post(route('transactions.store'), [
            'product_id' => $product->id,
            'type' => 'in',
            'quantity' => 1,
            'date' => now()->toDateString(),
        ])->assertRedirect(route('login'));

        $this->assertSame(10, $product->fresh()->stock);
        $this->assertDatabaseCount('transactions', 0);
    }
}
