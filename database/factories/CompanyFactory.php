<?php

namespace Database\Factories;

use App\Domain\Tenant\Models\Company;
use App\Domain\Tenant\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    protected $model = Company::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'name' => fake()->company(),
            'timezone' => 'Asia/Jakarta',
            'currency' => 'IDR',
            'status' => 'active',
        ];
    }
}
