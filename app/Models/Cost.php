<?php

namespace App\Models;

use Database\Factories\CostFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Cost extends Model
{
    /** @use HasFactory<CostFactory> */
    use HasFactory;

    public $timestamps = false;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'variant_id',
        'base_cost',
        'import_cost',
        'packaging_cost',
        'total_cost',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'base_cost' => 'decimal:6',
            'import_cost' => 'decimal:6',
            'packaging_cost' => 'decimal:6',
            'total_cost' => 'decimal:6',
            'created_at' => 'datetime',
        ];
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(Variant::class);
    }
}
