<?php
use function Livewire\Volt\{state, computed, mount};
use App\Models\Transaction;
use App\Models\Budget;
use App\Models\FinancialHealthScore;
use App\Services\CashflowAnalyzerService;
use Carbon\Carbon;

state([
    'month' => now()->month,
    'year'  => now()->year,
]);

$summary = computed(function () {
    return app(CashflowAnalyzerService::class)->getMonthlySummary($this->month, $this->year);
});

$healthScore = computed(function () {
    return FinancialHealthScore::period($this->month, $this->year)->first();
});

$recentTransactions = computed(function () {
    return Transaction::with('category')
        ->period($this->month, $this->year)
        ->latest('transaction_date')
        ->limit(8)
        ->get();
});

$topExpenses = computed(function () {
    return app(CashflowAnalyzerService::class)->getTopExpenseCategories($this->month, $this->year, 5);
});

$budgetProgress = computed(function () {
    return Budget::with('category')
        ->period($this->month, $this->year)
        ->whereIn('status', ['active', 'approved'])
        ->get()
        ->take(5);
});

$monthlyTrend = computed(function () {
    return app(CashflowAnalyzerService::class)->getMonthlyTrend(6);
});

$monthName = computed(fn () => Carbon::create($this->year, $this->month)->translatedFormat('F Y'));

?>

