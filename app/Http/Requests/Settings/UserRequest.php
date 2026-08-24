<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use App\Domain\Identity\Models\Role;
use App\Domain\Tenant\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $userId = $this->route('user')?->id;
        $tenantId = app(TenantContext::class)->tenantId();

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'phone' => ['nullable', 'string', 'max:32'],
            'password' => [$userId ? 'nullable' : 'required', 'string', 'min:8'],
            'pin' => ['nullable', 'string', 'digits_between:4,6'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'role_ids' => ['required', 'array', 'min:1'],
            'role_ids.*' => [
                Rule::exists('roles', 'id')->where(
                    fn ($query) => $query->where(function ($q) use ($tenantId): void {
                        $q->whereNull('tenant_id')->orWhere('tenant_id', $tenantId);
                    }),
                ),
            ],
            'scope_type' => ['required', Rule::in(['company', 'outlet'])],
            'outlet_ids' => ['required_if:scope_type,outlet', 'array'],
            'outlet_ids.*' => ['uuid', Rule::exists('outlets', 'id')->where('tenant_id', $tenantId)],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama',
            'email' => 'email',
            'password' => 'kata sandi',
            'pin' => 'PIN',
            'role_ids' => 'peran',
            'outlet_ids' => 'outlet',
        ];
    }

    /**
     * @return array<int, Role>
     */
    public function selectedRoles(): array
    {
        return Role::query()->findMany($this->validated('role_ids'))->all();
    }
}
