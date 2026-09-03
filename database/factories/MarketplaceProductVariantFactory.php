<?php

namespace Database\Factories;

use App\Models\MarketplaceProduct;
use App\Models\MarketplaceProductVariant;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MarketplaceProductVariant> */
class MarketplaceProductVariantFactory extends Factory
{
    protected $model = MarketplaceProductVariant::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'marketplace_product_id' => MarketplaceProduct::factory(),
            'color' => fake()->safeColorName(),
            'size' => fake()->randomElement(['S', 'M', 'L', 'XL']),
            'price' => 250000,
            'stock_quantity' => 10,
            'is_active' => true,
        ];
    }
}
