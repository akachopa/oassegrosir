<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Domain\Audit\AuditLogger;
use App\Domain\Tenant\Models\Brand;
use App\Domain\Tenant\TenantContext;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\BrandRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class BrandController extends Controller
{
    public function __construct(
        protected TenantContext $context,
        protected AuditLogger $audit,
    ) {}

    public function index(Request $request): Response
    {
        $filters = $request->only(['search']);

        $brands = Brand::query()
            ->withCount('outlets')
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('name', 'ilike', "%{$search}%")
                        ->orWhere('code', 'ilike', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Settings/Brands/Index', [
            'brands' => $brands,
            'filters' => $filters,
        ]);
    }

    public function store(BrandRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $brand = Brand::query()->create([
                ...$request->validated(),
                'company_id' => $this->context->company()->id,
            ]);

            $this->audit->log(
                action: 'settings.brands.created',
                entity: $brand,
                after: ['name' => $brand->name, 'code' => $brand->code],
            );
        });

        return back()->with('success', 'Brand berhasil dibuat.');
    }

    public function update(BrandRequest $request, Brand $brand): RedirectResponse
    {
        DB::transaction(function () use ($request, $brand): void {
            $brand->update($request->validated());

            $this->audit->logModelChanges('settings.brands.updated', $brand);
        });

        return back()->with('success', 'Brand berhasil diperbarui.');
    }

    public function destroy(Brand $brand): RedirectResponse
    {
        if ($brand->outlets()->exists()) {
            return back()->with('error', 'Brand masih memiliki outlet dan tidak dapat dihapus.');
        }

        DB::transaction(function () use ($brand): void {
            $this->audit->log(
                action: 'settings.brands.deleted',
                entity: $brand,
                before: ['name' => $brand->name, 'code' => $brand->code],
            );

            $brand->delete();
        });

        return back()->with('success', 'Brand berhasil dihapus.');
    }
}
