<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MarketplaceProductVariant extends Model
{
    use HasFactory;
    use HasUuids;

    protected $fillable = ['tenant_id', 'marketplace_product_id', 'color', 'size', 'price', 'stock_quantity', 'is_active'];

    protected $casts = ['price' => 'decimal:2', 'stock_quantity' => 'integer', 'is_active' => 'boolean'];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(MarketplaceProduct::class, 'marketplace_product_id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(MarketplaceOrderItem::class, 'marketplace_product_variant_id');
    }
}
