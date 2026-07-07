<?php
use function Livewire\Volt\{state, computed, rules};
use App\Models\Transaction;
use App\Models\Category;
use Illuminate\Support\Facades\Auth;
use Livewire\WithFileUploads;

state([
    'transactionId' => null, // null = create, int = edit
    'category_id'   => '',
    'type'          => 'expense',
    'amount'        => '',
    'transaction_date' => now()->format('Y-m-d'),
    'description'   => '',
    'reference_number' => '',
    'attachment'    => null,
]);

$isEdit = computed(fn () => $this->transactionId !== null);
$pageTitle = computed(fn () => $this->isEdit ? 'Edit Transaksi' : 'Tambah Transaksi');
$categories = computed(fn () => Category::active()->where('type', $this->type)->orderBy('name')->get());

// Boot: if editing, load transaction
mount(function (?int $id = null) {
    if ($id) {
        $transaction = Transaction::findOrFail($id);
        $this->transactionId   = $id;
        $this->category_id     = $transaction->category_id;
        $this->type            = $transaction->type;
        $this->amount          = $transaction->amount;
        $this->transaction_date = $transaction->transaction_date->format('Y-m-d');
        $this->description     = $transaction->description;
        $this->reference_number = $transaction->reference_number;
    }
});

$save = function () {
    $this->validate([
        'category_id'      => 'required|exists:categories,id',
        'type'             => 'required|in:income,expense',
        'amount'           => 'required|numeric|min:1',
        'transaction_date' => 'required|date',
        'description'      => 'nullable|string|max:500',
        'reference_number' => 'nullable|string|max:100',
    ]);

    $data = [
        'category_id'      => $this->category_id,
        'type'             => $this->type,
        'amount'           => $this->amount,
        'transaction_date' => $this->transaction_date,
        'description'      => $this->description,
        'reference_number' => $this->reference_number,
        'user_id'          => Auth::id(),
    ];

    if ($this->attachment) {
        $data['attachment_path'] = $this->attachment->store('attachments', 'public');
    }

    if ($this->isEdit) {
        Transaction::findOrFail($this->transactionId)->update($data);
        session()->flash('success', 'Transaksi berhasil diperbarui.');
    } else {
        Transaction::create($data);
        session()->flash('success', 'Transaksi berhasil ditambahkan.');
    }

    $this->redirect(route('transactions.index'));
};

?>

