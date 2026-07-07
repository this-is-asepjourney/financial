<?php
use function Livewire\Volt\{state, computed};
use App\Models\Report;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

state([
    'period_start'  => now()->startOfMonth()->format('Y-m-d'),
    'period_end'    => now()->endOfMonth()->format('Y-m-d'),
    'report_type'   => 'monthly',
    'generating'    => false,
]);

$reports = computed(fn () => Report::with('generatedByUser')->latest()->get());

$generate = function () {
    $this->validate([
        'report_type'  => 'required|in:monthly,quarterly,annual',
        'period_start' => 'required|date',
        'period_end'   => 'required|date|after_or_equal:period_start',
    ]);

    Report::create([
        'type'         => $this->report_type,
        'period_start' => $this->period_start,
        'period_end'   => $this->period_end,
        'generated_by' => Auth::id(),
        'status'       => 'pending',
        'file_format'  => 'pdf',
    ]);

    session()->flash('success', 'Laporan sedang dibuat dan akan siap sebentar lagi.');
};

?>

<x-financial-layout>
    @section('page-title', 'Laporan')
    @section('page-subtitle', 'Generate dan unduh laporan keuangan')

    <div class="space-y-6">
        <!-- Generate Report Form -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700 p-6">
            <h3 class="font-semibold text-slate-800 dark:text-white mb-5">Generate Laporan Baru</h3>
            <form wire:submit="generate" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="text-xs font-medium text-slate-600 dark:text-slate-400 block mb-1.5">Tipe Laporan</label>
                    <select wire:model="report_type" class="w-full px-3 py-2.5 text-sm border border-slate-200 dark:border-slate-600 rounded-xl bg-white dark:bg-slate-900 text-slate-800 dark:text-white focus:ring-2 focus:ring-violet-500 outline-none">
                        <option value="monthly">Bulanan</option>
                        <option value="quarterly">Triwulanan</option>
                        <option value="annual">Tahunan</option>
                    </select>
                </div>
                <div>
                    <label class="text-xs font-medium text-slate-600 dark:text-slate-400 block mb-1.5">Periode Mulai</label>
                    <input wire:model="period_start" type="date" class="w-full px-3 py-2.5 text-sm border border-slate-200 dark:border-slate-600 rounded-xl bg-white dark:bg-slate-900 text-slate-800 dark:text-white focus:ring-2 focus:ring-violet-500 outline-none">
                </div>
                <div>
                    <label class="text-xs font-medium text-slate-600 dark:text-slate-400 block mb-1.5">Periode Selesai</label>
                    <input wire:model="period_end" type="date" class="w-full px-3 py-2.5 text-sm border border-slate-200 dark:border-slate-600 rounded-xl bg-white dark:bg-slate-900 text-slate-800 dark:text-white focus:ring-2 focus:ring-violet-500 outline-none">
                </div>
                <div class="sm:col-span-3">
                    <button type="submit" class="inline-flex items-center gap-2 bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-700 hover:to-indigo-700 text-white text-sm font-semibold px-6 py-2.5 rounded-xl shadow-md transition-all">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        Generate Laporan
                    </button>
                </div>
            </form>
        </div>

        @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl text-sm">{{ session('success') }}</div>
        @endif

        <!-- Report List -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700">
                <h3 class="font-semibold text-slate-800 dark:text-white">Riwayat Laporan</h3>
            </div>
            @if($this->reports->isEmpty())
            <div class="text-center py-12">
                <p class="text-slate-400 text-sm">Belum ada laporan yang dibuat</p>
            </div>
            @else
            <table class="w-full">
                <thead>
                    <tr class="border-b border-slate-100 dark:border-slate-700">
                        <th class="text-left text-xs font-semibold text-slate-500 uppercase px-6 py-3">Tipe</th>
                        <th class="text-left text-xs font-semibold text-slate-500 uppercase px-6 py-3">Periode</th>
                        <th class="text-left text-xs font-semibold text-slate-500 uppercase px-6 py-3">Dibuat Oleh</th>
                        <th class="text-center text-xs font-semibold text-slate-500 uppercase px-6 py-3">Status</th>
                        <th class="text-left text-xs font-semibold text-slate-500 uppercase px-6 py-3">Tanggal</th>
                        <th class="px-6 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50 dark:divide-slate-700/50">
                    @foreach($this->reports as $report)
                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/30 transition-colors">
                        <td class="px-6 py-4">
                            <span class="text-sm font-medium text-slate-700 dark:text-slate-300 capitalize">{{ $report->type }}</span>
                        </td>
                        <td class="px-6 py-4 text-sm text-slate-600 dark:text-slate-400">
                            {{ $report->period_start->format('d M Y') }} — {{ $report->period_end->format('d M Y') }}
                        </td>
                        <td class="px-6 py-4 text-sm text-slate-600 dark:text-slate-400">
                            {{ $report->generatedByUser?->name ?? '—' }}
                        </td>
                        <td class="px-6 py-4 text-center">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                {{ $report->status === 'completed' ? 'bg-emerald-50 text-emerald-700' : ($report->status === 'pending' ? 'bg-amber-50 text-amber-700' : ($report->status === 'processing' ? 'bg-blue-50 text-blue-700' : 'bg-red-50 text-red-700')) }}">
                                {{ ucfirst($report->status) }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-sm text-slate-500">{{ $report->created_at->diffForHumans() }}</td>
                        <td class="px-6 py-4">
                            @if($report->file_path && $report->status === 'completed')
                            <a href="{{ $report->download_url }}" target="_blank" class="text-violet-600 hover:text-violet-700 text-xs font-medium">Unduh</a>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            @endif
        </div>
    </div>
</x-financial-layout>
