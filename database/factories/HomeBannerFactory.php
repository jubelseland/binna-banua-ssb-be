<?php

namespace Database\Factories;

use App\Models\HomeBanner;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<HomeBanner> */
class HomeBannerFactory extends Factory
{
    protected $model = HomeBanner::class;

    public function definition(): array
    {
        return ['tenant_id' => Tenant::factory(), 'image_path' => 'banners/development.jpg', 'sort_order' => 0, 'is_active' => true];
    }
}
