<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use App\Domain\Tenant\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BrandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $companyId = app(TenantContext::class)->company()?->id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:32',
                'alpha_num:ascii',
                Rule::unique('brands', 'code')
                    ->where('company_id', $companyId)
                    ->ignore($this->route('brand')?->id),
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama brand',
            'code' => 'kode',
        ];
    }
}
