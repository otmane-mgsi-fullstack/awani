<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Product extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'price' => 'float',
            'compare_price' => 'float',
            'cost_price' => 'float',
            'stock_quantity' => 'integer',
            'low_stock_threshold' => 'integer',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    // -----------------------------------------------------------------
    // Relations
    // -----------------------------------------------------------------

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderByDesc('is_primary')->orderBy('position');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function approvedReviews(): HasMany
    {
        return $this->reviews()->where('is_approved', true);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    // -----------------------------------------------------------------
    // Scopes
    // -----------------------------------------------------------------

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOnSale(Builder $query): Builder
    {
        return $query->whereNotNull('compare_price')
            ->whereColumn('compare_price', '>', 'price');
    }

    // -----------------------------------------------------------------
    // Accesseurs / helpers
    // -----------------------------------------------------------------

    /**
     * Image principale sans requête supplémentaire quand `images`
     * est déjà chargée (eager loading).
     */
    public function mainImage(): ?ProductImage
    {
        if ($this->relationLoaded('images')) {
            return $this->images->firstWhere('is_primary', true)
                ?? $this->images->sortBy('position')->first();
        }

        return $this->images()->orderByDesc('is_primary')->orderBy('position')->first();
    }

    public function imageUrl(): string
    {
        return $this->mainImage()?->url()
            ?? 'https://placehold.co/600x600/F3EEE5/C9A24B?text='.urlencode($this->name);
    }

    /**
     * Pourcentage de remise arrondi (ou null si pas de promo).
     */
    public function getDiscountPercentAttribute(): ?int
    {
        if (! $this->compare_price || $this->compare_price <= $this->price) {
            return null;
        }

        return (int) round((($this->compare_price - $this->price) / $this->compare_price) * 100);
    }

    public function isOnSale(): bool
    {
        return $this->discount_percent !== null;
    }

    public function isNew(): bool
    {
        return $this->created_at !== null && $this->created_at->gt(now()->subDays(30));
    }

    public function isOutOfStock(): bool
    {
        return $this->stock_quantity <= 0;
    }

    public function isLowStock(): bool
    {
        return $this->stock_quantity > 0
            && $this->stock_quantity <= max(1, $this->low_stock_threshold);
    }

    public function priceFormatted(): string
    {
        return $this->formatPrice($this->price);
    }

    public function comparePriceFormatted(): ?string
    {
        return $this->compare_price ? $this->formatPrice($this->compare_price) : null;
    }

    public function formatPrice(float $amount): string
    {
        return number_format($amount, 2, ',', ' ').' '.Setting::current()->currencySymbol();
    }

    // -----------------------------------------------------------------
    // Commande WhatsApp
    // -----------------------------------------------------------------

    /**
     * Lien de commande directe via WhatsApp.
     * Le message est personnalisable depuis les réglages, avec des
     * variables : {product}, {price}, {url}.
     */
    public function whatsappOrderUrl(): string
    {
        $number = preg_replace('/\D+/', '', (string) Setting::current()->whatsapp_number);

        if (! $number) {
            return '#';
        }

        $message = Setting::current()->whatsapp_order_message
            ?: "Bonjour, je souhaite commander :\n- {product}\n- Prix : {price}\n{url}";

        $message = str_replace(
            ['{product}', '{price}', '{url}'],
            [$this->name, $this->priceFormatted(), route('products.show', $this)],
            $message
        );

        return 'https://wa.me/'.$number.'?text='.rawurlencode($message);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function excerpt(int $limit = 120): string
    {
        return Str::limit((string) $this->short_description, $limit);
    }
}
