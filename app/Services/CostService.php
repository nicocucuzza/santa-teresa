<?php

namespace App\Services;

use App\Models\Cost;
use App\Models\Import;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class CostService
{
    private const CALCULATION_SCALE = 12;

    private const STORAGE_SCALE = 6;

    public function calculate(PurchaseOrder $purchaseOrder, Import $import, string $packagingCostPerUnit): Collection
    {
        $items = $purchaseOrder->purchaseOrderItems()
            ->orderBy('id')
            ->get();

        if ($items->isEmpty()) {
            return collect();
        }

        $totalOrderValue = $items->reduce(
            fn (string $carry, PurchaseOrderItem $item): string => $this->add(
                $carry,
                $this->multiply($this->asDecimal($item->unit_price), (string) $item->quantity),
            ),
            '0',
        );

        if (bccomp($totalOrderValue, '0', self::CALCULATION_SCALE) === 0) {
            throw new InvalidArgumentException('Purchase order total value must be greater than zero.');
        }

        $packagingCost = $this->asDecimal($packagingCostPerUnit);
        $importTotal = $this->asDecimal($import->total);

        return DB::transaction(function () use ($items, $totalOrderValue, $packagingCost, $importTotal): Collection {
            return $items->map(function (PurchaseOrderItem $item) use ($totalOrderValue, $packagingCost, $importTotal): Cost {
                $unitPrice = $this->asDecimal($item->unit_price);
                $itemTotal = $this->multiply($unitPrice, (string) $item->quantity);
                $ratio = $this->divide($itemTotal, $totalOrderValue);
                $allocatedImportCost = $this->multiply($importTotal, $ratio);
                $unitImportCost = $this->divide($allocatedImportCost, (string) $item->quantity);
                $totalUnitCost = $this->add(
                    $this->add($unitPrice, $unitImportCost),
                    $packagingCost,
                );

                return Cost::query()->create([
                    'variant_id' => $item->variant_id,
                    'base_cost' => $this->roundForStorage($unitPrice),
                    'import_cost' => $this->roundForStorage($unitImportCost),
                    'packaging_cost' => $this->roundForStorage($packagingCost),
                    'total_cost' => $this->roundForStorage($totalUnitCost),
                ]);
            });
        });
    }

    private function add(string $left, string $right): string
    {
        return bcadd($left, $right, self::CALCULATION_SCALE);
    }

    private function multiply(string $left, string $right): string
    {
        return bcmul($left, $right, self::CALCULATION_SCALE);
    }

    private function divide(string $left, string $right): string
    {
        return bcdiv($left, $right, self::CALCULATION_SCALE);
    }

    private function roundForStorage(string $value): string
    {
        $adjustment = '0.'.str_repeat('0', self::STORAGE_SCALE).'5';

        if (bccomp($value, '0', self::CALCULATION_SCALE) < 0) {
            return bcsub($value, $adjustment, self::STORAGE_SCALE);
        }

        return bcadd($value, $adjustment, self::STORAGE_SCALE);
    }

    private function asDecimal(string|int|float $value): string
    {
        return (string) $value;
    }
}
