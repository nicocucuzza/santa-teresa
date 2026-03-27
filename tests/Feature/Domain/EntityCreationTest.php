<?php

namespace Tests\Feature\Domain;

use App\Models\Cost;
use App\Models\Import;
use App\Models\Price;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Variant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class EntityCreationTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_product(): void
    {
        $product = Product::factory()->create();

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => $product->name,
        ]);
    }

    public function test_it_creates_a_variant(): void
    {
        $variant = Variant::factory()->create();

        $this->assertDatabaseHas('variants', [
            'id' => $variant->id,
            'product_id' => $variant->product_id,
            'sku' => $variant->sku,
        ]);
    }

    public function test_it_creates_a_purchase_order(): void
    {
        $purchaseOrder = PurchaseOrder::factory()->create();

        $this->assertDatabaseHas('purchase_orders', [
            'id' => $purchaseOrder->id,
            'supplier' => $purchaseOrder->supplier,
            'currency' => $purchaseOrder->currency,
        ]);
    }

    public function test_it_creates_a_purchase_order_item(): void
    {
        $purchaseOrderItem = PurchaseOrderItem::factory()->create();

        $this->assertDatabaseHas('purchase_order_items', [
            'id' => $purchaseOrderItem->id,
            'purchase_order_id' => $purchaseOrderItem->purchase_order_id,
            'variant_id' => $purchaseOrderItem->variant_id,
        ]);
    }

    public function test_it_creates_an_import(): void
    {
        $import = Import::factory()->create();

        $this->assertDatabaseHas('imports', [
            'id' => $import->id,
            'purchase_order_id' => $import->purchase_order_id,
            'total' => $import->total,
        ]);
    }

    public function test_it_creates_a_cost_record(): void
    {
        $cost = Cost::factory()->create();

        $this->assertDatabaseHas('costs', [
            'id' => $cost->id,
            'variant_id' => $cost->variant_id,
            'total_cost' => $cost->total_cost,
        ]);
    }

    public function test_it_creates_a_price_record(): void
    {
        $price = Price::factory()->create();

        $this->assertDatabaseHas('prices', [
            'id' => $price->id,
            'variant_id' => $price->variant_id,
            'price' => $price->price,
        ]);
    }
}
