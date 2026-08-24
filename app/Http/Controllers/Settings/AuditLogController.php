<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Domain\Audit\Models\AuditLog;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'action', 'date_from', 'date_to']);

        $logs = AuditLog::query()
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('user_name', 'ilike', "%{$search}%")
                        ->orWhere('action', 'ilike', "%{$search}%")
                        ->orWhere('entity_type', 'ilike', "%{$search}%");
                });
            })
            ->when($filters['action'] ?? null, fn ($query, string $action) => $query->where('action', $action))
            ->when($filters['date_from'] ?? null, fn ($query, string $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($query, string $date) => $query->whereDate('created_at', '<=', $date))
            ->orderByDesc('created_at')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (AuditLog $log) => [
                'id' => $log->id,
                'created_at' => $log->created_at->toIso8601String(),
                'user_name' => $log->user_name,
                'role_name' => $log->role_name,
                'action' => $log->action,
                'entity_type' => $log->entity_type ? class_basename($log->entity_type) : null,
                'entity_id' => $log->entity_id,
                'before' => $log->before,
                'after' => $log->after,
                'reason' => $log->reason,
                'ip_address' => $log->ip_address,
            ]);

        $actions = AuditLog::query()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        return Inertia::render('Settings/Audit/Index', [
            'logs' => $logs,
            'filters' => $filters,
            'actions' => $actions,
        ]);
    }
}
