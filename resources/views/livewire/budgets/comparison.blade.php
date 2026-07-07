<?php
use function Livewire\Volt\{state, computed};
use App\Models\Budget;
use App\Models\Transaction;
use App\Models\Category;
use Carbon\Carbon;

state([
    'monthA_month' => now()->subMonth()->month,
    'monthA_year'  => now()->subMonth()->year,
    'monthB_month' => now()->month,
    'monthB_year'  => now()->year,
]);

$budgetsA = computed(function () {
    return Budget::with('category')
        ->period($this->monthA_month, $this->monthA_year)
        ->get()
        ->keyBy('category_id');
});

$budgetsB = computed(function () {
    return Budget::with('category')
        ->period($this->monthB_month, $this->monthB_year)
        ->get()
        ->keyBy('category_id');
});

$allCategories = computed(function () {
    $idsA = $this->budgetsA->keys();
    $idsB = $this->budgetsB->keys();
    $allIds = $idsA->merge($idsB)->unique();
    return Category::whereIn('id', $allIds)->orderBy('name')->get()->keyBy('id');
});

$summaryA = computed(function () {
    $total = Transaction::expense()
        ->period($this->monthA_month, $this->monthA_year)
        ->sum('amount');
    return [
        'total_income'  => Transaction::income()->period($this->monthA_month, $this->monthA_year)->sum('amount'),
        'total_expense' => $total,
        'total_budget'  => $this->budgetsA->sum('planned_amount'),
    ];
});

$summaryB = computed(function () {
    $total = Transaction::expense()
        ->period($this->monthB_month, $this->monthB_year)
        ->sum('amount');
    return [
        'total_income'  => Transaction::income()->period($this->monthB_month, $this->monthB_year)->sum('amount'),
        'total_expense' => $total,
        'total_budget'  => $this->budgetsB->sum('planned_amount'),
    ];
});

$monthLabelA = computed(fn () => Carbon::create($this->monthA_year, $this->monthA_month)->translatedFormat('F Y'));
$monthLabelB = computed(fn () => Carbon::create($this->monthB_year, $this->monthB_month)->translatedFormat('F Y'));

?>

