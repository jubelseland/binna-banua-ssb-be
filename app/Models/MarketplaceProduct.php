<?php

namespace App\Models;

use App\Models\Concerns\HasTranslatedAttributes;
use App\Support\ImageStorage;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Str;
use LogicException;

class MarketplaceProduct extends Model
{
    /** @use HasFactory<\Database\Factories\MarketplaceProductFactory> */
    use HasFactory;

    use HasTranslatedAttributes;
    use HasUuids;

    protected $fillable = ['tenant_id', 'marketplace_category_id', 'sort_order', 'name', 'name_id', 'description', 'description_id', 'image_path', 'sku', 'price', 'stock_quantity', 'is_active'];

    protected $casts = ['name' => 'array', 'description' => 'array', 'sort_order' => 'integer', 'price' => 'decimal:2', 'stock_quantity' => 'integer', 'is_active' => 'boolean', 'is_favorite' => 'boolean'];

    /** @var array<int, string> */
    protected array $variantImagePathsPendingDeletion = [];

    protected ?string $oldImagePathPendingDeletion = null;

    protected static function booted(): void
    {
        static::creating(function (MarketplaceProduct $product): void {
            if (! filled($product->sku)) {
                $product->sku = static::generateUniqueSku($product->name_id, (string) $product->tenant_id);
            }
        });

        static::updating(function (MarketplaceProduct $product): void {
            if ($product->isDirty('image_path')) {
                $product->oldImagePathPendingDeletion = $product->getRawOriginal('image_path');
            }
        });

        static::updated(function (MarketplaceProduct $product): void {
            ImageStorage::delete($product->oldImagePathPendingDeletion, 'marketplace-products');
        });

        static::deleting(function (MarketplaceProduct $product): void {
            if ($product->hasOrderItems()) {
                throw new LogicException($product->deletionRestrictionMessage());
            }

            $product->variantImagePathsPendingDeletion = $product->variants()
                ->whereNotNull('image_path')
                ->pluck('image_path')
                ->all();
        });

        static::deleted(function (MarketplaceProduct $product): void {
            ImageStorage::delete($product->getRawOriginal('image_path'), 'marketplace-products');

            foreach ($product->variantImagePathsPendingDeletion as $path) {
                ImageStorage::delete($path, 'marketplace-product-variants');
            }
        });
    }

    public static function generateUniqueSku(?string $productName = null, ?string $tenantId = null): string
    {
        $productPrefix = Str::upper(Str::slug($productName ?? 'PRODUCT'));
        $productPrefix = Str::limit($productPrefix !== '' ? $productPrefix : 'PRODUCT', 80, '');

        do {
            $sku = 'SKU-' . $productPrefix . '-' . Str::upper(Str::random(12));
        } while (static::query()->where('tenant_id', $tenantId)->where('sku', $sku)->exists());

        return $sku;
    }

    /** @param string|array{id?: string|null, en?: string|null}|null $value */
    public function setNameAttribute(string | array | null $value): void
    {
        $this->setTranslatedAttribute('name', $value);
    }

    /** @param string|array{id?: string|null, en?: string|null}|null $value */
    public function setDescriptionAttribute(string | array | null $value): void
    {
        $this->setTranslatedAttribute('description', $value);
    }

    public function getNameIdAttribute(): ?string
    {
        return $this->translated('name');
    }

    public function setNameIdAttribute(?string $value): void
    {
        $this->setTranslatedAttribute('name', $value);
    }

    public function getDescriptionIdAttribute(): ?string
    {
        return $this->translated('description');
    }

    public function setDescriptionIdAttribute(?string $value): void
    {
        $this->setTranslatedAttribute('description', $value);
    }

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** @return BelongsTo<MarketplaceCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(MarketplaceCategory::class, 'marketplace_category_id');
    }

    /** @return HasMany<MarketplaceOrderItem, $this> */
    public function orderItems(): HasMany
    {
        return $this->hasMany(MarketplaceOrderItem::class);
    }

    public function hasOrderItems(): bool
    {
        return (int) ($this->getAttribute('order_items_count') ?? $this->orderItems()->count()) > 0;
    }

    public function deletionRestrictionMessage(): string
    {
        $count = (int) ($this->getAttribute('order_items_count') ?? $this->orderItems()->count());

        return "Produk tidak dapat dihapus karena sudah tercatat pada {$count} item pembelian. Nonaktifkan produk jika tidak ingin ditampilkan di toko.";
    }

    /** @return HasMany<MarketplaceProductVariant, $this> */
    public function variants(): HasMany
    {
        return $this->hasMany(MarketplaceProductVariant::class);
    }

    /** @return HasMany<MarketplaceProductSize, $this> */
    public function sizes(): HasMany
    {
        return $this->hasMany(MarketplaceProductSize::class, 'marketplace_product_id');
    }

    /** @return HasManyThrough<MarketplaceProductVariantSize, MarketplaceProductVariant, $this> */
    public function variantSizes(): HasManyThrough
    {
        return $this->hasManyThrough(
            MarketplaceProductVariantSize::class,
            MarketplaceProductVariant::class,
            'marketplace_product_id',
            'marketplace_product_variant_id',
            'id',
            'id',
        );
    }

    /** @return HasMany<MarketplaceFavorite, $this> */
    public function favorites(): HasMany
    {
        return $this->hasMany(MarketplaceFavorite::class, 'marketplace_product_id');
    }
}
