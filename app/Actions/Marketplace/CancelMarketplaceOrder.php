<?php

namespace App\Actions\Marketplace;

use App\Exceptions\ApiException;
use App\Models\MarketplaceOrder;
use App\Models\MarketplaceOrderItem;
use App\Models\MarketplaceProduct;
use App\Models\MarketplaceProductVariantSize;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;

final class CancelMarketplaceOrder
{
    public function __construct(
        private readonly NotificationService $notifications,
    ) {}

    public function __invoke(User $buyer, string $orderId): MarketplaceOrder
    {
        $order = DB::transaction(function () use ($buyer, $orderId): MarketplaceOrder {
            $order = MarketplaceOrder::query()
                ->where('tenant_id', $buyer->tenant_id)
                ->where('buyer_user_id', $buyer->id)
                ->whereKey($orderId)
                ->with(['orderItems.variant'])
                ->lockForUpdate()
                ->first();

            if ($order === null) {
                throw new ApiException('RESOURCE_NOT_FOUND', 'Pesanan tidak ditemukan', 404);
            }

            if ($order->status !== 'pending') {
                throw new ApiException('ORDER_NOT_CANCELLABLE', 'Pesanan tidak dapat dibatalkan', 422);
            }

            foreach ($order->orderItems as $item) {
                /** @var MarketplaceOrderItem $item */
                if ($item->marketplace_product_variant_size_id !== null) {
                    MarketplaceProductVariantSize::query()
                        ->where('tenant_id', $buyer->tenant_id)
                        ->whereKey($item->marketplace_product_variant_size_id)
                        ->lockForUpdate()
                        ->increment('stock_quantity', $item->quantity);
                } else {
                    MarketplaceProduct::query()
                        ->where('tenant_id', $buyer->tenant_id)
                        ->whereKey($item->marketplace_product_id)
                        ->lockForUpdate()
                        ->increment('stock_quantity', $item->quantity);
                }
            }

            $order->update(['status' => 'cancelled', 'cancelled_at' => now()]);

            return $order->refresh();
        });

        $this->notifications->createForUsers(
            $this->notifications->admins((string) $buyer->tenant_id),
            'marketplace_order_cancelled',
            ['id' => 'Pesanan dibatalkan', 'en' => 'Order cancelled'],
            ['id' => 'Pesanan ' . $order->order_number . ' telah dibatalkan oleh siswa.', 'en' => 'Order ' . $order->order_number . ' was cancelled by the student.'],
            ['order_id' => (string) $order->id, 'order_number' => $order->order_number, 'status' => $order->status],
            $order,
        );

        return $order;
    }
}
