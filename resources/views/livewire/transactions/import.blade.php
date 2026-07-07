<?php
use function Livewire\Volt\{state, computed};
use Livewire\WithFileUploads;
use App\Models\Transaction;
use App\Models\Category;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

state([
    'file'        => null,
    'preview'     => [],
    'errors_list' => [],
    'importing'   => false,
    'imported'    => 0,
    'step'        => 'upload', // upload | preview | done
]);

$categories = computed(fn () => Category::active()->get()->keyBy('name'));

$loadPreview = function () {
    $this->validate(['file' => 'required|file|mimes:csv,txt|max:2048']);
    $this->preview     = [];
    $this->errors_list = [];

    $path    = $this->file->getRealPath();
    $handle  = fopen($path, 'r');
    $header  = fgetcsv($handle); // skip header row

    $row = 0;
    while (($data = fgetcsv($handle)) !== false && $row < 50) {
        $row++;
        if (count($data) < 4) continue;

        [$date, $type, $category, $amount, $desc] = array_pad($data, 5, null);

        $parsedDate = null;
        try {
            $parsedDate = Carbon::parse(trim($date))->format('Y-m-d');
        } catch (\Exception $e) {
            $this->errors_list[] = "Baris {$row}: Format tanggal tidak valid ({$date})";
            continue;
        }

        $normalizedType = strtolower(trim($type)) === 'pemasukan' ? 'income' : 'expense';
        $cat = $this->categories->get(trim($category));

        $this->preview[] = [
            'row'          => $row,
            'date'         => $parsedDate,
            'type'         => $normalizedType,
            'category'     => trim($category),
            'category_id'  => $cat?->id,
            'amount'       => (float) str_replace([',', ' '], '', trim($amount)),
            'description'  => trim($desc ?? ''),
            'valid'        => $cat !== null && (float) str_replace([',', ' '], '', trim($amount)) > 0,
        ];
    }
    fclose($handle);

    if (!empty($this->preview)) {
        $this->step = 'preview';
    }
};

$import = function () {
    $this->importing = true;
    $this->imported  = 0;

    $validRows = collect($this->preview)->filter(fn($r) => $r['valid']);

    foreach ($validRows as $row) {
        Transaction::create([
            'category_id'      => $row['category_id'],
            'user_id'          => Auth::id(),
            'type'             => $row['type'],
            'amount'           => $row['amount'],
            'transaction_date' => $row['date'],
            'description'      => $row['description'] ?: null,
        ]);
        $this->imported++;
    }

    $this->step      = 'done';
    $this->importing = false;
};

$reset = function () {
    $this->reset(['file', 'preview', 'errors_list', 'imported', 'importing']);
    $this->step = 'upload';
};

?>

<x-financial-layout>
    @section('page-title', 'Import Transaksi')
    @section('page-subtitle', 'Upload file CSV untuk import transaksi massal')

    <div class="max-w-4xl mx-auto space-y-6">
        <!-- Steps Indicator -->
        <div class="flex items-center gap-2">
            @foreach([['upload', '1', 'Upload File'], ['preview', '2', 'Preview Data'], ['done', '3', 'Selesai']] as [$s, $n, $label])
            <div class="flex items-center gap-2 {{ !$loop->last ? 'flex-1' : '' }}">
                <div class="w-8 h-8 rounded-full flex items-center justify-center text-sm font-bold
                    {{ $step === $s ? 'bg-violet-600 text-white' : (array_search($step, ['upload','preview','done']) > array_search($s, ['upload','preview','done']) ? 'bg-emerald-500 text-white' : 'bg-slate-200 text-slate-500') }}">
                    {{ $n }}
                </div>
                <span class="text-sm font-medium {{ $step === $s ? 'text-violet-700' : 'text-slate-500' }}">{{ $label }}</span>
                @if(!$loop->last)
                <div class="flex-1 h-0.5 bg-slate-200 mx-2"></div>
                @endif
            </div>
            @endforeach
        </div>

        @if($step === 'upload')
        <!-- Upload Step -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700 p-8">
            <div class="text-center mb-6">
                <div class="w-16 h-16 bg-violet-50 dark:bg-violet-900/30 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-violet-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                </div>
                <h3 class="text-lg font-semibold text-slate-800 dark:text-white mb-1">Upload File CSV</h3>
                <p class="text-slate-500 text-sm">Format: Tanggal, Tipe, Kategori, Jumlah, Keterangan</p>
            </div>

            <!-- Template Download -->
            <div class="bg-slate-50 dark:bg-slate-900 rounded-xl p-4 mb-6 text-sm">
                <p class="font-semibold text-slate-700 dark:text-slate-200 mb-2">📋 Format CSV yang diharapkan:</p>
                <code class="text-xs text-slate-500 block">Tanggal,Tipe,Kategori,Jumlah,Keterangan<br>
