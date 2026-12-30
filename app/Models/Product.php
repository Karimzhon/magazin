<?php

namespace App\Models;

use App\Enums\ProductCondition;
use App\Support\SearchText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'category_id',
        'brand_id',
        'name',
        'barcode',
        'purchase_price',
        'sale_price',
        'min_stock',
        'memory',
        'condition',
    ];

    protected $attributes = [
        'condition' => 'new',
        'stock' => 0,
    ];

    protected $casts = [
        'purchase_price' => 'integer',
        'sale_price' => 'integer',
        'stock' => 'integer',
        'min_stock' => 'integer',
        'condition' => ProductCondition::class,
    ];

    protected static function booted(): void
    {
        static::saving(function (Product $product) {
            $product->search_name = SearchText::normalize("{$product->name} {$product->memory}");
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function relatedProducts(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'related_products', 'product_id', 'related_id')
            ->orderBy('search_name');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function scopeSearch(Builder $query, ?string $text): void
    {
        if (blank($text)) {
            return;
        }

        $query->where(function (Builder $query) use ($text) {
            $query
                ->where(fn (Builder $query) => SearchText::whereWords($query, 'search_name', $text))
                ->orWhereRaw("barcode like ? escape '!'", [SearchText::likePattern(trim($text))]);
        });
    }

    public function scopeLowStock(Builder $query): void
    {
        $query->whereColumn('stock', '<=', 'min_stock');
    }
}
