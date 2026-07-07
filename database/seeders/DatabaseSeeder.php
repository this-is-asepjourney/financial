<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Central database seeder — hanya untuk data tenant & domain.
 * Data tenant (user, kategori, role) di-seed via TenantSeeder atau command:
 *   php artisan tenants:seed --class=TenantDatabaseSeeder
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Central DB tidak butuh seed user/kategori
        // Tenant data di-seed saat tenant dibuat atau lewat:
        // php artisan tenants:seed --class=TenantDatabaseSeeder
        $this->command->info('Central database seeded. Use tenants:seed for tenant data.');
    }
}