<x-financial-layout>
    @section('page-title', $this->pageTitle)
    @section('page-subtitle', 'Catat transaksi keuangan Anda')

    <div class="max-w-2xl mx-auto">
        <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700 overflow-hidden">
            <!-- Card Header -->
            <div class="px-6 py-5 border-b border-slate-100 dark:border-slate-700">
                <h2 class="font-semibold text-slate-800 dark:text-white">{{ $this->pageTitle }}</h2>
                <p class="text-sm text-slate-400 mt-0.5">Isi form di bawah untuk mencatat transaksi</p>
            </div>

            <form wire:submit="save" class="p-6 space-y-5">
                @if(session('error'))
                <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-xl text-sm">{{ session('error') }}</div>
                @endif

                <!-- Transaction Type -->
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Tipe Transaksi</label>
                    <div class="grid grid-cols-2 gap-3">
                        <button type="button" wire:click="$set('type', 'expense')"
                                class="flex items-center justify-center gap-2 py-3 rounded-xl border-2 font-medium text-sm transition-all
                                    {{ $type === 'expense' ? 'border-red-500 bg-red-50 dark:bg-red-900/30 text-red-600' : 'border-slate-200 dark:border-slate-600 text-slate-500 hover:border-slate-300' }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 13l-5 5m0 0l-5-5m5 5V6"/></svg>
                            Pengeluaran
                        </button>
                        <button type="button" wire:click="$set('type', 'income')"
                                class="flex items-center justify-center gap-2 py-3 rounded-xl border-2 font-medium text-sm transition-all
                                    {{ $type === 'income' ? 'border-emerald-500 bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600' : 'border-slate-200 dark:border-slate-600 text-slate-500 hover:border-slate-300' }}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 11l5-5m0 0l5 5m-5-5v12"/></svg>
                            Pemasukan
                        </button>
                    </div>
                    @error('type') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- Amount -->
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Jumlah (Rp)</label>
                    <div class="relative">
                        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-sm font-medium">Rp</span>
                        <input wire:model="amount" type="number" min="1" step="1" placeholder="0"
                               class="w-full pl-10 pr-4 py-3 text-sm border border-slate-200 dark:border-slate-600 rounded-xl bg-white dark:bg-slate-900 text-slate-800 dark:text-white focus:ring-2 focus:ring-violet-500 focus:border-transparent outline-none transition-all">
                    </div>
                    @error('amount') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- Category -->
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Kategori</label>
                    <select wire:model="category_id" class="w-full px-4 py-3 text-sm border border-slate-200 dark:border-slate-600 rounded-xl bg-white dark:bg-slate-900 text-slate-800 dark:text-white focus:ring-2 focus:ring-violet-500 outline-none transition-all">
                        <option value="">— Pilih Kategori —</option>
                        @foreach($this->categories as $category)
                        <option value="{{ $category->id }}">{{ $category->icon }} {{ $category->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- Date -->
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Tanggal Transaksi</label>
                    <input wire:model="transaction_date" type="date"
                           class="w-full px-4 py-3 text-sm border border-slate-200 dark:border-slate-600 rounded-xl bg-white dark:bg-slate-900 text-slate-800 dark:text-white focus:ring-2 focus:ring-violet-500 outline-none transition-all">
                    @error('transaction_date') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- Description -->
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Keterangan <span class="text-slate-400">(opsional)</span></label>
                    <textarea wire:model="description" rows="3" placeholder="Deskripsi transaksi..."
                              class="w-full px-4 py-3 text-sm border border-slate-200 dark:border-slate-600 rounded-xl bg-white dark:bg-slate-900 text-slate-800 dark:text-white focus:ring-2 focus:ring-violet-500 outline-none transition-all resize-none"></textarea>
                    @error('description') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- Reference Number -->
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">No. Referensi <span class="text-slate-400">(opsional)</span></label>
                    <input wire:model="reference_number" type="text" placeholder="INV-001, TRX-2024..."
                           class="w-full px-4 py-3 text-sm border border-slate-200 dark:border-slate-600 rounded-xl bg-white dark:bg-slate-900 text-slate-800 dark:text-white focus:ring-2 focus:ring-violet-500 outline-none transition-all">
                </div>

                <!-- Attachment -->
                <div>
                    <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Bukti / Lampiran <span class="text-slate-400">(opsional)</span></label>
                    <input wire:model="attachment" type="file" accept="image/*,.pdf"
                           class="w-full text-sm text-slate-500 dark:text-slate-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-violet-50 file:text-violet-600 hover:file:bg-violet-100 transition-all">
                </div>

                <!-- Actions -->
                <div class="flex items-center gap-3 pt-2">
                    <button type="submit" 
                            class="flex-1 bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-700 hover:to-indigo-700 text-white font-semibold py-3 rounded-xl shadow-md hover:shadow-lg transition-all">
                        <span wire:loading.remove>{{ $this->isEdit ? 'Perbarui Transaksi' : 'Simpan Transaksi' }}</span>
                        <span wire:loading>Menyimpan...</span>
                    </button>
                    <a href="{{ route('transactions.index') }}" 
                       class="px-6 py-3 text-slate-600 dark:text-slate-300 hover:text-slate-800 dark:hover:text-white font-medium text-sm transition-colors">
                        Batal
                    </a>
                </div>
            </form>
        </div>
    </div>
</x-financial-layout>
