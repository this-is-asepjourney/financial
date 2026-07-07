<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class CentralDashboardController extends Controller
{
    /**
     * Tampilkan daftar tenant milik user.
     */
    public function index()
    {
        $user = auth()->user();
        
        // Ambil semua tenant yang berhubungan dengan user ini
        $tenants = $user->tenants;

        return view('central.dashboard', compact('tenants'));
    }

    /**
     * Generate impersonation token dan redirect ke tenant domain.
     */
    public function impersonate(\App\Models\Tenant $tenant)
    {
        // Pastikan user memiliki akses ke tenant ini
        if (! auth()->user()->tenants->contains($tenant->id)) {
            abort(403, 'Anda tidak memiliki akses ke perusahaan ini.');
        }

        // Generate token impersonation (berlaku 60 detik)
        // Parameter: (tenant, user_id_di_tenant, redirect_url_di_tenant)
        $token = tenancy()->impersonate($tenant, auth()->id(), '/dashboard', 'web');

        // Redirect ke domain tenant dengan token
        $tenantDomain = $tenant->domains->first()->domain;
        
        // Buat URL absolute
        $url = "http://{$tenantDomain}/impersonate/{$token->token}";
        
        return redirect()->away($url);
    }
}
