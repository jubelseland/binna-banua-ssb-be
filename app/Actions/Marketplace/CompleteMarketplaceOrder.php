<?php

namespace App\Actions\Marketplace;

use App\Exceptions\ApiException;
use App\Models\MarketplaceOrder;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class CompleteMarketplaceOrder
{
    /**
     * @param  array{payment_method: string, sale_note?: string|null}  $data
     */
    public function __invoke(User $admin, string $orderId, array $data): MarketplaceOrder
    {
        return DB::transaction(function () use ($admin, $orderId, $data): MarketplaceOrder {
            $order = MarketplaceOrder::query()
                ->where('tenant_id', $admin->tenant_id)
                ->whereKey($orderId)
                ->lockForUpdate()
                ->first();

            if ($order === null) {
                throw new ApiException('RESOURCE_NOT_FOUND', 'Pesanan tidak ditemukan', 404);
            }

            if ($order->status !== 'pending') {
                throw new ApiException('ORDER_NOT_COMPLETABLE', 'Pesanan tidak dapat diselesaikan', 422);
            }

            $order->update($data + [
                'status' => 'completed',
                'completed_by' => $admin->id,
                'completed_at' => now(),
            ]);

            return $order->refresh();
        });
    }
}
