<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Domain\Audit\AuditLogger;
use App\Domain\Tenant\TenantContext;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CompanyController extends Controller
{
    public function __construct(
        protected TenantContext $context,
        protected AuditLogger $audit,
    ) {}

    public function edit(): Response
    {
        $company = $this->context->company();

        abort_if($company === null, 404);

        return Inertia::render('Settings/Company/Edit', [
            'company' => $company->only([
                'id', 'name', 'legal_name', 'tax_id', 'timezone',
                'currency', 'address', 'phone', 'email',
            ]),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $company = $this->context->company();

        abort_if($company === null, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'legal_name' => ['nullable', 'string', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:64'],
            'timezone' => ['required', 'timezone:all'],
            'currency' => ['required', 'string', 'size:3'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:255'],
        ]);

        DB::transaction(function () use ($company, $validated): void {
            $company->update($validated);

            $this->audit->logModelChanges('settings.company.updated', $company);
        });

        return back()->with('success', 'Profil perusahaan berhasil diperbarui.');
    }
}
