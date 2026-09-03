<?php

namespace Database\Factories;

use App\Models\MarketplaceCategory;
use App\Models\MarketplaceProduct;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MarketplaceProduct> */
class MarketplaceProductFactory extends Factory
{
    protected $model = MarketplaceProduct::class;

    public function definition(): array
    {
        return ['tenant_id' => Tenant::factory(), 'marketplace_category_id' => MarketplaceCategory::factory(), 'name_indonesian' => 'Development Jersey', 'name_english' => 'Development Jersey', 'description_indonesian' => null, 'description_english' => null, 'image_path' => null, 'price' => 250000, 'stock_quantity' => 10, 'is_active' => true];
    }
}
