<?php

namespace App\Actions\Marketplace;

use App\Exceptions\ApiException;
use App\Models\MarketplaceOrder;
use App\Models\MarketplaceProduct;
use App\Models\MarketplaceProductVariant;
use App\Models\User;
use App\Services\MarketplaceOrderService;
use Illuminate\Support\Facades\DB;

final class CreateMarketplaceOrder
{
    public function __construct(
        private readonly MarketplaceOrderService $orderService,
    ) {}

    /**
     * @param  array{items: array<int, array{product_id: string, variant_id?: string|null, quantity: int}>}  $data
     */
    public function __invoke(User $buyer, array $data): MarketplaceOrder
    {
        return DB::transaction(function () use ($buyer, $data): MarketplaceOrder {
            $items = [];

            foreach ($data['items'] as $line) {
                $product = MarketplaceProduct::query()
                    ->where('tenant_id', $buyer->tenant_id)
                    ->where('is_active', true)
                    ->whereKey($line['product_id'])
                    ->lockForUpdate()
                    ->first();

                if ($product === null) {
                    throw new ApiException('RESOURCE_NOT_FOUND', 'Produk tidak ditemukan', 404);
                }

                $variant = null;

                if (filled($line['variant_id'] ?? null)) {
                    $variant = MarketplaceProductVariant::query()
                        ->where('tenant_id', $buyer->tenant_id)
                        ->where('marketplace_product_id', $product->id)
                        ->where('is_active', true)
                        ->whereKey($line['variant_id'])
                        ->lockForUpdate()
                        ->first();

                    if ($variant === null) {
                        throw new ApiException('RESOURCE_NOT_FOUND', 'Varian produk tidak ditemukan', 404);
                    }

                    if ($variant->stock_quantity < $line['quantity']) {
                        throw new ApiException('ORDER_OUT_OF_STOCK', 'Stok varian produk tidak mencukupi', 422);
                    }

                    $variant->decrement('stock_quantity', $line['quantity']);
                } else {
                    if ($product->stock_quantity < $line['quantity']) {
                        throw new ApiException('ORDER_OUT_OF_STOCK', 'Stok produk tidak mencukupi', 422);
                    }

                    $product->decrement('stock_quantity', $line['quantity']);
                }

                $items[] = [$product, $variant, $line['quantity']];
            }

            $order = MarketplaceOrder::query()->create([
                'tenant_id' => $buyer->tenant_id,
                'order_number' => $this->orderService->nextNumber((string) $buyer->tenant_id),
                'buyer_user_id' => $buyer->id,
                'status' => 'pending',
            ]);

            foreach ($items as [$product, $variant, $quantity]) {
                $order->orderItems()->create([
                    'tenant_id' => $buyer->tenant_id,
                    'marketplace_product_id' => $product->id,
                    'marketplace_product_variant_id' => $variant?->id,
                    'product_name_snapshot' => $product->translationPayload('name'),
                    'color_snapshot' => $variant?->color,
                    'size_snapshot' => $variant?->size,
                    'unit_price_snapshot' => $variant?->price ?? $product->price,
                    'quantity' => $quantity,
                    'created_at' => now(),
                ]);
            }

            return $order->load(['orderItems.product', 'orderItems.variant']);
        });
    }
}
