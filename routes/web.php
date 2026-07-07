<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Central Domain Routes (localhost, 127.0.0.1)
|--------------------------------------------------------------------------
| These routes are accessible from the central domain only.
| Tenant routes are defined in routes/tenant.php
*/

// Landing page — halaman utama central domain
foreach (config('tenancy.central_domains', []) as $domain) {
    Route::domain($domain)->group(function () {
        Route::get('/', function () {
            return view('welcome');
        })->name('central.welcome');
    });
}


