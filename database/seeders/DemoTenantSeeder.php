<?php

namespace Database\Seeders;

use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserScope;
use App\Domain\Tenant\Models\Brand;
use App\Domain\Tenant\Models\Company;
use App\Domain\Tenant\Models\Outlet;
use App\Domain\Tenant\Models\Tenant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Demo tenant "SimpleFun Demo Food" untuk development dan demo sales.
 * Kredensial demo: owner@demo.simplefun.test / password
 */
class DemoTenantSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::query()->firstOrCreate(
            ['slug' => 'simplefun-demo'],
            ['name' => 'SimpleFun Demo Food', 'status' => 'active'],
        );

        $company = Company::withoutGlobalScopes()->firstOrCreate(
            ['tenant_id' => $tenant->id, 'name' => 'SimpleFun Demo Food'],
            [
                'legal_name' => 'PT SimpleFun Demo Food',
                'timezone' => 'Asia/Jakarta',
                'currency' => 'IDR',
                'status' => 'active',
            ],
        );

        $brand = Brand::withoutGlobalScopes()->firstOrCreate(
            ['company_id' => $company->id, 'code' => 'RNUS'],
            [
                'tenant_id' => $tenant->id,
                'name' => 'Resto Nusantara',
                'status' => 'active',
            ],
        );

        $outlets = collect([
            ['code' => 'SDM01', 'name' => 'Resto Nusantara Sudirman', 'city' => 'Bengkulu'],
            ['code' => 'PPJ01', 'name' => 'Resto Nusantara Pantai Panjang', 'city' => 'Bengkulu'],
        ])->map(fn (array $data) => Outlet::withoutGlobalScopes()->firstOrCreate(
            ['company_id' => $company->id, 'code' => $data['code']],
            [
                'tenant_id' => $tenant->id,
                'brand_id' => $brand->id,
                'name' => $data['name'],
                'city' => $data['city'],
                'status' => 'active',
            ],
        ));

        $roles = Role::query()->whereNull('tenant_id')->pluck('id', 'slug');

        $users = [
            ['email' => 'owner@demo.simplefun.test', 'name' => 'Demo Owner', 'role' => 'owner', 'scope' => ['company', $company->id]],
            ['email' => 'manager@demo.simplefun.test', 'name' => 'Demo Outlet Manager', 'role' => 'outlet_manager', 'scope' => ['outlet', $outlets[0]->id]],
            ['email' => 'cashier@demo.simplefun.test', 'name' => 'Demo Cashier', 'role' => 'cashier', 'scope' => ['outlet', $outlets[0]->id]],
            ['email' => 'kitchen@demo.simplefun.test', 'name' => 'Demo Kitchen', 'role' => 'kitchen', 'scope' => ['outlet', $outlets[0]->id]],
            ['email' => 'warehouse@demo.simplefun.test', 'name' => 'Demo Warehouse', 'role' => 'warehouse', 'scope' => ['outlet', $outlets[1]->id]],
        ];

        foreach ($users as $data) {
            $user = User::withoutGlobalScopes()->firstOrCreate(
                ['email' => $data['email']],
                [
                    'tenant_id' => $tenant->id,
                    'name' => $data['name'],
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                    'status' => 'active',
                ],
            );

            $user->roles()->syncWithoutDetaching([$roles[$data['role']]]);

            UserScope::query()->firstOrCreate([
                'user_id' => $user->id,
                'scope_type' => $data['scope'][0],
                'scope_id' => $data['scope'][1],
            ]);
        }
    }
}
