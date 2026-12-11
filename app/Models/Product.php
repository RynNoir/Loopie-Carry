<?php

namespace App\Models;

use App\Enums\ProductType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'description',
        'care_info',
        'caption_medsos',
        'base_price',
        'type',
        'stock',
        'estimate_days_min',
        'estimate_days_max',
        'weight_gram',
        'length_cm',
        'width_cm',
        'height_cm',
        'is_active',
        'is_featured',
    ];

    protected function casts(): array
    {
        return [
            'type' => ProductType::class,
            'base_price' => 'integer',
            'stock' => 'integer',
            'weight_gram' => 'integer',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort');
    }

    public function options(): HasMany
    {
        return $this->hasMany(ProductOption::class)->orderBy('sort');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function reviewSummary(): HasOne
    {
        return $this->hasOne(ReviewSummary::class);
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    /** Hanya produk yang tampil di toko: Product::active()->get() */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /** Produk unggulan di beranda. */
    public function scopeFeatured(Builder $query): void
    {
        $query->where('is_featured', true);
    }
}
