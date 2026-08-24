<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Domain\Audit\AuditLogger;
use App\Domain\Tenant\Models\Brand;
use App\Domain\Tenant\Models\Outlet;
use App\Domain\Tenant\TenantContext;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\OutletRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class OutletController extends Controller
{
    public function __construct(
        protected TenantContext $context,
        protected AuditLogger $audit,
    ) {}

    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'status']);

        $outlets = Outlet::query()
            ->with('brand:id,name')
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('name', 'ilike', "%{$search}%")
                        ->orWhere('code', 'ilike', "%{$search}%")
                        ->orWhere('city', 'ilike', "%{$search}%");
                });
            })
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Outlet $outlet) => [
                'id' => $outlet->id,
                'name' => $outlet->name,
                'code' => $outlet->code,
                'brand' => $outlet->brand?->name,
                'brand_id' => $outlet->brand_id,
                'address' => $outlet->address,
                'city' => $outlet->city,
                'phone' => $outlet->phone,
                'timezone' => $outlet->timezone,
                'status' => $outlet->status,
            ]);

        return Inertia::render('Settings/Outlets/Index', [
            'outlets' => $outlets,
            'filters' => $filters,
            'brands' => Brand::query()
                ->where('status', 'active')
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    public function store(OutletRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $outlet = Outlet::query()->create([
                ...$request->validated(),
                'company_id' => $this->context->company()->id,
            ]);

            $this->audit->log(
                action: 'settings.outlets.created',
                entity: $outlet,
                after: ['name' => $outlet->name, 'code' => $outlet->code],
            );
        });

        return back()->with('success', 'Outlet berhasil dibuat.');
    }

    public function update(OutletRequest $request, Outlet $outlet): RedirectResponse
    {
        DB::transaction(function () use ($request, $outlet): void {
            $outlet->update($request->validated());

            $this->audit->logModelChanges('settings.outlets.updated', $outlet);
        });

        return back()->with('success', 'Outlet berhasil diperbarui.');
    }

    public function destroy(Outlet $outlet): RedirectResponse
    {
        DB::transaction(function () use ($outlet): void {
            $outlet->update(['status' => 'inactive']);
            $outlet->delete();

            $this->audit->log(
                action: 'settings.outlets.deactivated',
                entity: $outlet,
                before: ['name' => $outlet->name, 'code' => $outlet->code],
            );
        });

        return back()->with('success', 'Outlet berhasil dinonaktifkan.');
    }
}
