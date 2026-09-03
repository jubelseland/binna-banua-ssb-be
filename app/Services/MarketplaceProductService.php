<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\MarketplaceProduct;
use App\Models\User;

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
}
