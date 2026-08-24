<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;

class RoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
            'permission_keys' => ['required', 'array', 'min:1'],
            'permission_keys.*' => ['string', 'exists:permissions,key'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama peran',
            'permission_keys' => 'permission',
        ];
    }
}
