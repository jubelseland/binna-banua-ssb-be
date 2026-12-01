<?php

namespace App\Actions\Marketplace;

use App\Exceptions\ApiException;
use App\Models\MarketplaceOrder;
use App\Models\MarketplaceOrderItem;
use App\Models\MarketplaceProduct;
use App\Models\MarketplaceProductSize;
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
        $order = $this->cancelPendingOrder((string) $buyer->tenant_id, $orderId, (string) $buyer->id);

        $buyer->loadMissing('student');
        $buyerName = $buyer->student?->name ?? $buyer->getFilamentName();
        $order->loadMissing('orderItems');
        $itemSummary = $order->orderItems
            ->map(fn ($item): string => ($item->product_name_snapshot['id'] ?? 'Produk') . ' x' . $item->quantity)
            ->implode(', ');

        $this->notifications->createForUsers(
            $this->notifications->marketplaceOrderReviewers((string) $buyer->tenant_id),
            'marketplace_order_cancelled',
            ['id' => 'Pesanan dibatalkan · ' . $buyerName, 'en' => 'Order cancelled · ' . $buyerName],
            ['id' => 'Siswa ' . $buyerName . ' membatalkan pesanan ' . $order->order_number . '.', 'en' => 'Student ' . $buyerName . ' cancelled order ' . $order->order_number . '.'],
            [
                'order_id' => (string) $order->id,
                'order_number' => $order->order_number,
                'status' => $order->status,
                'subject_name' => $buyerName,
                'subject_label' => 'Siswa/pemesan',
                'order_items' => $itemSummary,
                'context' => 'Pesanan dibatalkan oleh siswa.',
            ],
            $order,
        );

        return $order;
    }

    public function cancelByAdmin(User $admin, string $orderId): MarketplaceOrder
    {
        $tenantId = $admin->getAttribute('tenant_id');
        if (! is_string($tenantId) || (! $admin->hasRole('admin') && ! $admin->hasPermission('marketplace.order.complete'))) {
            throw new ApiException('FORBIDDEN_PERMISSION', 'Anda tidak memiliki izin membatalkan pesanan', 403);
        }

        $order = $this->cancelPendingOrder($tenantId, $orderId);
        $buyer = $order->load('buyer.student')->buyer;

        if ($buyer instanceof User) {
            $buyerName = $buyer->student?->name ?? $buyer->getFilamentName();
            $this->notifications->create(
                $buyer,
                'marketplace_order_cancelled',
                ['id' => 'Pesanan dibatalkan', 'en' => 'Order cancelled'],
                [
                    'id' => 'Pesanan ' . $order->order_number . ' dibatalkan oleh Admin.',
                    'en' => 'Order ' . $order->order_number . ' was cancelled by an administrator.',
                ],
                [
                    'order_id' => (string) $order->id,
                    'order_number' => $order->order_number,
                    'status' => $order->status,
                    'subject_name' => $buyerName,
                    'subject_label' => 'Siswa/pemesan',
                    'context' => 'Pesanan dibatalkan oleh Admin.',
                ],
                $order,
            );
        }

        return $order;
    }

    private function cancelPendingOrder(string $tenantId, string $orderId, ?string $buyerUserId = null): MarketplaceOrder
    {
        return DB::transaction(function () use ($tenantId, $orderId, $buyerUserId): MarketplaceOrder {
            $orderQuery = MarketplaceOrder::query()
                ->where('tenant_id', $tenantId)
                ->whereKey($orderId)
                ->with(['orderItems.variant'])
                ->lockForUpdate();

            if ($buyerUserId !== null) {
                $orderQuery->where('buyer_user_id', $buyerUserId);
            }

            $order = $orderQuery->first();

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
                        ->where('tenant_id', $tenantId)
                        ->whereKey($item->marketplace_product_variant_size_id)
                        ->lockForUpdate()
                        ->increment('stock_quantity', $item->quantity);
                } elseif ($item->marketplace_product_size_id !== null) {
                    MarketplaceProductSize::query()
                        ->where('tenant_id', $tenantId)
                        ->whereKey($item->marketplace_product_size_id)
                        ->lockForUpdate()
                        ->increment('stock_quantity', $item->quantity);
                } else {
                    MarketplaceProduct::query()
                        ->where('tenant_id', $tenantId)
                        ->whereKey($item->marketplace_product_id)
                        ->lockForUpdate()
                        ->increment('stock_quantity', $item->quantity);
                }
            }

            $order->update(['status' => 'cancelled', 'cancelled_at' => now()]);

            return $order->refresh();
        });
    }
}
