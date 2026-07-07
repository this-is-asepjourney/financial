<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Tenant;
use App\Models\Report;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

class GenerateMonthlyReport extends Command
{
    protected $signature = 'finance:generate-report
                            {--month= : Bulan laporan (default: bulan lalu)}
                            {--year= : Tahun laporan (default: tahun ini)}
                            {--tenant= : ID tenant tertentu (default: semua tenant)}
                            {--type=monthly : Tipe laporan: monthly|quarterly|annual}';

    protected $description = 'Generate laporan keuangan bulanan untuk semua tenant';

    public function handle(): int
    {
        $targetDate = Carbon::now()->subMonth();
        $month = (int) ($this->option('month') ?: $targetDate->month);
        $year  = (int) ($this->option('year')  ?: $targetDate->year);
        $type  = $this->option('type');

        $periodStart = Carbon::create($year, $month, 1)->startOfMonth();
        $periodEnd   = Carbon::create($year, $month, 1)->endOfMonth();

        $tenantId = $this->option('tenant');
        $tenants  = $tenantId
            ? Tenant::where('id', $tenantId)->get()
            : Tenant::all();

        if ($tenants->isEmpty()) {
            $this->error('Tidak ada tenant ditemukan.');
            return self::FAILURE;
        }

        $this->info("Generating laporan {$type} untuk {$month}/{$year}...");
        $bar = $this->output->createProgressBar($tenants->count());
        $bar->start();

        $success = 0;
        $failed  = 0;

        foreach ($tenants as $tenant) {
            try {
                tenancy()->initialize($tenant);

                // Create report record
                $report = Report::create([
                    'type'         => $type,
                    'period_start' => $periodStart,
                    'period_end'   => $periodEnd,
                    'status'       => 'processing',
                    'file_format'  => 'csv',
                    'generated_by' => null,
                ]);

                // Generate simple CSV report
                $transactions = Transaction::with('category')
                    ->dateRange($periodStart->format('Y-m-d'), $periodEnd->format('Y-m-d'))
                    ->orderBy('transaction_date')
                    ->get();

                $csv  = "Tanggal,Tipe,Kategori,Keterangan,Jumlah\n";
                $totalIncome  = 0;
                $totalExpense = 0;

                foreach ($transactions as $tx) {
                    $csv .= implode(',', [
                        $tx->transaction_date->format('d/m/Y'),
                        $tx->type === 'income' ? 'Pemasukan' : 'Pengeluaran',
                        $tx->category?->name ?? '-',
                        '"' . str_replace('"', '""', $tx->description ?? '') . '"',
                        number_format($tx->amount, 2, '.', ''),
                    ]) . "\n";

                    if ($tx->type === 'income') $totalIncome += $tx->amount;
                    else $totalExpense += $tx->amount;
                }

                $csv .= "\nTotal Pemasukan," . number_format($totalIncome, 2, '.', '') . "\n";
                $csv .= "Total Pengeluaran," . number_format($totalExpense, 2, '.', '') . "\n";
                $csv .= "Net Cashflow," . number_format($totalIncome - $totalExpense, 2, '.', '') . "\n";

                $filename = "reports/tenant_{$tenant->id}_{$type}_{$year}{$month}.csv";
                Storage::disk('local')->put($filename, $csv);

                $report->update([
                    'status'    => 'completed',
                    'file_path' => $filename,
                ]);

                $success++;
            } catch (\Exception $e) {
                $this->error(" Tenant {$tenant->id}: {$e->getMessage()}");
                if (isset($report)) {
                    $report->update(['status' => 'failed']);
                }
                $failed++;
            } finally {
                tenancy()->end();
            }
            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);
        $this->info("Selesai! {$success} berhasil, {$failed} gagal.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
