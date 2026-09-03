<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\MarketplaceProduct;
use App\Models\MarketplaceProductVariant;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class MarketplaceProductService
{
    public function updateStock(User $user, MarketplaceProduct $product, int $stockQuantity): MarketplaceProduct
    {
        if ($user->tenant_id === null || (string) $product->tenant_id !== (string) $user->tenant_id) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Produk tidak ditemukan', 404);
        }

        if (! $user->hasRole('admin') && ! $user->hasPermission('marketplace.product.stock_update')) {
            throw new ApiException('FORBIDDEN_PERMISSION', 'Anda tidak memiliki izin mengubah stok produk', 403);
        }

        if ($stockQuantity < 0) {
            throw new ApiException('INVALID_STOCK', 'Stok produk tidak boleh negatif', 422);
        }

        $product->update(['stock_quantity' => $stockQuantity]);

        return $product->refresh();
    }

    public function updateVariantStock(User $user, MarketplaceProductVariant $variant, int $stockQuantity): MarketplaceProductVariant
    {
        if ($user->tenant_id === null || (string) $variant->tenant_id !== (string) $user->tenant_id) {
            throw new ApiException('RESOURCE_NOT_FOUND', 'Varian produk tidak ditemukan', 404);
        }

        if (! $user->hasRole('admin') && ! $user->hasPermission('marketplace.product.stock_update')) {
            throw new ApiException('FORBIDDEN_PERMISSION', 'Anda tidak memiliki izin mengubah stok produk', 403);
        }

        if ($stockQuantity < 0) {
            throw new ApiException('INVALID_STOCK', 'Stok produk tidak boleh negatif', 422);
        }

        $variant->update(['stock_quantity' => $stockQuantity]);

        return $variant->refresh();
    }

    public function addVariantStock(User $user, MarketplaceProductVariant $variant, int $quantity): MarketplaceProductVariant
    {
        if ($quantity < 1) {
            throw new ApiException('INVALID_STOCK', 'Jumlah stok tambahan harus lebih besar dari nol', 422);
        }

        return DB::transaction(function () use ($user, $variant, $quantity): MarketplaceProductVariant {
            $variant = MarketplaceProductVariant::query()->whereKey($variant->getKey())->lockForUpdate()->firstOrFail();

            return $this->updateVariantStock($user, $variant, $variant->stock_quantity + $quantity);
        });
    }
}
