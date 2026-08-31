<?php

namespace App\Actions\Marketplace;

use App\Exceptions\ApiException;
use App\Models\MarketplaceOrder;
use App\Models\MarketplaceProduct;
use App\Models\User;
use App\Services\MarketplaceOrderService;
use Illuminate\Support\Facades\DB;

final class CreateMarketplaceOrder
{
    public function __construct(
        private readonly MarketplaceOrderService $orderService,
    ) {}

    /**
     * @param  array{items: array<int, array{product_id: string, quantity: int}>}  $data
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

                if ($product->stock_quantity < $line['quantity']) {
                    throw new ApiException('ORDER_OUT_OF_STOCK', 'Stok produk tidak mencukupi', 422);
                }

                $product->decrement('stock_quantity', $line['quantity']);
                $items[] = [$product, $line['quantity']];
            }

            $order = MarketplaceOrder::query()->create([
                'tenant_id' => $buyer->tenant_id,
                'order_number' => $this->orderService->nextNumber((string) $buyer->tenant_id),
                'buyer_user_id' => $buyer->id,
                'status' => 'pending',
            ]);

            foreach ($items as [$product, $quantity]) {
                $order->orderItems()->create([
                    'tenant_id' => $buyer->tenant_id,
                    'marketplace_product_id' => $product->id,
                    'product_name_indonesian_snapshot' => $product->name_indonesian,
                    'product_name_english_snapshot' => $product->name_english,
                    'unit_price_snapshot' => $product->price,
                    'quantity' => $quantity,
                    'created_at' => now(),
                ]);
            }

            return $order->load('orderItems');
        });
    }
}