01/07/2024,Pengeluaran,Makanan & Minuman,150000,Makan siang<br>
01/07/2024,Pemasukan,Gaji,5000000,Gaji Juli</code>
                <div class="mt-3">
                    <p class="text-xs text-slate-400">• Tipe: "Pemasukan" atau "Pengeluaran"</p>
                    <p class="text-xs text-slate-400">• Kategori: Harus sesuai nama kategori yang ada di sistem</p>
                    <p class="text-xs text-slate-400">• Jumlah: Angka tanpa titik ribuan (contoh: 150000)</p>
                </div>
            </div>

            <form wire:submit="loadPreview" class="space-y-4">
                <div class="border-2 border-dashed border-slate-300 dark:border-slate-600 rounded-xl p-8 text-center hover:border-violet-400 transition-colors">
                    <input wire:model="file" type="file" accept=".csv,.txt" id="csv-upload"
                           class="block w-full text-sm text-slate-500 file:mr-4 file:py-2.5 file:px-5 file:rounded-lg file:border-0 file:font-semibold file:bg-violet-50 file:text-violet-700 hover:file:bg-violet-100 transition-all cursor-pointer">
                    <p class="text-xs text-slate-400 mt-2">Maksimal 2MB, format .csv atau .txt</p>
                </div>
                @error('file') <p class="text-red-500 text-sm">{{ $message }}</p> @enderror

                <button type="submit"
                        class="w-full bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-700 hover:to-indigo-700 text-white font-semibold py-3 rounded-xl shadow-md transition-all">
                    <span wire:loading.remove>Proses & Preview Data</span>
                    <span wire:loading>Memproses file...</span>
                </button>
            </form>
        </div>
        @endif

        @if($step === 'preview')
        <!-- Preview Step -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-700 flex items-center justify-between">
                <div>
                    <h3 class="font-semibold text-slate-800 dark:text-white">Preview Data Import</h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        {{ collect($this->preview)->where('valid', true)->count() }} baris valid dari {{ count($this->preview) }} total
                    </p>
                </div>
                <button wire:click="reset" class="text-slate-400 hover:text-slate-600 text-sm">Reset</button>
            </div>

            @if(!empty($this->errors_list))
            <div class="px-6 py-3 bg-amber-50 border-b border-amber-100">
                <p class="text-xs font-semibold text-amber-700 mb-1">⚠️ Baris bermasalah (akan dilewati):</p>
                @foreach($this->errors_list as $err)
                <p class="text-xs text-amber-600">{{ $err }}</p>
                @endforeach
            </div>
            @endif

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 dark:border-slate-700">
                            <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase">#</th>
                            <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Tanggal</th>
                            <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Tipe</th>
                            <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Kategori</th>
                            <th class="text-right px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Jumlah</th>
                            <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Keterangan</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50 dark:divide-slate-700/50">
                        @foreach($this->preview as $row)
                        <tr class="{{ !$row['valid'] ? 'bg-red-50 dark:bg-red-900/10' : 'hover:bg-slate-50 dark:hover:bg-slate-700/30' }} transition-colors">
                            <td class="px-4 py-2 text-slate-400">{{ $row['row'] }}</td>
                            <td class="px-4 py-2 text-slate-700 dark:text-slate-300">{{ $row['date'] }}</td>
                            <td class="px-4 py-2">
                                <span class="text-xs px-2 py-0.5 rounded-full font-medium
                                    {{ $row['type'] === 'income' ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">
                                    {{ $row['type'] === 'income' ? 'Pemasukan' : 'Pengeluaran' }}
                                </span>
                            </td>
                            <td class="px-4 py-2">
                                <span class="{{ !$row['category_id'] ? 'text-red-500 font-medium' : 'text-slate-600 dark:text-slate-300' }}">
                                    {{ $row['category'] }}
                                    {{ !$row['category_id'] ? '(tidak ditemukan)' : '' }}
                                </span>
                            </td>
                            <td class="px-4 py-2 text-right font-medium text-slate-700 dark:text-slate-200">
                                Rp {{ number_format($row['amount'], 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-2 text-slate-500 text-xs max-w-32 truncate">{{ $row['description'] ?: '—' }}</td>
                            <td class="px-4 py-2">
                                @if($row['valid'])
                                <svg class="w-4 h-4 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                @else
                                <svg class="w-4 h-4 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="px-6 py-4 border-t border-slate-100 dark:border-slate-700 flex gap-3">
                <button wire:click="import" wire:loading.attr="disabled"
                        class="flex-1 bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-700 hover:to-indigo-700 text-white font-semibold py-3 rounded-xl shadow-md transition-all disabled:opacity-60">
                    <span wire:loading.remove>Import {{ collect($this->preview)->where('valid', true)->count() }} Transaksi</span>
                    <span wire:loading>Mengimport...</span>
                </button>
                <button wire:click="reset" class="px-6 py-3 text-slate-600 dark:text-slate-300 hover:text-slate-800 font-medium text-sm border border-slate-200 dark:border-slate-600 rounded-xl transition-colors">
                    Batal
                </button>
            </div>
        </div>
        @endif

        @if($step === 'done')
        <!-- Done Step -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700 p-12 text-center">
            <div class="w-20 h-20 bg-emerald-50 dark:bg-emerald-900/30 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-10 h-10 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h3 class="text-2xl font-bold text-slate-800 dark:text-white mb-2">Import Berhasil!</h3>
            <p class="text-slate-500 mb-6">{{ $this->imported }} transaksi berhasil diimport ke sistem.</p>
            <div class="flex gap-3 justify-center">
                <a href="{{ route('transactions.index') }}" class="bg-gradient-to-r from-violet-600 to-indigo-600 text-white font-semibold px-6 py-3 rounded-xl shadow-md hover:shadow-lg transition-all">
                    Lihat Transaksi
                </a>
                <button wire:click="reset" class="px-6 py-3 text-slate-600 dark:text-slate-300 font-medium border border-slate-200 dark:border-slate-600 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
                    Import Lagi
                </button>
            </div>
        </div>
        @endif
    </div>
</x-financial-layout>
