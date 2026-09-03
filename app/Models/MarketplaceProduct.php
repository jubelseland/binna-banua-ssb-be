<?php

namespace App\Models;

use App\Models\Concerns\HasTranslatedAttributes;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MarketplaceProduct extends Model
{
    use HasFactory;
    use HasTranslatedAttributes;
    use HasUuids;

    protected $fillable = ['tenant_id', 'marketplace_category_id', 'name', 'name_id', 'description', 'description_id', 'image_path', 'price', 'stock_quantity', 'is_active'];

    protected $casts = ['name' => 'array', 'description' => 'array', 'price' => 'decimal:2', 'stock_quantity' => 'integer', 'is_active' => 'boolean'];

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

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MarketplaceCategory::class, 'marketplace_category_id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(MarketplaceOrderItem::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(MarketplaceProductVariant::class);
    }
}
