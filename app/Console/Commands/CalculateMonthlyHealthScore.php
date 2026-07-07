<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Tenant;
use App\Services\FinancialHealthScoreService;
use Carbon\Carbon;

class CalculateMonthlyHealthScore extends Command
{
    protected $signature = 'finance:health-score
                            {--month= : Bulan yang dihitung (default: bulan lalu)}
                            {--year= : Tahun yang dihitung (default: tahun ini)}
                            {--tenant= : ID tenant tertentu (default: semua tenant)}';

    protected $description = 'Hitung skor kesehatan finansial bulanan untuk semua tenant';

    public function handle(): int
    {
        $targetDate = Carbon::now()->subMonth();
        $month = (int) ($this->option('month') ?: $targetDate->month);
        $year  = (int) ($this->option('year')  ?: $targetDate->year);

        $tenantId = $this->option('tenant');
        $tenants  = $tenantId
            ? Tenant::where('id', $tenantId)->get()
            : Tenant::all();

        if ($tenants->isEmpty()) {
            $this->error('Tidak ada tenant ditemukan.');
            return self::FAILURE;
        }

        $this->info("Menghitung skor kesehatan finansial untuk {$month}/{$year}...");
        $bar = $this->output->createProgressBar($tenants->count());
        $bar->start();

        $success = 0;
        $failed  = 0;

        foreach ($tenants as $tenant) {
            try {
                tenancy()->initialize($tenant);
                $score = app(FinancialHealthScoreService::class)->calculate($month, $year);
                $this->line(" Tenant <info>{$tenant->id}</info>: {$score->total_score}/100 ({$score->status_label})");
                $success++;
            } catch (\Exception $e) {
                $this->error(" Tenant {$tenant->id}: {$e->getMessage()}");
                $failed++;
            } finally {
                tenancy()->end();
            }
            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);
        $this->table(['Metric', 'Nilai'], [
            ['Berhasil', $success],
            ['Gagal', $failed],
            ['Total', $tenants->count()],
        ]);

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
