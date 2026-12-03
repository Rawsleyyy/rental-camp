<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DamageReport extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'damaged_quantity' => 'integer',
            'stock_deducted' => 'boolean',
            'penalty_fee' => 'decimal:2',
            'is_paid' => 'boolean',
            'paid_at' => 'datetime',
        ];
    }

    public function getConditionLabelAttribute(): string
    {
        return match ($this->condition) {
            'rusak_berat' => 'Rusak Berat',
            'hilang' => 'Hilang',
            default => 'Rusak Ringan',
        };
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
