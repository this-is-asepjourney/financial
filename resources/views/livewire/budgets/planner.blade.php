<?php
use function Livewire\Volt\{state, computed};
use App\Models\Budget;
use App\Models\Category;
use Carbon\Carbon;

state([
    'month' => now()->month,
    'year'  => now()->year,
    'showForm' => false,
    'category_id' => '',
    'planned_amount' => '',
    'notes' => '',
    'editId' => null,
    'deleteId' => null,
]);

$budgets = computed(function () {
    return Budget::with('category')
        ->period($this->month, $this->year)
        ->orderBy('status')
        ->get();
});

$categories = computed(fn () => Category::expense()->active()->orderBy('name')->get());
$monthName  = computed(fn () => Carbon::create($this->year, $this->month)->translatedFormat('F Y'));

$totalPlanned = computed(fn () => $this->budgets->sum('planned_amount'));
$totalActual  = computed(fn () => $this->budgets->sum(fn($b) => $b->actual_amount));

$saveBudget = function () {
    $this->validate([
        'category_id'     => 'required|exists:categories,id',
        'planned_amount'  => 'required|numeric|min:1',
        'notes'           => 'nullable|string|max:255',
    ]);

    Budget::updateOrCreate(
        ['category_id' => $this->category_id, 'period_month' => $this->month, 'period_year' => $this->year],
        ['planned_amount' => $this->planned_amount, 'notes' => $this->notes, 'status' => 'draft']
    );

    $this->reset(['category_id', 'planned_amount', 'notes', 'showForm', 'editId']);
    session()->flash('success', 'Budget berhasil disimpan.');
};

$editBudget = function (int $id) {
    $budget = Budget::findOrFail($id);
    $this->editId         = $id;
    $this->category_id    = $budget->category_id;
    $this->planned_amount = $budget->planned_amount;
    $this->notes          = $budget->notes;
    $this->showForm       = true;
};

$changeStatus = function (int $id, string $status) {
    Budget::findOrFail($id)->update(['status' => $status]);
};

$deleteBudget = function (int $id) {
    Budget::findOrFail($id)->delete();
    $this->deleteId = null;
};

?>

