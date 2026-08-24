<?php

namespace Database\Factories;

use App\Domain\Tenant\Models\Company;
use App\Domain\Tenant\Models\Region;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Region>
 */
class RegionFactory extends Factory
{
    protected $model = Region::class;

    public function definition(): array
    {
        return [
            'tenant_id' => fn (array $attributes) => Company::withoutGlobalScopes()
                ->find($attributes['company_id'])->tenant_id,
            'company_id' => Company::factory(),
            'name' => fake()->city(),
            'code' => Str::upper(Str::random(6)),
            'status' => 'active',
        ];
    }
}
