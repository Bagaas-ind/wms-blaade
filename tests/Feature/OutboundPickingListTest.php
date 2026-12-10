<?php

namespace Tests\Feature;

use App\Models\Bin;
use App\Models\Category;
use App\Models\OutboundRequest;
use App\Models\OutboundRequestItem;
use App\Models\Product;
use App\Models\Rack;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OutboundPickingListTest extends TestCase
{
    use RefreshDatabase;

    public function test_picking_list_allocates_requested_quantity_across_available_bins(): void
    {
        $user = User::factory()->create();
        $warehouse = Warehouse::create(['name' => 'Gudang Utama']);
        $zone = Zone::create(['warehouse_id' => $warehouse->id, 'name' => 'Zona A']);
        $rack = Rack::create(['zone_id' => $zone->id, 'name' => 'Rak A-01', 'sequence' => 1]);

        $firstBin = Bin::create(['rack_id' => $rack->id, 'code' => 'A-01-01', 'capacity' => 20]);
        $secondBin = Bin::create(['rack_id' => $rack->id, 'code' => 'A-01-02', 'capacity' => 20]);

        $category = Category::create(['name' => 'Komponen']);
        $product = Product::create([
            'category_id' => $category->id,
            'sku' => 'PART-001',
            'name' => 'Komponen Uji',
            'stock' => 10,
            'min_stock' => 2,
            'price' => 1000,
        ]);

        $product->bins()->attach($firstBin->id, ['quantity' => 3]);
        $product->bins()->attach($secondBin->id, ['quantity' => 7]);

        $outbound = OutboundRequest::create([
            'reference' => 'OUT-TEST-001',
            'status' => 'draft',
            'requested_by' => $user->id,
        ]);

        OutboundRequestItem::create([
            'outbound_request_id' => $outbound->id,
            'product_id' => $product->id,
            'quantity' => 5,
        ]);

        $response = $this->actingAs($user)
            ->getJson("/api/outbound/{$outbound->id}/picking-list");

        $response->assertOk()
            ->assertJsonPath('reference', 'OUT-TEST-001')
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.bin_code', 'A-01-01')
            ->assertJsonPath('data.0.quantity', 3)
            ->assertJsonPath('data.1.bin_code', 'A-01-02')
            ->assertJsonPath('data.1.quantity', 2);
    }

    public function test_picking_list_reports_shortage_instead_of_returning_partial_plan(): void
    {
        $user = User::factory()->create();
        $warehouse = Warehouse::create(['name' => 'Gudang Utama']);
        $zone = Zone::create(['warehouse_id' => $warehouse->id, 'name' => 'Zona A']);
        $rack = Rack::create(['zone_id' => $zone->id, 'name' => 'Rak A-01']);
        $bin = Bin::create(['rack_id' => $rack->id, 'code' => 'A-01-01', 'capacity' => 20]);
        $category = Category::create(['name' => 'Komponen']);
        $product = Product::create([
            'category_id' => $category->id,
            'sku' => 'PART-002',
            'name' => 'Komponen Terbatas',
            'stock' => 10,
            'min_stock' => 2,
            'price' => 1000,
        ]);
        $product->bins()->attach($bin->id, ['quantity' => 2]);

        $outbound = OutboundRequest::create([
            'reference' => 'OUT-TEST-002',
            'status' => 'draft',
            'requested_by' => $user->id,
        ]);
        OutboundRequestItem::create([
            'outbound_request_id' => $outbound->id,
            'product_id' => $product->id,
            'quantity' => 5,
        ]);

        $this->actingAs($user)
            ->getJson("/api/outbound/{$outbound->id}/picking-list")
            ->assertUnprocessable()
            ->assertJsonPath('unavailable.0.shortage', 3);
    }

    public function test_guest_cannot_read_picking_lists(): void
    {
        $this->getJson('/api/outbound/1/picking-list')->assertUnauthorized();
    }
}
