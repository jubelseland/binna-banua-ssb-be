<?php

use App\Services\MarketplaceOrderService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $service = app(MarketplaceOrderService::class);

        DB::table('marketplace_orders')
            ->orderBy('id')
            ->chunkById(200, function (Collection $orders) use ($service): void {
                foreach ($orders as $order) {
                    $currentOrderNumber = $order->order_number;

                    if (is_string($currentOrderNumber) && preg_match(MarketplaceOrderService::ORDER_NUMBER_PATTERN, $currentOrderNumber) === 1) {
                        continue;
                    }

                    $orderNumber = $service->nextNumber(
                        (string) $order->tenant_id,
                        $order->created_at ?? null,
                    );

                    DB::table('marketplace_orders')
                        ->where('id', $order->id)
                        ->update(['order_number' => $orderNumber]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Generated order numbers are retained after migration rollback.
    }
};
