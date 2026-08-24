<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Domain\Audit\AuditLogger;
use App\Domain\Identity\Models\Permission;
use App\Domain\Identity\Models\Role;
use App\Domain\Tenant\TenantContext;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\RoleRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class RoleController extends Controller
{
    public function __construct(
        protected TenantContext $context,
        protected AuditLogger $audit,
    ) {}

    public function index(): Response
    {
        $roles = Role::query()
            ->availableForTenant($this->context->tenantId())
            ->withCount(['users', 'permissions'])
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get()
            ->map(fn (Role $role) => [
                'id' => $role->id,
                'name' => $role->name,
                'slug' => $role->slug,
                'description' => $role->description,
                'is_system' => $role->is_system,
                'users_count' => $role->users_count,
                'permissions_count' => $role->permissions_count,
            ]);

        return Inertia::render('Settings/Roles/Index', [
            'roles' => $roles,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Settings/Roles/Form', [
            'permissionGroups' => $this->permissionGroups(),
        ]);
    }

    public function store(RoleRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated): void {
            $role = Role::query()->create([
                'tenant_id' => $this->context->tenantId(),
                'name' => $validated['name'],
                'slug' => Str::slug($validated['name'], '_').'_'.Str::lower(Str::random(4)),
                'description' => $validated['description'] ?? null,
                'is_system' => false,
            ]);

            $role->permissions()->sync(
                Permission::query()->whereIn('key', $validated['permission_keys'])->pluck('id'),
            );

            $this->audit->log(
                action: 'settings.roles.created',
                entity: $role,
                after: ['name' => $role->name, 'permissions' => $validated['permission_keys']],
            );
        });

        return redirect('/settings/roles')->with('success', 'Peran berhasil dibuat.');
    }

    public function edit(Role $role): Response
    {
        $this->ensureEditable($role);

        return Inertia::render('Settings/Roles/Form', [
            'permissionGroups' => $this->permissionGroups(),
            'role' => [
                'id' => $role->id,
                'name' => $role->name,
                'description' => $role->description,
                'permission_keys' => $role->permissions->pluck('key'),
            ],
        ]);
    }

    public function update(RoleRequest $request, Role $role): RedirectResponse
    {
        $this->ensureEditable($role);

        $validated = $request->validated();

        DB::transaction(function () use ($validated, $role): void {
            $before = ['name' => $role->name, 'permissions' => $role->permissions->pluck('key')->all()];

            $role->update([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
            ]);

            $role->permissions()->sync(
                Permission::query()->whereIn('key', $validated['permission_keys'])->pluck('id'),
            );

            $this->audit->log(
                action: 'settings.roles.updated',
                entity: $role,
                before: $before,
                after: ['name' => $role->name, 'permissions' => $validated['permission_keys']],
            );
        });

        return redirect('/settings/roles')->with('success', 'Peran berhasil diperbarui.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        $this->ensureEditable($role);

        if ($role->users()->exists()) {
            return back()->with('error', 'Peran masih dipakai pengguna dan tidak dapat dihapus.');
        }

        DB::transaction(function () use ($role): void {
            $this->audit->log(
                action: 'settings.roles.deleted',
                entity: $role,
                before: ['name' => $role->name],
            );

            $role->delete();
        });

        return back()->with('success', 'Peran berhasil dihapus.');
    }

    protected function ensureEditable(Role $role): void
    {
        if ($role->is_system) {
            abort(403, 'Peran sistem tidak dapat diubah. Buat peran baru bila perlu penyesuaian.');
        }

        if ($role->tenant_id !== $this->context->tenantId()) {
            abort(404);
        }
    }

    /**
     * @return array<int, array{module: string, permissions: mixed}>
     */
    protected function permissionGroups(): array
    {
        return Permission::query()
            ->orderBy('module')
            ->orderBy('key')
            ->get(['key', 'module', 'label', 'is_sensitive'])
            ->groupBy('module')
            ->map(fn ($permissions, string $module) => [
                'module' => $module,
                'permissions' => $permissions->values(),
            ])
            ->values()
            ->all();
    }
}