<x-financial-layout>
    @section('page-title', 'Dashboard')
    @section('page-subtitle', 'Ringkasan keuangan Anda')

    <div class="space-y-6">
        <!-- Period Selector -->
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2 bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 p-1 shadow-sm">
                <button wire:click="$set('month', {{ $this->month == 1 ? 12 : $this->month - 1 }})" 
                        wire:click.prevent
                        class="p-2 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-700 transition-colors">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                </button>
                <span class="px-4 py-1 text-sm font-semibold text-slate-700 dark:text-white min-w-32 text-center">{{ $this->monthName }}</span>
                <button wire:click="$set('month', {{ $this->month == 12 ? 1 : $this->month + 1 }})"
                        class="p-2 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-700 transition-colors">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </button>
            </div>

            <a href="{{ route('transactions.create') }}" 
               class="inline-flex items-center gap-2 bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-700 hover:to-indigo-700 text-white text-sm font-semibold px-5 py-2.5 rounded-xl shadow-md hover:shadow-lg transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Transaksi
            </a>
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
            <!-- Total Pemasukan -->
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 shadow-sm border border-slate-100 dark:border-slate-700 card-hover">
                <div class="flex items-center justify-between mb-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 flex items-center justify-center">
                        <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 11l5-5m0 0l5 5m-5-5v12"/></svg>
                    </div>
                    <span class="text-xs font-medium text-emerald-600 bg-emerald-50 dark:bg-emerald-900/30 px-2.5 py-1 rounded-full">Pemasukan</span>
                </div>
                <p class="text-2xl font-bold text-slate-800 dark:text-white">Rp {{ number_format($this->summary['total_income'], 0, ',', '.') }}</p>
                <p class="text-xs text-slate-400 mt-1">{{ $this->monthName }}</p>
            </div>

            <!-- Total Pengeluaran -->
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 shadow-sm border border-slate-100 dark:border-slate-700 card-hover">
                <div class="flex items-center justify-between mb-3">
                    <div class="w-10 h-10 rounded-xl bg-red-50 dark:bg-red-900/30 flex items-center justify-center">
                        <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 13l-5 5m0 0l-5-5m5 5V6"/></svg>
                    </div>
                    <span class="text-xs font-medium text-red-500 bg-red-50 dark:bg-red-900/30 px-2.5 py-1 rounded-full">Pengeluaran</span>
                </div>
                <p class="text-2xl font-bold text-slate-800 dark:text-white">Rp {{ number_format($this->summary['total_expense'], 0, ',', '.') }}</p>
                <p class="text-xs text-slate-400 mt-1">{{ $this->monthName }}</p>
            </div>

            <!-- Net Cashflow -->
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 shadow-sm border border-slate-100 dark:border-slate-700 card-hover">
                <div class="flex items-center justify-between mb-3">
                    <div class="w-10 h-10 rounded-xl {{ $this->summary['is_positive'] ? 'bg-blue-50 dark:bg-blue-900/30' : 'bg-orange-50 dark:bg-orange-900/30' }} flex items-center justify-center">
                        <svg class="w-5 h-5 {{ $this->summary['is_positive'] ? 'text-blue-600' : 'text-orange-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                    </div>
                    <span class="text-xs font-medium {{ $this->summary['is_positive'] ? 'text-blue-600 bg-blue-50 dark:bg-blue-900/30' : 'text-orange-500 bg-orange-50 dark:bg-orange-900/30' }} px-2.5 py-1 rounded-full">Net</span>
                </div>
                <p class="text-2xl font-bold {{ $this->summary['is_positive'] ? 'text-slate-800 dark:text-white' : 'text-orange-500' }}">
                    {{ $this->summary['is_positive'] ? '' : '-' }}Rp {{ number_format(abs($this->summary['net_cashflow']), 0, ',', '.') }}
                </p>
                <p class="text-xs text-slate-400 mt-1">Arus kas bersih</p>
            </div>

            <!-- Health Score -->
            <div class="rounded-2xl p-5 shadow-sm border card-hover
                @if($this->healthScore)
                    @if($this->healthScore->status_label === 'Sehat') bg-gradient-to-br from-emerald-500 to-teal-600 border-emerald-400
                    @elseif($this->healthScore->status_label === 'Waspada') bg-gradient-to-br from-amber-500 to-orange-600 border-amber-400
                    @else bg-gradient-to-br from-red-500 to-rose-600 border-red-400
                    @endif
                @else bg-gradient-to-br from-slate-400 to-slate-600 border-slate-300
                @endif">
                <div class="flex items-center justify-between mb-3">
                    <div class="w-10 h-10 rounded-xl bg-white/20 flex items-center justify-center">
                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
                    </div>
                    <span class="text-xs font-medium text-white/80 bg-white/20 px-2.5 py-1 rounded-full">Skor Finansial</span>
                </div>
                @if($this->healthScore)
                <p class="text-2xl font-bold text-white">{{ $this->healthScore->total_score }}/100</p>
                <p class="text-xs text-white/80 mt-1">{{ $this->healthScore->status_emoji }} {{ $this->healthScore->status_label }}</p>
                @else
                <p class="text-2xl font-bold text-white">—</p>
                <p class="text-xs text-white/80 mt-1">Belum dihitung</p>
                @endif
            </div>
        </div>

        <!-- Main content grid -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Trend Chart (Placeholder) -->
            <div class="lg:col-span-2 bg-white dark:bg-slate-800 rounded-2xl p-6 shadow-sm border border-slate-100 dark:border-slate-700">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="font-semibold text-slate-800 dark:text-white">Tren Cashflow 6 Bulan</h3>
                </div>
                <div class="space-y-3">
                    @foreach($this->monthlyTrend as $data)
                    <div>
                        <div class="flex items-center justify-between text-xs text-slate-500 mb-1">
                            <span>{{ $data['month'] }}</span>
                            <span class="text-slate-700 dark:text-slate-300 font-medium">Rp {{ number_format($data['total_income'] - $data['total_expense'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex gap-1 h-2">
                            <div class="bg-emerald-400 rounded-full" style="width: {{ $data['total_income'] > 0 ? min(100, ($data['total_income'] / (max(collect($this->monthlyTrend)->max('total_income'), 1))) * 100) : 0 }}%"></div>
                            <div class="bg-red-400 rounded-full" style="width: {{ $data['total_expense'] > 0 ? min(100, ($data['total_expense'] / (max(collect($this->monthlyTrend)->max('total_expense'), 1))) * 100) : 0 }}%"></div>
                        </div>
                    </div>
                    @endforeach
                    <div class="flex items-center gap-4 pt-2">
                        <div class="flex items-center gap-1.5"><div class="w-3 h-3 rounded-full bg-emerald-400"></div><span class="text-xs text-slate-500">Pemasukan</span></div>
                        <div class="flex items-center gap-1.5"><div class="w-3 h-3 rounded-full bg-red-400"></div><span class="text-xs text-slate-500">Pengeluaran</span></div>
                    </div>
                </div>
            </div>

            <!-- Top Expenses -->
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-6 shadow-sm border border-slate-100 dark:border-slate-700">
                <h3 class="font-semibold text-slate-800 dark:text-white mb-4">Top Pengeluaran</h3>
                @if($this->topExpenses->isEmpty())
                    <p class="text-slate-400 text-sm text-center py-8">Belum ada data pengeluaran</p>
                @else
                <div class="space-y-4">
                    @foreach($this->topExpenses as $expense)
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-sm text-slate-700 dark:text-slate-300 truncate max-w-28">{{ $expense->category->name ?? 'N/A' }}</span>
                            <span class="text-xs font-semibold text-slate-700 dark:text-white">Rp {{ number_format($expense->total, 0, ',', '.') }}</span>
                        </div>
                        @php
                            $maxTotal = $this->topExpenses->max('total');
                            $pct = $maxTotal > 0 ? ($expense->total / $maxTotal) * 100 : 0;
                        @endphp
                        <div class="w-full bg-slate-100 dark:bg-slate-700 rounded-full h-1.5">
                            <div class="h-1.5 rounded-full bg-gradient-to-r from-red-400 to-rose-500" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>
                    @endforeach
                </div>
                @endif
            </div>
        </div>

        <!-- Budget Progress & Recent Transactions -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Budget Progress -->
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-6 shadow-sm border border-slate-100 dark:border-slate-700">
                <div class="flex items-center justify-between mb-5">
                    <h3 class="font-semibold text-slate-800 dark:text-white">Progress Budget</h3>
                    <a href="{{ route('budgets.index') }}" class="text-xs text-violet-600 hover:text-violet-700 font-medium">Lihat Semua →</a>
                </div>
                @if($this->budgetProgress->isEmpty())
                    <div class="text-center py-8">
                        <p class="text-slate-400 text-sm">Belum ada budget aktif</p>
                        <a href="{{ route('budgets.create') }}" class="text-violet-600 text-xs hover:underline mt-1 block">+ Buat Budget</a>
                    </div>
                @else
                <div class="space-y-4">
                    @foreach($this->budgetProgress as $budget)
                    @php $pct = $budget->progress_percent; @endphp
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <span class="text-sm font-medium text-slate-700 dark:text-slate-300">{{ $budget->category->name }}</span>
                            <span class="text-xs text-slate-500">{{ $pct }}%</span>
                        </div>
                        <div class="w-full bg-slate-100 dark:bg-slate-700 rounded-full h-2">
                            <div class="h-2 rounded-full transition-all duration-500
                                {{ $pct >= 90 ? 'bg-gradient-to-r from-red-400 to-rose-500' : ($pct >= 70 ? 'bg-gradient-to-r from-amber-400 to-orange-500' : 'bg-gradient-to-r from-violet-500 to-indigo-500') }}" 
                                style="width: {{ min(100, $pct) }}%"></div>
                        </div>
                        <div class="flex justify-between text-xs text-slate-400 mt-1">
                            <span>Rp {{ number_format($budget->actual_amount, 0, ',', '.') }} terpakai</span>
                            <span>dari Rp {{ number_format($budget->planned_amount, 0, ',', '.') }}</span>
                        </div>
                    </div>
                    @endforeach
                </div>
                @endif
            </div>

            <!-- Recent Transactions -->
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-6 shadow-sm border border-slate-100 dark:border-slate-700">
                <div class="flex items-center justify-between mb-5">
                    <h3 class="font-semibold text-slate-800 dark:text-white">Transaksi Terbaru</h3>
                    <a href="{{ route('transactions.index') }}" class="text-xs text-violet-600 hover:text-violet-700 font-medium">Lihat Semua →</a>
                </div>
                @if($this->recentTransactions->isEmpty())
                    <div class="text-center py-8">
                        <p class="text-slate-400 text-sm">Belum ada transaksi</p>
                        <a href="{{ route('transactions.create') }}" class="text-violet-600 text-xs hover:underline mt-1 block">+ Tambah Transaksi</a>
                    </div>
                @else
                <div class="space-y-3">
                    @foreach($this->recentTransactions as $transaction)
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl flex items-center justify-center text-sm flex-shrink-0" 
                             style="background-color: {{ $transaction->category->color ?? '#6366f1' }}22;">
                            <span>{{ $transaction->category->icon ?? '💰' }}</span>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-slate-700 dark:text-slate-200 truncate">{{ $transaction->description ?: $transaction->category->name }}</p>
                            <p class="text-xs text-slate-400">{{ $transaction->transaction_date->translatedFormat('d M') }} · {{ $transaction->category->name }}</p>
                        </div>
                        <span class="text-sm font-semibold flex-shrink-0 {{ $transaction->type === 'income' ? 'text-emerald-600' : 'text-red-500' }}">
                            {{ $transaction->type === 'income' ? '+' : '-' }}Rp {{ number_format($transaction->amount, 0, ',', '.') }}
                        </span>
                    </div>
                    @endforeach
                </div>
                @endif
            </div>
        </div>
    </div>
</x-financial-layout>
