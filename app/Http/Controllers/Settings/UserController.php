<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Domain\Audit\AuditLogger;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserScope;
use App\Domain\Tenant\Models\Outlet;
use App\Domain\Tenant\TenantContext;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UserRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function __construct(
        protected TenantContext $context,
        protected AuditLogger $audit,
    ) {}

    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'status']);

        $users = User::query()
            ->with(['roles:id,name', 'scopes'])
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('name', 'ilike', "%{$search}%")
                        ->orWhere('email', 'ilike', "%{$search}%");
                });
            })
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'status' => $user->status,
                'roles' => $user->roles->pluck('name'),
                'last_login_at' => $user->last_login_at?->toIso8601String(),
            ]);

        return Inertia::render('Settings/Users/Index', [
            'users' => $users,
            'filters' => $filters,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Settings/Users/Form', $this->formProps());
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated, $request): void {
            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'password' => $validated['password'],
                'pin_hash' => isset($validated['pin']) ? Hash::make($validated['pin']) : null,
                'status' => $validated['status'],
                'email_verified_at' => now(),
            ]);

            $user->roles()->sync($validated['role_ids']);
            $this->syncScopes($user, $validated);

            $this->audit->log(
                action: 'settings.users.created',
                entity: $user,
                after: [
                    'name' => $user->name,
                    'email' => $user->email,
                    'roles' => collect($request->selectedRoles())->pluck('name')->all(),
                ],
            );
        });

        return redirect('/settings/users')->with('success', 'Pengguna berhasil dibuat.');
    }

    public function edit(User $user): Response
    {
        return Inertia::render('Settings/Users/Form', [
            ...$this->formProps(),
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'status' => $user->status,
                'role_ids' => $user->roles->pluck('id'),
                'scope_type' => $user->scopes->contains('scope_type', UserScope::TYPE_COMPANY)
                    ? 'company'
                    : 'outlet',
                'outlet_ids' => $user->scopes
                    ->where('scope_type', UserScope::TYPE_OUTLET)
                    ->pluck('scope_id')
                    ->values(),
            ],
        ]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated, $user): void {
            $user->fill([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'status' => $validated['status'],
            ]);

            if (! empty($validated['password'])) {
                $user->password = $validated['password'];
            }

            if (! empty($validated['pin'])) {
                $user->pin_hash = Hash::make($validated['pin']);
            }

            $user->save();
            $this->audit->logModelChanges('settings.users.updated', $user);

            $user->roles()->sync($validated['role_ids']);
            $this->syncScopes($user, $validated);
        });

        return redirect('/settings/users')->with('success', 'Pengguna berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        DB::transaction(function () use ($user): void {
            $user->update(['status' => 'inactive']);
            $user->delete();

            $this->audit->log(
                action: 'settings.users.deactivated',
                entity: $user,
                before: ['name' => $user->name, 'email' => $user->email],
            );
        });

        return back()->with('success', 'Pengguna berhasil dinonaktifkan.');
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    protected function syncScopes(User $user, array $validated): void
    {
        $user->scopes()->delete();

        if ($validated['scope_type'] === 'company') {
            $user->scopes()->create([
                'scope_type' => UserScope::TYPE_COMPANY,
                'scope_id' => $this->context->company()->id,
            ]);

            return;
        }

        foreach ($validated['outlet_ids'] as $outletId) {
            $user->scopes()->create([
                'scope_type' => UserScope::TYPE_OUTLET,
                'scope_id' => $outletId,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function formProps(): array
    {
        return [
            'roles' => Role::query()
                ->availableForTenant($this->context->tenantId())
                ->orderBy('name')
                ->get(['id', 'name', 'slug']),
            'outlets' => Outlet::query()
                ->where('status', 'active')
                ->orderBy('name')
                ->get(['id', 'name', 'code']),
        ];
    }
}
