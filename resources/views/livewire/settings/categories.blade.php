<?php
use function Livewire\Volt\{state, computed};
use App\Models\Category;

state([
    'showForm' => false,
    'editId'   => null,
    'deleteId' => null,
    'name'     => '',
    'type'     => 'expense',
    'icon'     => '📁',
    'color'    => '#6366f1',
    'parent_id'=> null,
    'filterType' => '',
]);

$categories = computed(fn () => Category::with('parent')
    ->when($this->filterType, fn($q) => $q->where('type', $this->filterType))
    ->orderBy('type')
    ->orderByRaw('parent_id IS NULL DESC')
    ->orderBy('name')
    ->get()
);

$parentCategories = computed(fn () => Category::whereNull('parent_id')->where('type', $this->type)->get());

$save = function () {
    $this->validate([
        'name'  => 'required|string|max:100',
        'type'  => 'required|in:income,expense',
        'icon'  => 'nullable|string|max:10',
        'color' => 'nullable|string|max:20',
        'parent_id' => 'nullable|exists:categories,id',
    ]);

    $data = [
        'name'      => $this->name,
        'type'      => $this->type,
        'icon'      => $this->icon,
        'color'     => $this->color,
        'parent_id' => $this->parent_id ?: null,
    ];

    if ($this->editId) {
        Category::findOrFail($this->editId)->update($data);
    } else {
        Category::create($data);
    }

    $this->reset(['name', 'type', 'icon', 'color', 'parent_id', 'showForm', 'editId']);
    session()->flash('success', 'Kategori berhasil disimpan.');
};

$edit = function (int $id) {
    $cat = Category::findOrFail($id);
    $this->editId    = $id;
    $this->name      = $cat->name;
    $this->type      = $cat->type;
    $this->icon      = $cat->icon;
    $this->color     = $cat->color;
    $this->parent_id = $cat->parent_id;
    $this->showForm  = true;
};

$delete = function (int $id) {
    Category::findOrFail($id)->delete();
    $this->deleteId = null;
};

?>

