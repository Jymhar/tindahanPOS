<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'name',
        'barcode',
        'cost_price',
        'selling_price',
        'stock_quantity',
        'low_stock_threshold',
        'unit',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'cost_price' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'stock_quantity' => 'integer',
            'low_stock_threshold' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Products that are running low: at least 1 left, but at or below the
     * product's own alert number.
     */
    public function scopeLowStock(Builder $query): Builder
    {
        return $query->where('stock_quantity', '>', 0)
            ->whereColumn('stock_quantity', '<=', 'low_stock_threshold');
    }

    /**
     * Products with nothing left.
     */
    public function scopeOutOfStock(Builder $query): Builder
    {
        return $query->where('stock_quantity', '<=', 0);
    }

    /**
     * 'out' (nothing left), 'low' (at or below the alert number) or 'ok'.
     */
    protected function stockStatus(): Attribute
    {
        return Attribute::get(function (): string {
            if ($this->stock_quantity <= 0) {
                return 'out';
            }

            if ($this->stock_quantity <= $this->low_stock_threshold) {
                return 'low';
            }

            return 'ok';
        });
    }
}
