<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            // Transactions
            'transactions.view', 'transactions.create', 'transactions.edit', 'transactions.delete',
            // Budgets
            'budgets.view', 'budgets.create', 'budgets.edit', 'budgets.delete', 'budgets.approve',
            // Reports
            'reports.view', 'reports.create', 'reports.export',
            // Categories
            'categories.view', 'categories.create', 'categories.edit', 'categories.delete',
            // Team / Settings
            'settings.manage', 'team.manage',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        // Roles
        $owner = Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web']);
        $owner->syncPermissions(Permission::all());

        $financeStaff = Role::firstOrCreate(['name' => 'finance_staff', 'guard_name' => 'web']);
        $financeStaff->syncPermissions([
            'transactions.view', 'transactions.create', 'transactions.edit',
            'budgets.view', 'budgets.create', 'budgets.edit',
            'categories.view', 'reports.view',
        ]);

        $viewer = Role::firstOrCreate(['name' => 'viewer', 'guard_name' => 'web']);
        $viewer->syncPermissions([
            'transactions.view', 'budgets.view', 'reports.view', 'categories.view',
        ]);

        $auditor = Role::firstOrCreate(['name' => 'auditor', 'guard_name' => 'web']);
        $auditor->syncPermissions([
            'transactions.view', 'budgets.view', 'reports.view', 'reports.export', 'categories.view',
        ]);
    }
}
