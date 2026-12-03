<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Item extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_package' => 'boolean',
            'total_stock' => 'integer',
            'daily_rate' => 'integer',
        ];
    }

    protected function stock(): Attribute
    {
        return Attribute::get(fn (): int => (int) $this->total_stock);
    }

    protected function pricePerDay(): Attribute
    {
        return Attribute::get(fn (): int => (int) $this->daily_rate);
    }

    protected function image(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->image_path);
    }

    /**
     * Structured list of included gear items for package items.
     *
     * @return array<int, string>
     */
    public function getPackageItemsListAttribute(): array
    {
        if (filled($this->package_contents)) {
            $lines = preg_split('/\r\n|\r|\n/', (string) $this->package_contents) ?: [];

            return collect($lines)
                ->map(fn (string $line) => trim((string) preg_replace('/^[\s\-\*\x{2022}]+/u', '', $line)))
                ->filter(fn (string $line) => $line !== '')
                ->values()
                ->all();
        }

        if ($this->is_package && filled($this->description) && str_contains((string) $this->description, ':')) {
            $afterColon = trim((string) substr((string) $this->description, strpos((string) $this->description, ':') + 1));
            $afterColon = rtrim($afterColon, '.');
            $parts = preg_split('/\s*(?:,|(?:\bdan\b)|(?:\bplus\b))\s*/i', $afterColon) ?: [];

            return collect($parts)
                ->map(fn (string $part) => trim($part))
                ->filter(fn (string $part) => $part !== '')
                ->values()
                ->all();
        }

        return [];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function bookingItems(): HasMany
    {
        return $this->hasMany(BookingItem::class);
    }

    public function carts(): HasMany
    {
        return $this->hasMany(Cart::class);
    }

    public function damageReports(): HasMany
    {
        return $this->hasMany(DamageReport::class);
    }
}
