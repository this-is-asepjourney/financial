<?php
use function Livewire\Volt\{state, computed, mount};
use App\Models\Transaction;
use App\Models\Category;
use Livewire\WithPagination;

state([
    'month'      => now()->month,
    'year'       => now()->year,
    'type'       => '',
    'category_id'=> '',
    'search'     => '',
    'deleteId'   => null,
]);

$transactions = computed(function () {
    return Transaction::with('category', 'user')
        ->when($this->month && $this->year, fn($q) => $q->period($this->month, $this->year))
        ->when($this->type, fn($q) => $q->where('type', $this->type))
        ->when($this->category_id, fn($q) => $q->where('category_id', $this->category_id))
        ->when($this->search, fn($q) => $q->where('description', 'like', "%{$this->search}%"))
        ->latest('transaction_date')
        ->paginate(15);
});

$categories = computed(fn() => Category::active()->orderBy('type')->orderBy('name')->get());

$delete = function (int $id) {
    Transaction::findOrFail($id)->delete();
    $this->deleteId = null;
    session()->flash('success', 'Transaksi berhasil dihapus.');
};

?>

<x-financial-layout>
    @section('page-title', 'Transaksi')
    @section('page-subtitle', 'Kelola semua transaksi keuangan')

    <div class="space-y-5">
        <!-- Header Actions -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-3">
                <!-- Search -->
                <div class="relative">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari transaksi..." 
                           class="pl-9 pr-4 py-2 text-sm border border-slate-200 dark:border-slate-600 rounded-xl bg-white dark:bg-slate-800 text-slate-700 dark:text-white focus:ring-2 focus:ring-violet-500 focus:border-transparent outline-none w-60">
                </div>

                <!-- Type Filter -->
                <select wire:model.live="type" class="text-sm border border-slate-200 dark:border-slate-600 rounded-xl bg-white dark:bg-slate-800 text-slate-700 dark:text-white px-3 py-2 focus:ring-2 focus:ring-violet-500 outline-none">
                    <option value="">Semua Tipe</option>
                    <option value="income">Pemasukan</option>
                    <option value="expense">Pengeluaran</option>
                </select>

                <!-- Category Filter -->
                <select wire:model.live="category_id" class="text-sm border border-slate-200 dark:border-slate-600 rounded-xl bg-white dark:bg-slate-800 text-slate-700 dark:text-white px-3 py-2 focus:ring-2 focus:ring-violet-500 outline-none">
                    <option value="">Semua Kategori</option>
                    @foreach($this->categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>

            <a href="{{ route('transactions.create') }}" 
               class="inline-flex items-center gap-2 bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-700 hover:to-indigo-700 text-white text-sm font-semibold px-5 py-2.5 rounded-xl shadow-md transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Transaksi
            </a>
        </div>

        @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl text-sm">
            {{ session('success') }}
        </div>
        @endif

        <!-- Table -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700 overflow-hidden">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-slate-100 dark:border-slate-700">
                        <th class="text-left text-xs font-semibold text-slate-500 uppercase tracking-wider px-6 py-4">Tanggal</th>
                        <th class="text-left text-xs font-semibold text-slate-500 uppercase tracking-wider px-6 py-4">Keterangan</th>
                        <th class="text-left text-xs font-semibold text-slate-500 uppercase tracking-wider px-6 py-4">Kategori</th>
                        <th class="text-left text-xs font-semibold text-slate-500 uppercase tracking-wider px-6 py-4">Tipe</th>
                        <th class="text-right text-xs font-semibold text-slate-500 uppercase tracking-wider px-6 py-4">Jumlah</th>
                        <th class="px-6 py-4"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50 dark:divide-slate-700/50">
                    @forelse($this->transactions as $transaction)
                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/30 transition-colors">
                        <td class="px-6 py-4 text-sm text-slate-600 dark:text-slate-300 whitespace-nowrap">
                            {{ $transaction->transaction_date->translatedFormat('d M Y') }}
                        </td>
                        <td class="px-6 py-4">
                            <p class="text-sm font-medium text-slate-800 dark:text-white">{{ $transaction->description ?: '—' }}</p>
                            @if($transaction->reference_number)
                            <p class="text-xs text-slate-400">Ref: {{ $transaction->reference_number }}</p>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-2">
                                <span class="text-sm">{{ $transaction->category->icon ?? '📁' }}</span>
                                <span class="text-sm text-slate-600 dark:text-slate-300">{{ $transaction->category->name ?? 'N/A' }}</span>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                {{ $transaction->type === 'income' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-red-50 text-red-700 dark:bg-red-900/30 dark:text-red-400' }}">
                                {{ $transaction->type === 'income' ? 'Pemasukan' : 'Pengeluaran' }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <span class="text-sm font-semibold {{ $transaction->type === 'income' ? 'text-emerald-600' : 'text-red-500' }}">
                                {{ $transaction->type === 'income' ? '+' : '-' }}Rp {{ number_format($transaction->amount, 0, ',', '.') }}
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-2 justify-end">
                                <a href="{{ route('transactions.edit', $transaction) }}" 
                                   class="text-slate-400 hover:text-violet-600 transition-colors">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                </a>
                                <button wire:click="$set('deleteId', {{ $transaction->id }})" 
                                        class="text-slate-400 hover:text-red-500 transition-colors">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-16 text-center">
                            <div class="flex flex-col items-center gap-2">
                                <div class="w-12 h-12 bg-slate-100 dark:bg-slate-700 rounded-full flex items-center justify-center">
                                    <svg class="w-6 h-6 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                                </div>
                                <p class="text-slate-500 text-sm">Belum ada transaksi</p>
                                <a href="{{ route('transactions.create') }}" class="text-violet-600 text-sm hover:underline">+ Tambah Transaksi</a>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>

            @if($this->transactions->hasPages())
            <div class="px-6 py-4 border-t border-slate-100 dark:border-slate-700">
                {{ $this->transactions->links() }}
            </div>
            @endif
        </div>

        <!-- Delete Confirmation Modal -->
        @if($deleteId)
        <div class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-6 shadow-2xl w-full max-w-sm mx-4">
                <h3 class="font-bold text-slate-800 dark:text-white text-lg mb-2">Hapus Transaksi?</h3>
                <p class="text-slate-500 text-sm mb-6">Tindakan ini tidak dapat dibatalkan.</p>
                <div class="flex gap-3 justify-end">
                    <button wire:click="$set('deleteId', null)" 
                            class="px-4 py-2 text-sm text-slate-600 hover:text-slate-800 font-medium transition-colors">Batal</button>
                    <button wire:click="delete({{ $deleteId }})" 
                            class="px-5 py-2 bg-red-500 hover:bg-red-600 text-white text-sm font-semibold rounded-xl transition-colors">Hapus</button>
                </div>
            </div>
        </div>
        @endif
    </div>
</x-financial-layout>