<x-financial-layout>
    @section('page-title', 'Perbandingan Budget')
    @section('page-subtitle', 'Bandingkan realisasi anggaran antar periode')

    <div class="space-y-6">
        <!-- Period Selectors -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-slate-100 dark:border-slate-700 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 uppercase mb-3">Periode A</p>
                <div class="flex gap-3">
                    <select wire:model.live="monthA_month" class="flex-1 text-sm border border-slate-200 dark:border-slate-600 rounded-xl bg-white dark:bg-slate-900 text-slate-700 dark:text-white px-3 py-2 focus:ring-2 focus:ring-violet-500 outline-none">
                        @for($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}">{{ Carbon\Carbon::create(2024, $m)->translatedFormat('F') }}</option>
                        @endfor
                    </select>
                    <select wire:model.live="monthA_year" class="w-28 text-sm border border-slate-200 dark:border-slate-600 rounded-xl bg-white dark:bg-slate-900 text-slate-700 dark:text-white px-3 py-2 focus:ring-2 focus:ring-violet-500 outline-none">
                        @for($y = now()->year; $y >= now()->year - 3; $y--)
                        <option value="{{ $y }}">{{ $y }}</option>
                        @endfor
                    </select>
                </div>
                <p class="text-lg font-bold text-slate-800 dark:text-white mt-3">{{ $this->monthLabelA }}</p>
            </div>

            <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-violet-200 dark:border-violet-700 shadow-sm ring-2 ring-violet-100 dark:ring-violet-900">
                <p class="text-xs font-semibold text-violet-500 uppercase mb-3">Periode B (Pembanding)</p>
                <div class="flex gap-3">
                    <select wire:model.live="monthB_month" class="flex-1 text-sm border border-slate-200 dark:border-slate-600 rounded-xl bg-white dark:bg-slate-900 text-slate-700 dark:text-white px-3 py-2 focus:ring-2 focus:ring-violet-500 outline-none">
                        @for($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}">{{ Carbon\Carbon::create(2024, $m)->translatedFormat('F') }}</option>
                        @endfor
                    </select>
                    <select wire:model.live="monthB_year" class="w-28 text-sm border border-slate-200 dark:border-slate-600 rounded-xl bg-white dark:bg-slate-900 text-slate-700 dark:text-white px-3 py-2 focus:ring-2 focus:ring-violet-500 outline-none">
                        @for($y = now()->year; $y >= now()->year - 3; $y--)
                        <option value="{{ $y }}">{{ $y }}</option>
                        @endfor
                    </select>
                </div>
                <p class="text-lg font-bold text-violet-700 dark:text-violet-300 mt-3">{{ $this->monthLabelB }}</p>
            </div>
        </div>

        <!-- Summary Comparison -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @php
            $metrics = [
                ['label' => 'Total Pemasukan', 'a' => $this->summaryA['total_income'], 'b' => $this->summaryB['total_income'], 'up_is_good' => true],
                ['label' => 'Total Pengeluaran', 'a' => $this->summaryA['total_expense'], 'b' => $this->summaryB['total_expense'], 'up_is_good' => false],
                ['label' => 'Total Budget', 'a' => $this->summaryA['total_budget'], 'b' => $this->summaryB['total_budget'], 'up_is_good' => null],
            ];
            @endphp
            @foreach($metrics as $metric)
            @php $diff = $metric['b'] - $metric['a']; $pct = $metric['a'] > 0 ? round(($diff / $metric['a']) * 100, 1) : 0; @endphp
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-slate-100 dark:border-slate-700 shadow-sm">
                <p class="text-xs text-slate-500 font-medium mb-3">{{ $metric['label'] }}</p>
                <div class="grid grid-cols-2 gap-2 mb-3">
                    <div>
                        <p class="text-xs text-slate-400">{{ $this->monthLabelA }}</p>
                        <p class="text-base font-bold text-slate-700 dark:text-slate-200">Rp {{ number_format($metric['a'], 0, ',', '.') }}</p>
                    </div>
                    <div class="border-l border-slate-100 dark:border-slate-700 pl-2">
                        <p class="text-xs text-slate-400">{{ $this->monthLabelB }}</p>
                        <p class="text-base font-bold text-violet-700 dark:text-violet-300">Rp {{ number_format($metric['b'], 0, ',', '.') }}</p>
                    </div>
                </div>
                @if($diff != 0)
                <div class="flex items-center gap-1 text-xs font-medium
                    @if($metric['up_is_good'] === null) text-slate-500
                    @elseif(($diff > 0) === $metric['up_is_good']) text-emerald-600
                    @else text-red-500
                    @endif">
                    @if($diff > 0)
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18"/></svg>
                    @else
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"/></svg>
                    @endif
                    {{ abs($pct) }}% (Rp {{ number_format(abs($diff), 0, ',', '.') }})
                </div>
                @endif
            </div>
            @endforeach
        </div>

        <!-- Category Comparison Table -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700">
                <h3 class="font-semibold text-slate-800 dark:text-white">Perbandingan per Kategori</h3>
                <p class="text-xs text-slate-400 mt-0.5">Budget yang direncanakan vs realisasi di kedua periode</p>
            </div>
            @if($this->allCategories->isEmpty())
            <div class="text-center py-12">
                <p class="text-slate-400 text-sm">Tidak ada budget untuk diperbandingkan di kedua periode ini.</p>
            </div>
            @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 dark:border-slate-700 bg-slate-50 dark:bg-slate-900/50">
                            <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 uppercase">Kategori</th>
                            <th class="text-right px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Budget A</th>
                            <th class="text-right px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Aktual A</th>
                            <th class="text-right px-4 py-3 text-xs font-semibold text-violet-500 uppercase">Budget B</th>
                            <th class="text-right px-4 py-3 text-xs font-semibold text-violet-500 uppercase">Aktual B</th>
                            <th class="text-right px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Selisih</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50 dark:divide-slate-700/50">
                        @foreach($this->allCategories as $catId => $category)
                        @php
                            $bA = $this->budgetsA->get($catId);
                            $bB = $this->budgetsB->get($catId);
                            $actualA = $bA?->actual_amount ?? 0;
                            $actualB = $bB?->actual_amount ?? 0;
                            $diff = $actualB - $actualA;
                        @endphp
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/30 transition-colors">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-2">
                                    <span class="text-base">{{ $category->icon ?? '📁' }}</span>
                                    <span class="text-sm font-medium text-slate-700 dark:text-slate-200">{{ $category->name }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-4 text-right text-slate-500 text-xs">
                                {{ $bA ? 'Rp ' . number_format($bA->planned_amount, 0, ',', '.') : '—' }}
                            </td>
                            <td class="px-4 py-4 text-right text-sm font-medium {{ $bA && $actualA > $bA->planned_amount ? 'text-red-500' : 'text-slate-700 dark:text-slate-200' }}">
                                Rp {{ number_format($actualA, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-4 text-right text-violet-400 text-xs">
                                {{ $bB ? 'Rp ' . number_format($bB->planned_amount, 0, ',', '.') : '—' }}
                            </td>
                            <td class="px-4 py-4 text-right text-sm font-medium {{ $bB && $actualB > $bB->planned_amount ? 'text-red-500' : 'text-violet-700 dark:text-violet-300' }}">
                                Rp {{ number_format($actualB, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-4 text-right">
                                @if($diff != 0)
                                <span class="text-xs font-semibold {{ $diff < 0 ? 'text-emerald-600' : 'text-red-500' }}">
                                    {{ $diff > 0 ? '+' : '' }}Rp {{ number_format($diff, 0, ',', '.') }}
                                </span>
                                @else
                                <span class="text-xs text-slate-400">—</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>
    </div>
</x-financial-layout>
