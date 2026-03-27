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

final class ModelRelationshipTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_has_many_variants(): void
    {
        $product = Product::factory()
            ->has(Variant::factory()->count(2))
            ->create();

        $this->assertCount(2, $product->variants);
        $this->assertInstanceOf(Variant::class, $product->variants->first());
    }

    public function test_variant_belongs_to_product(): void
    {
        $product = Product::factory()->create();
        $variant = Variant::factory()->for($product)->create();

        $this->assertTrue($variant->product->is($product));
    }

    public function test_purchase_order_has_many_items(): void
    {
        $purchaseOrder = PurchaseOrder::factory()->create();
        PurchaseOrderItem::factory()->count(2)->for($purchaseOrder)->create();

        $this->assertCount(2, $purchaseOrder->purchaseOrderItems);
        $this->assertInstanceOf(PurchaseOrderItem::class, $purchaseOrder->purchaseOrderItems->first());
    }

    public function test_purchase_order_item_belongs_to_purchase_order(): void
    {
        $purchaseOrder = PurchaseOrder::factory()->create();
        $purchaseOrderItem = PurchaseOrderItem::factory()->for($purchaseOrder)->create();

        $this->assertTrue($purchaseOrderItem->purchaseOrder->is($purchaseOrder));
    }

    public function test_purchase_order_item_belongs_to_variant(): void
    {
        $variant = Variant::factory()->create();
        $purchaseOrderItem = PurchaseOrderItem::factory()->for($variant)->create();

        $this->assertTrue($purchaseOrderItem->variant->is($variant));
    }

    public function test_import_belongs_to_purchase_order(): void
    {
        $purchaseOrder = PurchaseOrder::factory()->create();
        $import = Import::factory()->for($purchaseOrder)->create();

        $this->assertTrue($import->purchaseOrder->is($purchaseOrder));
    }

    public function test_variant_has_many_costs(): void
    {
        $variant = Variant::factory()->create();
        Cost::factory()->count(2)->for($variant)->create();

        $this->assertCount(2, $variant->costs);
        $this->assertInstanceOf(Cost::class, $variant->costs->first());
    }

    public function test_variant_has_many_prices(): void
    {
        $variant = Variant::factory()->create();
        Price::factory()->count(2)->for($variant)->create();

        $this->assertCount(2, $variant->prices);
        $this->assertInstanceOf(Price::class, $variant->prices->first());
    }
}
