<?php

declare(strict_types=1);

namespace App\Domain\Audit;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Tenant\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Pencatat audit trail. Dipanggil dari action/service pada aktivitas
 * yang wajib audit (perubahan master, akses, transaksi kritis).
 */
class AuditLogger
{
    public function __construct(
        protected TenantContext $context,
        protected Request $request,
    ) {}

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public function log(
        string $action,
        Model|string|null $entity = null,
        ?string $entityId = null,
        ?array $before = null,
        ?array $after = null,
        ?string $reason = null,
        ?string $approvalReference = null,
    ): AuditLog {
        $user = $this->request->user();

        if ($entity instanceof Model) {
            $entityType = $entity->getMorphClass();
            $entityId = (string) $entity->getKey();
        } else {
            $entityType = $entity;
        }

        return AuditLog::query()->create([
            'tenant_id' => $this->context->tenantId() ?? $user?->tenant_id,
            'user_id' => $user?->id,
            'user_name' => $user?->name,
            'role_name' => $user?->roles->pluck('name')->implode(', '),
            'outlet_id' => $this->context->outlet()?->id,
            'device' => substr((string) $this->request->userAgent(), 0, 255),
            'ip_address' => $this->request->ip(),
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'before' => $before,
            'after' => $after,
            'reason' => $reason,
            'approval_reference' => $approvalReference,
            'created_at' => now(),
        ]);
    }

    /**
     * Catat perubahan model: hanya field yang berubah yang disimpan.
     */
    public function logModelChanges(string $action, Model $model, ?string $reason = null): ?AuditLog
    {
        $changes = collect($model->getChanges())
            ->except(['updated_at', 'password', 'pin_hash', 'remember_token']);

        $before = collect($model->getOriginal())
            ->only($changes->keys())
            ->except(['password', 'pin_hash', 'remember_token']);

        return $this->log(
            action: $action,
            entity: $model,
            before: $before->all(),
            after: $changes->all(),
            reason: $reason,
        );
    }
}
