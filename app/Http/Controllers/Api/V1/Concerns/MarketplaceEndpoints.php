<?php

namespace App\Http\Controllers\Api\V1\Concerns;

use App\Actions\Marketplace\CancelMarketplaceOrder;
use App\Actions\Marketplace\CreateMarketplaceOrder;
use App\Http\Requests\Api\V1\StoreMarketplaceOrderRequest;
use App\Models\MarketplaceCategory;
use App\Models\MarketplaceOrder;
use App\Models\MarketplaceProduct;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

trait MarketplaceEndpoints
{
    public function marketplaceCategories(Request $request): JsonResponse
    {
        $user = $this->buyer($request);
        $query = MarketplaceCategory::query()->where('tenant_id', $user->tenant_id)->where('is_active', true)->orderBy('sort_order');

        return $this->success($this->paginateOrGet($query, $request));
    }

    public function marketplaceProducts(Request $request): JsonResponse
    {
        $user = $this->buyer($request);
        $query = MarketplaceProduct::query()->where('tenant_id', $user->tenant_id)->where('is_active', true)->with(['category', 'variants' => fn (Builder $variantQuery): Builder => $variantQuery->where('is_active', true)]);

        return $this->success($this->paginateOrGet($query, $request));
    }

    public function marketplaceProduct(Request $request, string $product): JsonResponse
    {
        $user = $this->buyer($request);
        $record = MarketplaceProduct::query()->where('tenant_id', $user->tenant_id)->where('is_active', true)->with(['category', 'variants' => fn (Builder $variantQuery): Builder => $variantQuery->where('is_active', true)])->whereKey($product)->first();

        if ($record === null) {
            throw $this->notFound('Produk tidak ditemukan');
        }

        return $this->success($record->toArray());
    }

    public function marketplaceOrders(Request $request): JsonResponse
    {
        $user = $this->buyer($request);
        $query = MarketplaceOrder::query()->where('tenant_id', $user->tenant_id)->where('buyer_user_id', $user->id)->with(['orderItems.product', 'orderItems.variant']);

        return $this->success($this->paginateOrGet($query, $request));
    }

    public function marketplaceOrder(Request $request, string $order): JsonResponse
    {
        $user = $this->buyer($request);
        $record = MarketplaceOrder::query()->where('tenant_id', $user->tenant_id)->where('buyer_user_id', $user->id)->whereKey($order)->with(['orderItems.product', 'orderItems.variant'])->first();

        if ($record === null) {
            throw $this->notFound('Pesanan tidak ditemukan');
        }

        return $this->success($record->toArray());
    }

    public function storeMarketplaceOrder(StoreMarketplaceOrderRequest $request): JsonResponse
    {
        $user = $this->buyer($request);
        $data = $request->validated();
        $order = app(CreateMarketplaceOrder::class)($user, $data);

        return $this->success($order->toArray(), 'Pesanan berhasil dibuat', 201);
    }

    public function cancelMarketplaceOrder(Request $request, string $order): JsonResponse
    {
        $user = $this->buyer($request);
        $record = app(CancelMarketplaceOrder::class)($user, $order);

        return $this->success($record->toArray(), 'Pesanan berhasil dibatalkan');
    }
}
