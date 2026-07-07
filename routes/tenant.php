<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

/*
|--------------------------------------------------------------------------
| Tenant Routes
|--------------------------------------------------------------------------
|
| Here you can register the tenant routes for your application.
| These routes are loaded by the TenantRouteServiceProvider.
|
| Feel free to customize them however you want. Good luck!
|
*/

Route::middleware([
    'web',
    InitializeTenancyByDomain::class,
    PreventAccessFromCentralDomains::class,
])->group(function () {
    // Redirect root ke login/dashboard
    Route::get('/', function () {
        return auth()->check()
            ? redirect()->route('dashboard')
            : redirect()->route('login');
    });

    Route::get('/impersonate/{token}', function ($token) {
        return \Stancl\Tenancy\Features\UserImpersonation::makeResponse($token);
    })->name('impersonate');

    Route::middleware(['auth', 'verified'])->group(function () {
        // Dashboard
        Route::view('dashboard', 'dashboard')->name('dashboard');

        // Transactions
        Route::get('transactions', function () {
            return view('livewire.transactions.index');
        })->name('transactions.index');

        Route::get('transactions/create', function () {
            return view('livewire.transactions.create');
        })->name('transactions.create');

        Route::get('transactions/{transaction}/edit', function (\App\Models\Transaction $transaction) {
            return view('livewire.transactions.create', ['id' => $transaction->id]);
        })->name('transactions.edit');

        Route::get('transactions/import', function () {
            return view('livewire.transactions.import');
        })->name('transactions.import');

        // Budgets
        Route::get('budgets', function () {
            return view('livewire.budgets.planner');
        })->name('budgets.index');

        Route::get('budgets/create', function () {
            return view('livewire.budgets.planner');
        })->name('budgets.create');

        Route::get('budgets/comparison', function () {
            return view('livewire.budgets.comparison');
        })->name('budgets.comparison');

        // Financial Health
        Route::get('health', function () {
            return view('livewire.health.index');
        })->name('health.index');

        // Reports
        Route::get('reports', function () {
            return view('livewire.reports.index');
        })->name('reports.index');

        // Categories
        Route::get('categories', function () {
            return view('livewire.settings.categories');
        })->name('categories.index');

        // Team
        Route::get('settings/team', function () {
            return view('livewire.settings.team');
        })->name('team.index');

        // Profile
        Route::view('profile', 'profile')->name('profile');
    });

    require base_path('routes/auth.php');
});

