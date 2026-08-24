<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Identity\Services\AccessService;
use App\Domain\Tenant\Models\Outlet;
use App\Domain\Tenant\TenantContext;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function __construct(
        protected TenantContext $context,
        protected AccessService $access,
    ) {}

    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'app' => [
                'name' => config('app.name'),
            ],
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'is_platform_admin' => $user->is_platform_admin,
                ] : null,
                'permissions' => $user ? $this->access->permissionsFor($user) : [],
                'roles' => $user ? $user->roles->pluck('slug')->values() : [],
            ],
            'context' => [
                'company' => $this->context->company()?->only(['id', 'name', 'currency', 'timezone']),
                'outlet' => $this->context->outlet()?->only(['id', 'name', 'code']),
                'outlets' => fn () => $user
                    ? Outlet::query()
                        ->whereIn('id', $this->access->accessibleOutletIds($user))
                        ->where('status', 'active')
                        ->orderBy('name')
                        ->get(['id', 'name', 'code'])
                    : [],
            ],
            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
        ];
    }
}
