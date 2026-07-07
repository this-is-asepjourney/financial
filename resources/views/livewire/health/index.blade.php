<?php
use function Livewire\Volt\{state, computed};
use App\Models\FinancialHealthScore;
use App\Services\FinancialHealthScoreService;
use Carbon\Carbon;

state([
    'month' => now()->month,
    'year'  => now()->year,
    'calculating' => false,
]);

$score       = computed(fn () => FinancialHealthScore::period($this->month, $this->year)->first());
$history     = computed(fn () => FinancialHealthScore::orderByDesc('period_year')->orderByDesc('period_month')->limit(12)->get());
$monthName   = computed(fn () => Carbon::create($this->year, $this->month)->translatedFormat('F Y'));

$calculate = function () {
    $this->calculating = true;
    $score = app(FinancialHealthScoreService::class)->calculate($this->month, $this->year);
    $this->calculating = false;
    session()->flash('success', 'Skor kesehatan finansial berhasil dihitung!');
};

?>

<x-financial-layout>
    @section('page-title', 'Sehat Finansial')
    @section('page-subtitle', 'Pantau skor dan kesehatan keuangan Anda')

    <div class="space-y-6">
        <!-- Period & Calculate -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2 bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-1 shadow-sm">
                <button wire:click="$set('month', {{ $month == 1 ? 12 : $month - 1 }})" class="p-2 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-700 transition-colors">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                </button>
                <span class="px-4 text-sm font-semibold text-slate-700 dark:text-white min-w-36 text-center">{{ $this->monthName }}</span>
                <button wire:click="$set('month', {{ $month == 12 ? 1 : $month + 1 }})" class="p-2 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-700 transition-colors">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </button>
            </div>

            <button wire:click="calculate" wire:loading.attr="disabled"
                    class="inline-flex items-center gap-2 bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-700 hover:to-indigo-700 text-white text-sm font-semibold px-5 py-2.5 rounded-xl shadow-md transition-all disabled:opacity-60">
                <svg wire:loading.remove class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                <svg wire:loading class="w-4 h-4 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                Hitung Skor
            </button>
        </div>

        @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl text-sm">{{ session('success') }}</div>
        @endif

        @if($this->score)
        <!-- Score Card -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <!-- Main Score -->
            <div class="lg:col-span-1 rounded-2xl p-8 text-white shadow-lg text-center
                @if($this->score->status_label === 'Sehat') bg-gradient-to-br from-emerald-500 to-teal-600
                @elseif($this->score->status_label === 'Waspada') bg-gradient-to-br from-amber-500 to-orange-600
                @else bg-gradient-to-br from-red-500 to-rose-600
                @endif">
                <div class="text-5xl mb-3">{{ $this->score->status_emoji }}</div>
                <div class="text-6xl font-black mb-2">{{ $this->score->total_score }}</div>
                <div class="text-white/70 text-sm mb-1">dari 100 poin</div>
                <div class="text-xl font-bold">{{ $this->score->status_label }}</div>
                <div class="text-white/70 text-xs mt-2">{{ $this->monthName }}</div>
            </div>

            <!-- Metrics -->
            <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-3 gap-4">
                <!-- Cash Flow Ratio -->
                <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 shadow-sm border border-slate-100 dark:border-slate-700">
                    <div class="flex items-center gap-2 mb-3">
                        <div class="w-8 h-8 bg-blue-50 dark:bg-blue-900/30 rounded-lg flex items-center justify-center">
                            <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                        </div>
                        <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Cash Flow</span>
                    </div>
                    <p class="text-2xl font-bold text-slate-800 dark:text-white">{{ number_format($this->score->cash_flow_ratio, 2) }}</p>
                    <p class="text-xs text-slate-400 mt-1">Pemasukan / Pengeluaran</p>
                    <p class="text-xs mt-2 {{ $this->score->cash_flow_ratio >= 1.2 ? 'text-emerald-600' : ($this->score->cash_flow_ratio >= 1.0 ? 'text-amber-600' : 'text-red-500') }}">
                        {{ $this->score->cash_flow_ratio >= 1.2 ? '✓ Baik (≥ 1.2)' : ($this->score->cash_flow_ratio >= 1.0 ? '⚠ Cukup (≥ 1.0)' : '✗ Perlu Perhatian') }}
                    </p>
                </div>

                <!-- Savings Rate -->
                <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 shadow-sm border border-slate-100 dark:border-slate-700">
                    <div class="flex items-center gap-2 mb-3">
                        <div class="w-8 h-8 bg-emerald-50 dark:bg-emerald-900/30 rounded-lg flex items-center justify-center">
                            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        </div>
                        <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Tabungan</span>
                    </div>
                    <p class="text-2xl font-bold text-slate-800 dark:text-white">{{ number_format($this->score->savings_rate * 100, 1) }}%</p>
                    <p class="text-xs text-slate-400 mt-1">Tingkat tabungan</p>
                    <p class="text-xs mt-2 {{ $this->score->savings_rate >= 0.20 ? 'text-emerald-600' : ($this->score->savings_rate >= 0.10 ? 'text-amber-600' : 'text-red-500') }}">
                        {{ $this->score->savings_rate >= 0.20 ? '✓ Ideal (≥ 20%)' : ($this->score->savings_rate >= 0.10 ? '⚠ Cukup (≥ 10%)' : '✗ Di bawah target') }}
                    </p>
                </div>

                <!-- Summary -->
                <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 shadow-sm border border-slate-100 dark:border-slate-700">
                    <div class="flex items-center gap-2 mb-3">
                        <div class="w-8 h-8 bg-violet-50 dark:bg-violet-900/30 rounded-lg flex items-center justify-center">
                            <svg class="w-4 h-4 text-violet-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                        </div>
                        <span class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Ringkasan</span>
                    </div>
                    <div class="space-y-1 text-xs text-slate-600 dark:text-slate-300">
                        <div class="flex justify-between">
                            <span class="text-slate-400">Pemasukan:</span>
                            <span class="font-medium text-emerald-600">Rp {{ number_format($this->score->total_income, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-400">Pengeluaran:</span>
                            <span class="font-medium text-red-500">Rp {{ number_format($this->score->total_expense, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between pt-1 border-t border-slate-100 dark:border-slate-700">
                            <span class="text-slate-400">Net:</span>
                            <span class="font-bold {{ $this->score->total_income >= $this->score->total_expense ? 'text-blue-600' : 'text-orange-500' }}">
                                Rp {{ number_format($this->score->total_income - $this->score->total_expense, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @else
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700 shadow-sm p-16 text-center">
            <div class="w-16 h-16 bg-violet-50 dark:bg-violet-900/30 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-violet-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
            </div>
            <h3 class="text-lg font-semibold text-slate-800 dark:text-white mb-1">Skor Belum Dihitung</h3>
            <p class="text-slate-400 text-sm mb-4">Klik "Hitung Skor" untuk menghitung skor kesehatan finansial bulan ini.</p>
        </div>
        @endif

        <!-- Score History -->
        @if($this->history->count() > 0)
        <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700">
                <h3 class="font-semibold text-slate-800 dark:text-white">Riwayat Skor (12 Bulan Terakhir)</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-slate-100 dark:border-slate-700">
                            <th class="text-left text-xs font-semibold text-slate-500 uppercase px-6 py-3">Periode</th>
                            <th class="text-right text-xs font-semibold text-slate-500 uppercase px-6 py-3">Skor</th>
                            <th class="text-center text-xs font-semibold text-slate-500 uppercase px-6 py-3">Status</th>
                            <th class="text-right text-xs font-semibold text-slate-500 uppercase px-6 py-3">Cash Flow</th>
                            <th class="text-right text-xs font-semibold text-slate-500 uppercase px-6 py-3">Savings Rate</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50 dark:divide-slate-700/50">
                        @foreach($this->history as $h)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/30 transition-colors">
                            <td class="px-6 py-3 text-sm text-slate-700 dark:text-slate-300">
                                {{ Carbon\Carbon::create($h->period_year, $h->period_month)->translatedFormat('F Y') }}
                            </td>
                            <td class="px-6 py-3 text-right">
                                <span class="text-sm font-bold {{ $h->status_label === 'Sehat' ? 'text-emerald-600' : ($h->status_label === 'Waspada' ? 'text-amber-600' : 'text-red-500') }}">
                                    {{ $h->total_score }}
                                </span>
                            </td>
                            <td class="px-6 py-3 text-center">
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium
                                    {{ $h->status_label === 'Sehat' ? 'bg-emerald-50 text-emerald-700' : ($h->status_label === 'Waspada' ? 'bg-amber-50 text-amber-700' : 'bg-red-50 text-red-700') }}">
                                    {{ $h->status_emoji }} {{ $h->status_label }}
                                </span>
                            </td>
                            <td class="px-6 py-3 text-right text-sm text-slate-600 dark:text-slate-300">{{ number_format($h->cash_flow_ratio, 2) }}x</td>
                            <td class="px-6 py-3 text-right text-sm text-slate-600 dark:text-slate-300">{{ number_format($h->savings_rate * 100, 1) }}%</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>
</x-financial-layout>
