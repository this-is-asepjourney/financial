<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Tenant database seeder — dijalankan untuk setiap tenant baru.
 * Jalankan: php artisan tenants:seed --class=TenantDatabaseSeeder
 */
class TenantDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            CategorySeeder::class,
        ]);
    }
}
