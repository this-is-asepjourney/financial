<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Hitung skor kesehatan finansial tiap akhir bulan (1 pagi, hari pertama bulan baru)
Schedule::command('finance:health-score')
    ->monthlyOn(1, '01:00')
    ->withoutOverlapping()
    ->runInBackground()
    ->description('Calculate monthly financial health scores for all tenants');

// Generate laporan bulanan tiap hari ke-2 bulan baru (setelah health score selesai)
Schedule::command('finance:generate-report')
    ->monthlyOn(2, '02:00')
    ->withoutOverlapping()
    ->runInBackground()
    ->description('Generate monthly reports for all tenants');

// Bersihkan cache report yang gagal dan retry (tiap hari jam 6 pagi)
Schedule::command('queue:prune-failed --hours=168')
    ->daily()
    ->at('06:00');

