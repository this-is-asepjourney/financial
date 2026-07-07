<?php
use function Livewire\Volt\{state, computed};
use App\Models\User;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

state([
    'showInviteForm' => false,
    'editUserId'     => null,
    'deleteId'       => null,
    'name'           => '',
    'email'          => '',
    'role'           => 'viewer',
    'password'       => '',
]);

$members = computed(fn () => User::with('roles')->orderBy('name')->get());
$roles   = computed(fn () => Role::orderBy('name')->get());

$roleLabel = function (string $role): string {
    return match($role) {
        'owner'         => '👑 Owner',
        'finance_staff' => '💼 Finance Staff',
        'auditor'       => '🔍 Auditor',
        'viewer'        => '👁 Viewer',
        default         => ucfirst($role),
    };
};

$invite = function () {
    $this->validate([
        'name'  => 'required|string|max:100',
        'email' => 'required|email|unique:users,email',
        'role'  => 'required|exists:roles,name',
    ]);

    $password = Str::random(12);

    $user = User::create([
        'name'     => $this->name,
        'email'    => $this->email,
        'password' => Hash::make($password),
        'email_verified_at' => now(),
    ]);
    $user->assignRole($this->role);

    // Sync to Central Database
    $centralConnection = config('tenancy.database.central_connection');
    
    // Cek apakah user sudah ada di central
    $existingCentralUser = \Illuminate\Support\Facades\DB::connection($centralConnection)->table('users')->where('email', $this->email)->first();
    
    $centralUserId = null;
    if ($existingCentralUser) {
        $centralUserId = $existingCentralUser->id;
    } else {
        $centralUserId = \Illuminate\Support\Facades\DB::connection($centralConnection)->table('users')->insertGetId([
            'name' => $this->name,
            'email' => $this->email,
            'password' => Hash::make($password),
            'email_verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    \Illuminate\Support\Facades\DB::connection($centralConnection)->table('tenant_user')->updateOrInsert(
        ['tenant_id' => tenant('id'), 'user_id' => $centralUserId],
        ['created_at' => now(), 'updated_at' => now()]
    );

    $this->reset(['name', 'email', 'role', 'showInviteForm']);
    session()->flash('success', "Anggota {$user->name} berhasil ditambahkan. Password sementara: <strong>{$password}</strong>");
};

$changeRole = function (int $userId, string $role) {
    $user = User::findOrFail($userId);
    $user->syncRoles([$role]);
    session()->flash('success', "Role {$user->name} diperbarui menjadi {$role}.");
};

$deleteMember = function (int $id) {
    User::findOrFail($id)->delete();
    $this->deleteId = null;
    session()->flash('success', 'Anggota berhasil dihapus.');
};

?>

<x-financial-layout>
    @section('page-title', 'Tim & Anggota')
    @section('page-subtitle', 'Kelola anggota tim dan hak akses')

    <div class="space-y-5">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-slate-500">{{ $this->members->count() }} anggota tim</p>
            </div>
            <button wire:click="$toggle('showInviteForm')"
                    class="inline-flex items-center gap-2 bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-700 hover:to-indigo-700 text-white text-sm font-semibold px-5 py-2.5 rounded-xl shadow-md transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                Undang Anggota
            </button>
        </div>

        @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl text-sm" x-data x-html="'{{ session('success') }}'"></div>
        @endif

        <!-- Role Permission Info -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            @foreach([
                ['owner', '👑 Owner', 'Akses penuh semua fitur', 'violet'],
                ['finance_staff', '💼 Finance Staff', 'Input & edit transaksi, budget', 'blue'],
                ['auditor', '🔍 Auditor', 'Lihat & export laporan', 'amber'],
                ['viewer', '👁 Viewer', 'Hanya lihat data', 'slate'],
            ] as [$roleName, $label, $desc, $color])
            <div class="bg-white dark:bg-slate-800 rounded-xl p-4 border border-slate-100 dark:border-slate-700 shadow-sm">
                <p class="text-sm font-semibold text-slate-800 dark:text-white mb-1">{{ $label }}</p>
                <p class="text-xs text-slate-400">{{ $desc }}</p>
            </div>
            @endforeach
        </div>

        <!-- Invite Form -->
        @if($showInviteForm)
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-violet-200 dark:border-violet-800 shadow-md p-6">
            <h3 class="font-semibold text-slate-800 dark:text-white mb-4">Undang Anggota Baru</h3>
            <form wire:submit="invite" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="text-xs font-medium text-slate-600 dark:text-slate-400 block mb-1.5">Nama Lengkap</label>
                    <input wire:model="name" type="text" placeholder="Nama anggota"
                           class="w-full px-3 py-2.5 text-sm border border-slate-200 dark:border-slate-600 rounded-xl bg-white dark:bg-slate-900 text-slate-800 dark:text-white focus:ring-2 focus:ring-violet-500 outline-none">
                    @error('name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="text-xs font-medium text-slate-600 dark:text-slate-400 block mb-1.5">Email</label>
                    <input wire:model="email" type="email" placeholder="email@contoh.com"
                           class="w-full px-3 py-2.5 text-sm border border-slate-200 dark:border-slate-600 rounded-xl bg-white dark:bg-slate-900 text-slate-800 dark:text-white focus:ring-2 focus:ring-violet-500 outline-none">
                    @error('email') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="text-xs font-medium text-slate-600 dark:text-slate-400 block mb-1.5">Role</label>
                    <select wire:model="role" class="w-full px-3 py-2.5 text-sm border border-slate-200 dark:border-slate-600 rounded-xl bg-white dark:bg-slate-900 text-slate-800 dark:text-white focus:ring-2 focus:ring-violet-500 outline-none">
                        @foreach($this->roles as $r)
                        <option value="{{ $r->name }}">{{ $r->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-3 flex gap-3">
                    <button type="submit" class="bg-violet-600 hover:bg-violet-700 text-white text-sm font-semibold px-5 py-2.5 rounded-xl transition-colors">
                        <span wire:loading.remove>Undang Anggota</span>
                        <span wire:loading>Mengundang...</span>
                    </button>
                    <button type="button" wire:click="$set('showInviteForm', false)" class="text-slate-500 hover:text-slate-700 text-sm font-medium transition-colors px-3">Batal</button>
                </div>
            </form>
        </div>
        @endif

        <!-- Members Table -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-100 dark:border-slate-700 overflow-hidden">
            <table class="w-full">
                <thead>
                    <tr class="border-b border-slate-100 dark:border-slate-700 bg-slate-50 dark:bg-slate-900/50">
                        <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 uppercase">Anggota</th>
                        <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 uppercase">Role</th>
                        <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 uppercase">Bergabung</th>
                        <th class="px-6 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50 dark:divide-slate-700/50">
                    @forelse($this->members as $member)
                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-700/30 transition-colors">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-full bg-gradient-to-br from-violet-400 to-purple-600 flex items-center justify-center text-white text-sm font-bold flex-shrink-0">
                                    {{ substr($member->name, 0, 1) }}
                                </div>
                                <div>
                                    <p class="text-sm font-semibold text-slate-800 dark:text-white">{{ $member->name }}</p>
                                    <p class="text-xs text-slate-400">{{ $member->email }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <select wire:change="changeRole({{ $member->id }}, $event.target.value)"
                                    class="text-xs border border-slate-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-900 text-slate-700 dark:text-white px-2 py-1.5 focus:ring-2 focus:ring-violet-500 outline-none">
                                @foreach($this->roles as $r)
                                <option value="{{ $r->name }}" {{ $member->hasRole($r->name) ? 'selected' : '' }}>
                                    {{ $r->name }}
                                </option>
                                @endforeach
                            </select>
                        </td>
                        <td class="px-6 py-4 text-sm text-slate-500">{{ $member->created_at->diffForHumans() }}</td>
                        <td class="px-6 py-4 text-right">
                            @if(auth()->id() !== $member->id)
                            <button wire:click="$set('deleteId', {{ $member->id }})" class="text-slate-400 hover:text-red-500 transition-colors p-1.5">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="4" class="text-center py-12 text-slate-400 text-sm">Belum ada anggota tim</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Delete Modal -->
        @if($deleteId)
        <div class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
            <div class="bg-white dark:bg-slate-800 rounded-2xl p-6 shadow-2xl w-full max-w-sm mx-4">
                <h3 class="font-bold text-slate-800 dark:text-white text-lg mb-2">Hapus Anggota?</h3>
                <p class="text-slate-500 text-sm mb-6">Anggota ini akan kehilangan akses ke sistem tenant.</p>
                <div class="flex gap-3 justify-end">
                    <button wire:click="$set('deleteId', null)" class="px-4 py-2 text-sm text-slate-600 font-medium">Batal</button>
                    <button wire:click="deleteMember({{ $deleteId }})" class="px-5 py-2 bg-red-500 hover:bg-red-600 text-white text-sm font-semibold rounded-xl transition-colors">Hapus</button>
                </div>
            </div>
        </div>
        @endif
    </div>
</x-financial-layout>
