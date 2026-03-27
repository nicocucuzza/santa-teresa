<?php

namespace Tests\Unit\Services;

use App\Models\Cost;
use App\Models\Import;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Variant;
use App\Services\CostService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class CostServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_allocates_import_costs_proportionally_by_item_value(): void
    {
        $purchaseOrder = PurchaseOrder::factory()->create();
        $firstVariant = Variant::factory()->create();
        $secondVariant = Variant::factory()->create();

        PurchaseOrderItem::factory()->for($purchaseOrder)->for($firstVariant)->create([
            'quantity' => 2,
            'unit_price' => '10.00',
        ]);

        PurchaseOrderItem::factory()->for($purchaseOrder)->for($secondVariant)->create([
            'quantity' => 1,
            'unit_price' => '30.00',
        ]);

        $import = Import::factory()->for($purchaseOrder)->create([
            'taxes' => '15.00',
            'courier' => '10.00',
            'other_costs' => '0.00',
            'total' => '25.00',
        ]);

        $costs = (new CostService())->calculate($purchaseOrder, $import, '1.50')->keyBy('variant_id');

        $this->assertCount(2, $costs);
        $this->assertSame('10.000000', $costs[$firstVariant->id]->base_cost);
        $this->assertSame('5.000000', $costs[$firstVariant->id]->import_cost);
        $this->assertSame('1.500000', $costs[$firstVariant->id]->packaging_cost);
        $this->assertSame('16.500000', $costs[$firstVariant->id]->total_cost);
        $this->assertSame('30.000000', $costs[$secondVariant->id]->base_cost);
        $this->assertSame('15.000000', $costs[$secondVariant->id]->import_cost);
        $this->assertSame('46.500000', $costs[$secondVariant->id]->total_cost);
    }

    public function test_it_preserves_total_allocated_import_cost_for_multiple_items(): void
    {
        $purchaseOrder = PurchaseOrder::factory()->create();
        $firstVariant = Variant::factory()->create();
        $secondVariant = Variant::factory()->create();

        PurchaseOrderItem::factory()->for($purchaseOrder)->for($firstVariant)->create([
            'quantity' => 3,
            'unit_price' => '10.00',
        ]);

        PurchaseOrderItem::factory()->for($purchaseOrder)->for($secondVariant)->create([
            'quantity' => 1,
            'unit_price' => '20.00',
        ]);

        $import = Import::factory()->for($purchaseOrder)->create([
            'taxes' => '4.20',
            'courier' => '2.80',
            'other_costs' => '0.00',
            'total' => '7.00',
        ]);

        $costs = (new CostService())->calculate($purchaseOrder, $import, '0.50')->keyBy('variant_id');

        $allocatedImportTotal = bcadd(
            bcmul($costs[$firstVariant->id]->import_cost, '3', 6),
            bcmul($costs[$secondVariant->id]->import_cost, '1', 6),
            6,
        );

        $this->assertSame('7.000000', $allocatedImportTotal);
    }

    public function test_it_handles_the_single_item_case(): void
    {
        $purchaseOrder = PurchaseOrder::factory()->create();
        $variant = Variant::factory()->create();

        PurchaseOrderItem::factory()->for($purchaseOrder)->for($variant)->create([
            'quantity' => 4,
            'unit_price' => '12.34',
        ]);

        $import = Import::factory()->for($purchaseOrder)->create([
            'taxes' => '8.00',
            'courier' => '0.00',
            'other_costs' => '0.00',
            'total' => '8.00',
        ]);

        $cost = (new CostService())->calculate($purchaseOrder, $import, '0.75')->sole();

        $this->assertSame('12.340000', $cost->base_cost);
        $this->assertSame('2.000000', $cost->import_cost);
        $this->assertSame('0.750000', $cost->packaging_cost);
        $this->assertSame('15.090000', $cost->total_cost);
    }

    public function test_it_keeps_repeating_decimal_allocations_consistent_until_final_persistence(): void
    {
        $purchaseOrder = PurchaseOrder::factory()->create();
        $firstVariant = Variant::factory()->create();
        $secondVariant = Variant::factory()->create();

        PurchaseOrderItem::factory()->for($purchaseOrder)->for($firstVariant)->create([
            'quantity' => 3,
            'unit_price' => '10.00',
        ]);

        PurchaseOrderItem::factory()->for($purchaseOrder)->for($secondVariant)->create([
            'quantity' => 2,
            'unit_price' => '20.00',
        ]);

        $import = Import::factory()->for($purchaseOrder)->create([
            'taxes' => '17.00',
            'courier' => '0.00',
            'other_costs' => '0.00',
            'total' => '17.00',
        ]);

        $costs = (new CostService())->calculate($purchaseOrder, $import, '0.33')->keyBy('variant_id');

        $this->assertSame('2.428571', $costs[$firstVariant->id]->import_cost);
        $this->assertSame('12.758571', $costs[$firstVariant->id]->total_cost);
        $this->assertSame('4.857143', $costs[$secondVariant->id]->import_cost);
        $this->assertSame('25.187143', $costs[$secondVariant->id]->total_cost);
    }

    public function test_it_always_creates_new_cost_snapshots_without_updating_existing_ones(): void
    {
        $purchaseOrder = PurchaseOrder::factory()->create();
        $variant = Variant::factory()->create();

        $existingCost = Cost::factory()->for($variant)->create([
            'base_cost' => '9.000000',
            'import_cost' => '1.000000',
            'packaging_cost' => '0.500000',
            'total_cost' => '10.500000',
        ]);

        PurchaseOrderItem::factory()->for($purchaseOrder)->for($variant)->create([
            'quantity' => 2,
            'unit_price' => '15.00',
        ]);

        $import = Import::factory()->for($purchaseOrder)->create([
            'taxes' => '6.00',
            'courier' => '0.00',
            'other_costs' => '0.00',
            'total' => '6.00',
        ]);

        $createdCosts = (new CostService())->calculate($purchaseOrder, $import, '0.80');

        $this->assertCount(1, $createdCosts);
        $this->assertDatabaseHas('costs', [
            'id' => $existingCost->id,
            'total_cost' => '10.50',
        ]);
        $this->assertSame(2, Cost::query()->where('variant_id', $variant->id)->count());
        $this->assertSame('18.800000', $createdCosts->sole()->total_cost);
    }
}
