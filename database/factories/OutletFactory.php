<?php

namespace Database\Factories;

use App\Domain\Tenant\Models\Brand;
use App\Domain\Tenant\Models\Outlet;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Outlet>
 */
class OutletFactory extends Factory
{
    protected $model = Outlet::class;

    public function definition(): array
    {
        return [
            'tenant_id' => fn (array $attributes) => Brand::withoutGlobalScopes()
                ->find($attributes['brand_id'])->tenant_id,
            'company_id' => fn (array $attributes) => Brand::withoutGlobalScopes()
                ->find($attributes['brand_id'])->company_id,
            'brand_id' => Brand::factory(),
            'region_id' => null,
            'name' => 'Outlet '.fake()->city(),
            'code' => Str::upper(Str::random(6)),
            'address' => fake()->address(),
            'city' => fake()->city(),
            'status' => 'active',
        ];
    }
}