<x-financial-layout>
    @section('page-title', 'Kategori')
    @section('page-subtitle', 'Kelola kategori pemasukan dan pengeluaran')

    <div class="space-y-5">
        <!-- Header -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex gap-2">
                <button wire:click="$set('filterType', '')" 
                        class="px-4 py-2 text-sm rounded-xl font-medium transition-all {{ !$filterType ? 'bg-violet-600 text-white' : 'bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700' }}">
                    Semua
                </button>
                <button wire:click="$set('filterType', 'income')" 
                        class="px-4 py-2 text-sm rounded-xl font-medium transition-all {{ $filterType === 'income' ? 'bg-emerald-600 text-white' : 'bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700' }}">
                    Pemasukan
                </button>
                <button wire:click="$set('filterType', 'expense')" 
                        class="px-4 py-2 text-sm rounded-xl font-medium transition-all {{ $filterType === 'expense' ? 'bg-red-500 text-white' : 'bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700' }}">
                    Pengeluaran
                </button>
            </div>
            <button wire:click="$set('showForm', true); $set('editId', null)"
                    class="inline-flex items-center gap-2 bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-700 hover:to-indigo-700 text-white text-sm font-semibold px-5 py-2.5 rounded-xl shadow-md transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Kategori
            </button>
        </div>

        @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl text-sm">{{ session('success') }}</div>
        @endif

        <!-- Form -->
        @if($showForm)
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-violet-200 dark:border-violet-800 shadow-md p-6">
            <h3 class="font-semibold text-slate-800 dark:text-white mb-4">{{ $editId ? 'Edit Kategori' : 'Tambah Kategori' }}</h3>
            <form wire:submit="save" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="text-xs font-medium text-slate-600 dark:text-slate-400 block mb-1.5">Nama</label>
                    <input wire:model="name" type="text" placeholder="Nama kategori" class="w-full px-3 py-2.5 text-sm border border-slate-200 dark:border-slate-600 rounded-xl bg-white dark:bg-slate-900 text-slate-800 dark:text-white focus:ring-2 focus:ring-violet-500 outline-none">
                    @error('name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="text-xs font-medium text-slate-600 dark:text-slate-400 block mb-1.5">Tipe</label>
                    <select wire:model.live="type" class="w-full px-3 py-2.5 text-sm border border-slate-200 dark:border-slate-600 rounded-xl bg-white dark:bg-slate-900 text-slate-800 dark:text-white focus:ring-2 focus:ring-violet-500 outline-none">
                        <option value="expense">Pengeluaran</option>
                        <option value="income">Pemasukan</option>
                    </select>
                </div>
                <div>
                    <label class="text-xs font-medium text-slate-600 dark:text-slate-400 block mb-1.5">Ikon (emoji)</label>
                    <input wire:model="icon" type="text" placeholder="📁" class="w-full px-3 py-2.5 text-sm border border-slate-200 dark:border-slate-600 rounded-xl bg-white dark:bg-slate-900 text-slate-800 dark:text-white focus:ring-2 focus:ring-violet-500 outline-none">
                </div>
                <div>
                    <label class="text-xs font-medium text-slate-600 dark:text-slate-400 block mb-1.5">Warna</label>
                    <div class="flex gap-2 items-center">
                        <input wire:model.live="color" type="color" class="w-10 h-10 rounded-lg border border-slate-200 dark:border-slate-600 cursor-pointer">
                        <span class="text-sm text-slate-500">{{ $color }}</span>
                    </div>
                </div>
                <div class="sm:col-span-2 lg:col-span-4 flex gap-3">
                    <button type="submit" class="bg-violet-600 hover:bg-violet-700 text-white text-sm font-semibold px-5 py-2.5 rounded-xl transition-colors">
                        <span wire:loading.remove>{{ $editId ? 'Perbarui' : 'Simpan' }} Kategori</span>
                        <span wire:loading>Menyimpan...</span>
                    </button>
                    <button type="button" wire:click="$set('showForm', false); $set('editId', null)" class="text-slate-500 hover:text-slate-700 text-sm font-medium transition-colors px-3">Batal</button>
                </div>
            </form>
        </div>
        @endif

        <!-- Category Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
            @forelse($this->categories as $category)
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 shadow-sm border border-slate-100 dark:border-slate-700 hover:shadow-md transition-all card-hover">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center text-lg flex-shrink-0"
                             style="background-color: {{ $category->color }}22;">
                            {{ $category->icon }}
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-slate-800 dark:text-white">{{ $category->name }}</p>
                            @if($category->parent)
                            <p class="text-xs text-slate-400">Sub: {{ $category->parent->name }}</p>
                            @endif
                        </div>
                    </div>
                    <div class="flex gap-1">
                        <button wire:click="edit({{ $category->id }})" class="p-1.5 text-slate-400 hover:text-violet-600 transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        </button>
                        <button wire:click="$set('deleteId', {{ $category->id }})" class="p-1.5 text-slate-400 hover:text-red-500 transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                    </div>
                </div>
                <div class="mt-3 flex items-center justify-between">
                    <span class="text-xs px-2 py-0.5 rounded-full font-medium
                        {{ $category->type === 'income' ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">
                        {{ $category->type === 'income' ? 'Pemasukan' : 'Pengeluaran' }}
                    </span>
                    <div class="w-4 h-4 rounded-full" style="background-color: {{ $category->color }}"></div>
                </div>
            </div>
            @empty
            <div class="col-span-full text-center py-12">
                <p class="text-slate-400 text-sm">Belum ada kategori</p>
            </div>
            @endforelse
        </div>

        <!-- Delete Modal -->
        @if($deleteId)
        <div class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-6 shadow-2xl w-full max-w-sm mx-4">
                <h3 class="font-bold text-slate-800 dark:text-white text-lg mb-2">Hapus Kategori?</h3>
                <p class="text-slate-500 text-sm mb-6">Data transaksi terkait tidak akan terhapus, namun akan kehilangan referensi kategori.</p>
                <div class="flex gap-3 justify-end">
                    <button wire:click="$set('deleteId', null)" class="px-4 py-2 text-sm text-slate-600 font-medium">Batal</button>
                    <button wire:click="delete({{ $deleteId }})" class="px-5 py-2 bg-red-500 hover:bg-red-600 text-white text-sm font-semibold rounded-xl transition-colors">Hapus</button>
                </div>
            </div>
        </div>
        @endif
    </div>
</x-financial-layout>
