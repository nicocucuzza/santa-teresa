<?php

namespace Tests\Feature\Domain;

use App\Models\Cost;
use App\Models\Price;
use App\Models\Variant;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class VersionedRecordsTest extends TestCase
{
    use RefreshDatabase;

    public function test_cost_records_cannot_be_updated_once_created(): void
    {
        $cost = Cost::factory()->create([
            'total_cost' => '100.00',
        ]);

        try {
            $cost->update([
                'total_cost' => '125.00',
            ]);

            $this->fail('Cost records should be immutable.');
        } catch (QueryException) {
            $this->assertDatabaseHas('costs', [
                'id' => $cost->id,
                'total_cost' => '100.00',
            ]);
        }
    }

    public function test_price_records_support_multiple_historical_entries_for_the_same_variant(): void
    {
        $variant = Variant::factory()->create();

        Price::factory()->for($variant)->create([
            'price' => '100.00',
        ]);

        Price::factory()->for($variant)->create([
            'price' => '120.00',
        ]);

        $this->assertCount(2, $variant->fresh()->prices);
    }
}
