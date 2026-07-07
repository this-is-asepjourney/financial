<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Tenant;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Hash;

class CreateTenantAdmin extends Command
{
    protected $signature = 'tenant:create-admin
                            {tenant : ID tenant}
                            {name : Nama lengkap admin}
                            {email : Email admin}
                            {--password= : Password (default: auto-generate)}';

    protected $description = 'Buat user admin (owner) untuk tenant yang ditentukan';

    public function handle(): int
    {
        $tenantId = $this->argument('tenant');
        $tenant = Tenant::find($tenantId);

        if (!$tenant) {
            $this->error("Tenant '{$tenantId}' tidak ditemukan.");
            return self::FAILURE;
        }

        $name     = $this->argument('name');
        $email    = $this->argument('email');
        $password = $this->option('password') ?: \Illuminate\Support\Str::random(12);

        // --- 1. Sinkronisasi ke Central Database ---
        $centralUser = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make($password),
                'email_verified_at' => now(),
            ]
        );

        // Attach tenant ke central user
        $centralUser->tenants()->syncWithoutDetaching([$tenantId]);

        // --- 2. Sinkronisasi ke Tenant Database ---
        tenancy()->initialize($tenant);

        try {
            if (User::where('email', $email)->exists()) {
                $this->error("Email '{$email}' sudah digunakan di tenant ini.");
                tenancy()->end();
                return self::FAILURE;
            }

            $user = User::create([
                'name'     => $name,
                'email'    => $email,
                'password' => Hash::make($password),
                'email_verified_at' => now(),
            ]);

            // Seed roles dulu kalau belum ada
            if (!Role::where('name', 'owner')->exists()) {
                $this->call('db:seed', ['--class' => 'RoleSeeder', '--force' => true]);
            }

            $user->assignRole('owner');

            tenancy()->end();

            $this->info("✅ Admin berhasil dibuat!");
            $this->table(['Field', 'Value'], [
                ['Tenant', $tenantId],
                ['Nama', $name],
                ['Email', $email],
                ['Password', $password],
                ['Role', 'owner'],
            ]);

            $this->warn("⚠️ Simpan password di atas sekarang — tidak akan ditampilkan lagi!");
        } catch (\Exception $e) {
            tenancy()->end();
            $this->error("Gagal: " . $e->getMessage());
            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
