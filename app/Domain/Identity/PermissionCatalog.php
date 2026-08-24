<?php

declare(strict_types=1);

namespace App\Domain\Identity;

/**
 * Katalog permission aplikasi. Permission baru dari modul berikutnya
 * ditambahkan di sini agar seeder dan pengecekan akses konsisten.
 */
class PermissionCatalog
{
    /**
     * @return array<int, array{key: string, module: string, label: string, is_sensitive?: bool}>
     */
    public static function all(): array
    {
        return [
            // Dashboard
            ['key' => 'dashboard.view', 'module' => 'dashboard', 'label' => 'Lihat dashboard'],

            // Pengaturan — Perusahaan
            ['key' => 'settings.company.view', 'module' => 'settings', 'label' => 'Lihat profil perusahaan'],
            ['key' => 'settings.company.update', 'module' => 'settings', 'label' => 'Ubah profil perusahaan'],

            // Pengaturan — Pengguna
            ['key' => 'settings.users.view', 'module' => 'settings', 'label' => 'Lihat pengguna'],
            ['key' => 'settings.users.manage', 'module' => 'settings', 'label' => 'Kelola pengguna'],

            // Pengaturan — Peran
            ['key' => 'settings.roles.view', 'module' => 'settings', 'label' => 'Lihat peran'],
            ['key' => 'settings.roles.manage', 'module' => 'settings', 'label' => 'Kelola peran'],

            // Pengaturan — Brand
            ['key' => 'settings.brands.view', 'module' => 'settings', 'label' => 'Lihat brand'],
            ['key' => 'settings.brands.manage', 'module' => 'settings', 'label' => 'Kelola brand'],

            // Pengaturan — Outlet
            ['key' => 'settings.outlets.view', 'module' => 'settings', 'label' => 'Lihat outlet'],
            ['key' => 'settings.outlets.manage', 'module' => 'settings', 'label' => 'Kelola outlet'],

            // Audit
            ['key' => 'audit.view', 'module' => 'audit', 'label' => 'Lihat audit trail', 'is_sensitive' => true],
        ];
    }

    /**
     * Role sistem default beserta permission bawaannya.
     * '*' berarti seluruh permission pada katalog.
     *
     * @return array<string, array{name: string, permissions: array<int, string>|string}>
     */
    public static function systemRoles(): array
    {
        $viewOnly = [
            'dashboard.view',
            'settings.company.view',
            'settings.users.view',
            'settings.roles.view',
            'settings.brands.view',
            'settings.outlets.view',
        ];

        $managerial = [
            'dashboard.view',
            'settings.company.view',
            'settings.users.view',
            'settings.users.manage',
            'settings.brands.view',
            'settings.outlets.view',
            'audit.view',
        ];

        return [
            'owner' => ['name' => 'Owner', 'permissions' => '*'],
            'director' => ['name' => 'Director / General Manager', 'permissions' => '*'],
            'area_manager' => ['name' => 'Area Manager', 'permissions' => $managerial],
            'outlet_manager' => ['name' => 'Outlet Manager', 'permissions' => $managerial],
            'supervisor' => ['name' => 'Supervisor', 'permissions' => ['dashboard.view']],
            'cashier' => ['name' => 'Cashier', 'permissions' => ['dashboard.view']],
            'waiter' => ['name' => 'Waiter / Service', 'permissions' => ['dashboard.view']],
            'kitchen' => ['name' => 'Kitchen', 'permissions' => ['dashboard.view']],
            'kitchen_lead' => ['name' => 'Kitchen Lead', 'permissions' => ['dashboard.view']],
            'warehouse' => ['name' => 'Warehouse / Inventory', 'permissions' => ['dashboard.view']],
            'purchasing' => ['name' => 'Purchasing', 'permissions' => ['dashboard.view']],
            'finance' => ['name' => 'Finance / Accounting', 'permissions' => ['dashboard.view']],
            'hr_admin' => ['name' => 'HR / Admin', 'permissions' => ['dashboard.view']],
            'auditor' => ['name' => 'Auditor', 'permissions' => [...$viewOnly, 'audit.view']],
            'viewer' => ['name' => 'Viewer / External Accountant', 'permissions' => $viewOnly],
        ];
    }
}
