<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use App\Domain\Tenant\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OutletRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $context = app(TenantContext::class);
        $companyId = $context->company()?->id;

        return [
            'brand_id' => [
                'required',
                'uuid',
                Rule::exists('brands', 'id')->where('company_id', $companyId),
            ],
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:32',
                'alpha_num:ascii',
                Rule::unique('outlets', 'code')
                    ->where('company_id', $companyId)
                    ->ignore($this->route('outlet')?->id),
            ],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:128'],
            'phone' => ['nullable', 'string', 'max:32'],
            'timezone' => ['nullable', 'timezone:all'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ];
    }

    public function attributes(): array
    {
        return [
            'brand_id' => 'brand',
            'name' => 'nama outlet',
            'code' => 'kode',
        ];
    }
}
