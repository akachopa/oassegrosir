<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Identity\Services\AccessService;
use App\Domain\Tenant\Models\Company;
use App\Domain\Tenant\Models\Outlet;
use App\Domain\Tenant\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mengisi TenantContext dari user login + pilihan company/outlet di session.
 * Pilihan yang tidak valid (di luar scope) otomatis di-reset.
 */
class SetTenantContext
{
    public function __construct(
        protected TenantContext $context,
        protected AccessService $access,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        if ($user->tenant_id !== null) {
            $this->context->setTenant($user->tenant()->first());
        }

        $accessibleOutletIds = $this->access->accessibleOutletIds($user);

        $outlet = null;
        $outletId = $request->session()->get('context.outlet_id');

        if ($outletId !== null && $accessibleOutletIds->contains($outletId)) {
            $outlet = Outlet::query()->with('company')->find($outletId);
        }

        if ($outlet === null) {
            $outlet = Outlet::query()
                ->with('company')
                ->whereIn('id', $accessibleOutletIds)
                ->where('status', 'active')
                ->orderBy('name')
                ->first();

            if ($outlet !== null) {
                $request->session()->put('context.outlet_id', $outlet->id);
            } else {
                $request->session()->forget('context.outlet_id');
            }
        }

        $this->context->setOutlet($outlet);
        $this->context->setCompany($outlet?->company ?? Company::query()->first());

        return $next($request);
    }
}