<x-financial-layout>
    @section('page-title', 'Financial Plan')
    @section('page-subtitle', 'Rencanakan dan pantau budget keuangan')

    <div class="space-y-5">
        <!-- Period & Actions -->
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

            <button wire:click="$toggle('showForm')" 
                    class="inline-flex items-center gap-2 bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-700 hover:to-indigo-700 text-white text-sm font-semibold px-5 py-2.5 rounded-xl shadow-md transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Budget
            </button>
        </div>

        @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl text-sm">{{ session('success') }}</div>
        @endif

        <!-- Summary -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-slate-100 dark:border-slate-700 shadow-sm">
                <p class="text-xs text-slate-500 mb-1">Total Budget</p>
                <p class="text-xl font-bold text-slate-800 dark:text-white">Rp {{ number_format($this->totalPlanned, 0, ',', '.') }}</p>
            </div>
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-slate-100 dark:border-slate-700 shadow-sm">
                <p class="text-xs text-slate-500 mb-1">Total Realisasi</p>
                <p class="text-xl font-bold text-slate-800 dark:text-white">Rp {{ number_format($this->totalActual, 0, ',', '.') }}</p>
            </div>
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-slate-100 dark:border-slate-700 shadow-sm">
                <p class="text-xs text-slate-500 mb-1">Sisa Budget</p>
                @php $remaining = $this->totalPlanned - $this->totalActual; @endphp
                <p class="text-xl font-bold {{ $remaining >= 0 ? 'text-emerald-600' : 'text-red-500' }}">
                    Rp {{ number_format(abs($remaining), 0, ',', '.') }}
                    {{ $remaining < 0 ? '(Melebihi)' : '' }}
                </p>
            </div>
        </div>

        <!-- Form Tambah/Edit Budget -->
        @if($showForm)
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-violet-200 dark:border-violet-800 shadow-md p-6">
            <h3 class="font-semibold text-slate-800 dark:text-white mb-4">{{ $editId ? 'Edit Budget' : 'Tambah Budget Baru' }}</h3>
            <form wire:submit="saveBudget" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5 block">Kategori</label>
                    <select wire:model="category_id" class="w-full px-3 py-2.5 text-sm border border-slate-200 dark:border-slate-600 rounded-xl bg-white dark:bg-slate-900 text-slate-800 dark:text-white focus:ring-2 focus:ring-violet-500 outline-none">
                        <option value="">— Pilih Kategori —</option>
                        @foreach($this->categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->icon }} {{ $cat->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5 block">Anggaran (Rp)</label>
                    <input wire:model="planned_amount" type="number" min="1" placeholder="0"
                           class="w-full px-3 py-2.5 text-sm border border-slate-200 dark:border-slate-600 rounded-xl bg-white dark:bg-slate-900 text-slate-800 dark:text-white focus:ring-2 focus:ring-violet-500 outline-none">
                    @error('planned_amount') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5 block">Catatan (opsional)</label>
                    <input wire:model="notes" type="text" placeholder="Catatan..."
                           class="w-full px-3 py-2.5 text-sm border border-slate-200 dark:border-slate-600 rounded-xl bg-white dark:bg-slate-900 text-slate-800 dark:text-white focus:ring-2 focus:ring-violet-500 outline-none">
                </div>
                <div class="md:col-span-3 flex gap-3">
                    <button type="submit" class="bg-violet-600 hover:bg-violet-700 text-white text-sm font-semibold px-5 py-2.5 rounded-xl transition-colors">
                        <span wire:loading.remove>{{ $editId ? 'Perbarui' : 'Simpan' }} Budget</span>
                        <span wire:loading>Menyimpan...</span>
                    </button>
                    <button type="button" wire:click="$set('showForm', false)" class="text-slate-500 hover:text-slate-700 text-sm font-medium transition-colors px-3">Batal</button>
                </div>
            </form>
        </div>
        @endif

        <!-- Budget List -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700">
                <h3 class="font-semibold text-slate-800 dark:text-white">Daftar Budget — {{ $this->monthName }}</h3>
            </div>

            @if($this->budgets->isEmpty())
            <div class="text-center py-16">
                <div class="w-12 h-12 bg-slate-100 dark:bg-slate-700 rounded-full flex items-center justify-center mx-auto mb-3">
                    <svg class="w-6 h-6 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                </div>
                <p class="text-slate-500 text-sm">Belum ada budget untuk bulan ini</p>
            </div>
            @else
            <div class="divide-y divide-slate-50 dark:divide-slate-700/50">
                @foreach($this->budgets as $budget)
                @php $pct = $budget->progress_percent; @endphp
                <div class="px-6 py-5 hover:bg-slate-50 dark:hover:bg-slate-700/30 transition-colors">
                    <div class="flex items-start justify-between gap-4">
                        <div class="flex items-center gap-3 min-w-0 flex-1">
                            <div class="w-10 h-10 rounded-xl flex items-center justify-center text-base flex-shrink-0"
                                 style="background-color: {{ $budget->category->color ?? '#6366f1' }}22;">
                                <span>{{ $budget->category->icon ?? '📁' }}</span>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2 mb-1">
                                    <p class="text-sm font-semibold text-slate-800 dark:text-white">{{ $budget->category->name }}</p>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium
                                        {{ $budget->status === 'active' ? 'bg-emerald-50 text-emerald-700' : ($budget->status === 'approved' ? 'bg-blue-50 text-blue-700' : ($budget->status === 'draft' ? 'bg-slate-100 text-slate-600' : 'bg-gray-100 text-gray-600')) }}">
                                        {{ ucfirst($budget->status) }}
                                    </span>
                                </div>
                                <div class="flex items-center gap-4 text-xs text-slate-500 mb-2">
                                    <span>Budget: <strong>Rp {{ number_format($budget->planned_amount, 0, ',', '.') }}</strong></span>
                                    <span>Realisasi: <strong class="{{ $pct >= 90 ? 'text-red-500' : 'text-slate-700 dark:text-slate-200' }}">Rp {{ number_format($budget->actual_amount, 0, ',', '.') }}</strong></span>
                                    <span>Sisa: <strong class="{{ $budget->remaining < 0 ? 'text-red-500' : 'text-emerald-600' }}">Rp {{ number_format(abs($budget->remaining), 0, ',', '.') }}</strong></span>
                                </div>
                                <div class="w-full bg-slate-100 dark:bg-slate-700 rounded-full h-2">
                                    <div class="h-2 rounded-full transition-all duration-700
                                        {{ $pct >= 100 ? 'bg-gradient-to-r from-red-500 to-rose-600' : ($pct >= 80 ? 'bg-gradient-to-r from-amber-400 to-orange-500' : 'bg-gradient-to-r from-violet-500 to-indigo-500') }}"
                                        style="width: {{ min(100, $pct) }}%"></div>
                                </div>
                                <p class="text-xs text-slate-400 mt-1">{{ $pct }}% terpakai</p>
                            </div>
                        </div>

                        <!-- Actions -->
                        <div class="flex items-center gap-1 flex-shrink-0">
                            @if($budget->status === 'draft')
                            <button wire:click="changeStatus({{ $budget->id }}, 'approved')" 
                                    class="px-3 py-1.5 text-xs font-medium text-blue-600 hover:text-blue-700 bg-blue-50 hover:bg-blue-100 rounded-lg transition-colors">
                                Approve
                            </button>
                            @elseif($budget->status === 'approved')
                            <button wire:click="changeStatus({{ $budget->id }}, 'active')" 
                                    class="px-3 py-1.5 text-xs font-medium text-emerald-600 hover:text-emerald-700 bg-emerald-50 hover:bg-emerald-100 rounded-lg transition-colors">
                                Aktifkan
                            </button>
                            @endif
                            <button wire:click="editBudget({{ $budget->id }})" class="p-1.5 text-slate-400 hover:text-violet-600 transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            </button>
                            <button wire:click="$set('deleteId', {{ $budget->id }})" class="p-1.5 text-slate-400 hover:text-red-500 transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
            @endif
        </div>

        <!-- Delete Modal -->
        @if($deleteId)
        <div class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-6 shadow-2xl w-full max-w-sm mx-4">
                <h3 class="font-bold text-slate-800 dark:text-white text-lg mb-2">Hapus Budget?</h3>
                <p class="text-slate-500 text-sm mb-6">Tindakan ini tidak dapat dibatalkan.</p>
                <div class="flex gap-3 justify-end">
                    <button wire:click="$set('deleteId', null)" class="px-4 py-2 text-sm text-slate-600 font-medium">Batal</button>
                    <button wire:click="deleteBudget({{ $deleteId }})" class="px-5 py-2 bg-red-500 hover:bg-red-600 text-white text-sm font-semibold rounded-xl transition-colors">Hapus</button>
                </div>
            </div>
        </div>
        @endif
    </div>
</x-financial-layout>
