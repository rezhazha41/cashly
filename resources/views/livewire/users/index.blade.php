<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;
use App\Models\User;
use App\Models\Outlet;
use Spatie\Permission\Models\Role;

new #[Layout('components.layouts.app')] class extends Component {
    use WithPagination;

    public $search = '';
    public $filterRole = '';
    public $filterOutlet = '';

    // Modal state
    public $isModalOpen = false;
    public $userId = null;
    public $name = '';
    public $email = '';
    public $phone = '';
    public $password = '';
    public $password_confirmation = '';
    public $outlet_id = '';
    public $selectedRole = '';
    public $is_active = true;

    // Reset password modal
    public $isResetPasswordModalOpen = false;
    public $resetUserId = null;
    public $resetUserName = '';
    public $new_password = '';
    public $new_password_confirmation = '';

    public function rules()
    {
        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email' . ($this->userId ? ',' . $this->userId : ''),
            'phone' => 'nullable|string|max:20',
            'outlet_id' => 'nullable|exists:outlets,id',
            'selectedRole' => 'required|exists:roles,name',
            'is_active' => 'boolean',
        ];

        if (!$this->userId) {
            $rules['password'] = 'required|string|min:6|confirmed';
        }

        return $rules;
    }

    public function with()
    {
        $query = User::with(['roles', 'outlet'])
            ->when($this->search, fn($q) => $q->where(function ($q) {
                $q->where('name', 'like', '%' . $this->search . '%')
                  ->orWhere('email', 'like', '%' . $this->search . '%')
                  ->orWhere('phone', 'like', '%' . $this->search . '%');
            }))
            ->when($this->filterRole, fn($q) => $q->whereHas('roles', fn($r) => $r->where('name', $this->filterRole)))
            ->when($this->filterOutlet, fn($q) => $q->where('outlet_id', $this->filterOutlet))
            ->orderBy('created_at', 'desc');

        return [
            'users' => $query->paginate(15),
            'outlets' => Outlet::where('is_active', true)->get(),
            'roles' => Role::orderBy('name')->get(),
        ];
    }

    public function openModal()
    {
        $this->resetValidation();
        $this->reset(['userId', 'name', 'email', 'phone', 'password', 'password_confirmation', 'outlet_id', 'selectedRole', 'is_active']);
        $this->is_active = true;
        $this->isModalOpen = true;
    }

    public function editModal($id)
    {
        $this->resetValidation();
        $user = User::with('roles')->findOrFail($id);
        $this->userId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->phone = $user->phone;
        $this->outlet_id = $user->outlet_id ?? '';
        $this->selectedRole = $user->roles->first()?->name ?? '';
        $this->is_active = $user->is_active;
        $this->password = '';
        $this->password_confirmation = '';
        $this->isModalOpen = true;
    }

    public function save()
    {
        $this->validate();

        $data = [
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'outlet_id' => $this->outlet_id ?: null,
            'is_active' => $this->is_active,
        ];

        if (!$this->userId && $this->password) {
            $data['password'] = bcrypt($this->password);
        }

        $user = User::updateOrCreate(
            ['id' => $this->userId],
            $data
        );

        // Sync role
        $user->syncRoles([$this->selectedRole]);

        $this->isModalOpen = false;
        session()->flash('message', $this->userId ? 'User berhasil diperbarui.' : 'User baru berhasil ditambahkan.');
    }

    public function toggleActive($id)
    {
        $user = User::findOrFail($id);
        if ($user->id === auth()->id()) {
            session()->flash('error', 'Tidak bisa menonaktifkan akun sendiri.');
            return;
        }
        $user->is_active = !$user->is_active;
        $user->save();
    }

    public function openResetPasswordModal($id)
    {
        $this->resetValidation();
        $user = User::findOrFail($id);
        $this->resetUserId = $user->id;
        $this->resetUserName = $user->name;
        $this->new_password = '';
        $this->new_password_confirmation = '';
        $this->isResetPasswordModalOpen = true;
    }

    public function resetPassword()
    {
        $this->validate([
            'new_password' => 'required|string|min:6|confirmed',
        ]);

        $user = User::findOrFail($this->resetUserId);
        $user->password = bcrypt($this->new_password);
        $user->save();

        $this->isResetPasswordModalOpen = false;
        session()->flash('message', "Password untuk {$user->name} berhasil direset.");
    }

    public function delete($id)
    {
        $user = User::findOrFail($id);
        if ($user->id === auth()->id()) {
            session()->flash('error', 'Tidak bisa menghapus akun sendiri.');
            return;
        }
        $user->delete();
        session()->flash('message', 'User berhasil dihapus.');
    }

    public function getRoleBadgeColor($roleName)
    {
        return match($roleName) {
            'super-admin' => 'bg-purple-500/20 text-purple-400 border-purple-500/30',
            'owner' => 'bg-amber-500/20 text-amber-400 border-amber-500/30',
            'manager' => 'bg-blue-500/20 text-blue-400 border-blue-500/30',
            'cashier' => 'bg-emerald-500/20 text-emerald-400 border-emerald-500/30',
            'kitchen' => 'bg-orange-500/20 text-orange-400 border-orange-500/30',
            'inventory-staff' => 'bg-cyan-500/20 text-cyan-400 border-cyan-500/30',
            default => 'bg-slate-500/20 text-slate-400 border-slate-500/30',
        };
    }
}; ?>

<div>
    <!-- Flash Messages -->
    @if(session('message'))
        <div class="mb-4 bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 px-4 py-3 rounded-xl text-sm font-medium flex items-center gap-2">
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            {{ session('message') }}
        </div>
    @endif
    @if(session('error'))
        <div class="mb-4 bg-red-500/10 border border-red-500/30 text-red-400 px-4 py-3 rounded-xl text-sm font-medium flex items-center gap-2">
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            {{ session('error') }}
        </div>
    @endif

    <!-- Header -->
    <div class="mb-6">
        <h1 class="text-2xl font-black text-slate-900 dark:text-white">Manajemen User</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Kelola semua pengguna sistem, atur role dan akses outlet.</p>
    </div>

    <!-- Toolbar -->
    <div class="mb-6 flex flex-col md:flex-row gap-4 items-start md:items-center justify-between">
        <div class="flex flex-col sm:flex-row gap-3 w-full md:w-auto">
            <!-- Search -->
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                </div>
                <input wire:model.live.debounce.300ms="search" type="search" placeholder="Cari nama / email / telepon..." class="block w-full pl-10 pr-3 py-2.5 border border-slate-200 dark:border-[#334155] rounded-xl bg-white dark:bg-[#1e293b] text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:border-rose-500 focus:ring-1 focus:ring-rose-500 text-sm">
            </div>
            <!-- Filter Role -->
            <select wire:model.live="filterRole" class="border border-slate-200 dark:border-[#334155] rounded-xl px-4 py-2.5 bg-white dark:bg-[#1e293b] text-slate-900 dark:text-white focus:outline-none focus:border-rose-500 focus:ring-1 focus:ring-rose-500 text-sm">
                <option value="">Semua Role</option>
                @foreach($roles as $role)
                    <option value="{{ $role->name }}">{{ ucfirst(str_replace('-', ' ', $role->name)) }}</option>
                @endforeach
            </select>
            <!-- Filter Outlet -->
            <select wire:model.live="filterOutlet" class="border border-slate-200 dark:border-[#334155] rounded-xl px-4 py-2.5 bg-white dark:bg-[#1e293b] text-slate-900 dark:text-white focus:outline-none focus:border-rose-500 focus:ring-1 focus:ring-rose-500 text-sm">
                <option value="">Semua Outlet</option>
                @foreach($outlets as $outletItem)
                    <option value="{{ $outletItem->id }}">{{ $outletItem->name }}</option>
                @endforeach
            </select>
        </div>

        <button wire:click="openModal" class="bg-rose-600 text-white px-5 py-2.5 rounded-xl font-bold hover:bg-rose-700 transition text-sm flex items-center gap-2 shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
            Tambah User
        </button>
    </div>

    <!-- Table -->
    <div class="bg-white dark:bg-[#1e293b] rounded-xl shadow-sm border border-slate-200 dark:border-[#334155] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 dark:bg-[#0f172a] border-b border-slate-200 dark:border-[#334155] text-xs uppercase text-slate-500 font-bold tracking-wider">
                        <th class="p-4">User</th>
                        <th class="p-4">Role</th>
                        <th class="p-4">Outlet</th>
                        <th class="p-4">Telepon</th>
                        <th class="p-4">Status</th>
                        <th class="p-4">Login Terakhir</th>
                        <th class="p-4">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-[#334155]">
                    @forelse($users as $user)
                    <tr class="hover:bg-slate-50 dark:hover:bg-[#0f172a]/50 transition-colors">
                        <td class="p-4">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-full bg-gradient-to-br from-rose-500 to-pink-600 flex items-center justify-center text-white text-sm font-bold shadow-sm">
                                    {{ strtoupper(substr($user->name, 0, 1)) }}
                                </div>
                                <div>
                                    <div class="font-bold text-slate-900 dark:text-white text-sm">{{ $user->name }}</div>
                                    <div class="text-xs text-slate-400">{{ $user->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="p-4">
                            @foreach($user->roles as $role)
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold border {{ $this->getRoleBadgeColor($role->name) }}">
                                    {{ ucfirst(str_replace('-', ' ', $role->name)) }}
                                </span>
                            @endforeach
                        </td>
                        <td class="p-4 text-sm text-slate-600 dark:text-slate-300">
                            {{ $user->outlet?->name ?? '—' }}
                        </td>
                        <td class="p-4 text-sm text-slate-400">{{ $user->phone ?? '—' }}</td>
                        <td class="p-4">
                            @if($user->is_active)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                    Aktif
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-red-500/10 text-red-400 border border-red-500/20">
                                    <span class="w-1.5 h-1.5 rounded-full bg-red-400"></span>
                                    Nonaktif
                                </span>
                            @endif
                        </td>
                        <td class="p-4 text-sm text-slate-400">
                            {{ $user->last_login_at ? \Carbon\Carbon::parse($user->last_login_at)->diffForHumans() : '—' }}
                        </td>
                        <td class="p-4">
                            <div class="flex items-center gap-1">
                                <button wire:click="editModal({{ $user->id }})" class="p-2 text-slate-400 hover:text-rose-400 hover:bg-rose-500/10 rounded-lg transition" title="Edit">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                </button>
                                <button wire:click="openResetPasswordModal({{ $user->id }})" class="p-2 text-slate-400 hover:text-amber-400 hover:bg-amber-500/10 rounded-lg transition" title="Reset Password">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path></svg>
                                </button>
                                <button wire:click="toggleActive({{ $user->id }})" class="p-2 text-slate-400 hover:text-{{ $user->is_active ? 'red' : 'emerald' }}-400 hover:bg-{{ $user->is_active ? 'red' : 'emerald' }}-500/10 rounded-lg transition" title="{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}">
                                    @if($user->is_active)
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"></path></svg>
                                    @else
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                    @endif
                                </button>
                                @if($user->id !== auth()->id())
                                <button wire:click="delete({{ $user->id }})" wire:confirm="Yakin hapus user {{ $user->name }}?" class="p-2 text-slate-400 hover:text-red-400 hover:bg-red-500/10 rounded-lg transition" title="Hapus">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="p-12 text-center">
                            <div class="text-slate-500">
                                <svg class="w-12 h-12 mx-auto mb-3 opacity-30" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z"></path></svg>
                                <p class="font-medium">Belum ada user terdaftar.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-100 dark:border-[#334155]">
            {{ $users->links() }}
        </div>
    </div>

    <!-- Create/Edit User Modal -->
    @if($isModalOpen)
    <div class="modal-overlay">
        <div class="modal-backdrop" wire:click="$set('isModalOpen', false)"></div>
        <div class="modal-content max-w-lg bg-white dark:bg-[#1e293b] rounded-2xl shadow-2xl border border-slate-200 dark:border-[#334155] animate-fadeIn">
                <form wire:submit="save">
                    <div class="px-6 py-4 border-b border-slate-200 dark:border-[#334155]">
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white">
                            {{ $userId ? 'Edit User' : 'Tambah User Baru' }}
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ $userId ? 'Perbarui data user.' : 'Isi data lengkap untuk membuat user baru.' }}</p>
                    </div>

                    <div class="p-6 space-y-4">
                        <!-- Name -->
                        <div>
                            <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1.5">Nama Lengkap</label>
                            <input type="text" wire:model="name" class="block w-full border border-slate-200 dark:border-[#334155] rounded-xl bg-white dark:bg-[#0f172a] text-slate-900 dark:text-white px-4 py-2.5 text-sm focus:border-rose-500 focus:ring-rose-500 placeholder-slate-400" placeholder="Masukkan nama lengkap">
                            @error('name') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <!-- Email -->
                        <div>
                            <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1.5">Email</label>
                            <input type="email" wire:model="email" class="block w-full border border-slate-200 dark:border-[#334155] rounded-xl bg-white dark:bg-[#0f172a] text-slate-900 dark:text-white px-4 py-2.5 text-sm focus:border-rose-500 focus:ring-rose-500 placeholder-slate-400" placeholder="user@email.com">
                            @error('email') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <!-- Phone -->
                        <div>
                            <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1.5">Telepon</label>
                            <input type="text" wire:model="phone" class="block w-full border border-slate-200 dark:border-[#334155] rounded-xl bg-white dark:bg-[#0f172a] text-slate-900 dark:text-white px-4 py-2.5 text-sm focus:border-rose-500 focus:ring-rose-500 placeholder-slate-400" placeholder="08xxxxxxxxxx">
                            @error('phone') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <!-- Role -->
                            <div>
                                <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1.5">Role</label>
                                <select wire:model="selectedRole" class="block w-full border border-slate-200 dark:border-[#334155] rounded-xl bg-white dark:bg-[#0f172a] text-slate-900 dark:text-white px-4 py-2.5 text-sm focus:border-rose-500 focus:ring-rose-500">
                                    <option value="">-- Pilih Role --</option>
                                    @foreach($roles as $role)
                                        <option value="{{ $role->name }}">{{ ucfirst(str_replace('-', ' ', $role->name)) }}</option>
                                    @endforeach
                                </select>
                                @error('selectedRole') <span class="text-red-400 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <!-- Outlet -->
                            <div>
                                <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1.5">Outlet</label>
                                <select wire:model="outlet_id" class="block w-full border border-slate-200 dark:border-[#334155] rounded-xl bg-white dark:bg-[#0f172a] text-slate-900 dark:text-white px-4 py-2.5 text-sm focus:border-rose-500 focus:ring-rose-500">
                                    <option value="">-- Tidak ada --</option>
                                    @foreach($outlets as $outletItem)
                                        <option value="{{ $outletItem->id }}">{{ $outletItem->name }}</option>
                                    @endforeach
                                </select>
                                @error('outlet_id') <span class="text-red-400 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <!-- Password (only for create) -->
                        @if(!$userId)
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-bold text-slate-300 mb-1.5">Password</label>
                                <input type="password" wire:model="password" class="block w-full border border-[#334155] rounded-xl bg-[#0f172a] text-white px-4 py-2.5 text-sm focus:border-rose-500 focus:ring-rose-500 placeholder-slate-500" placeholder="Min. 6 karakter">
                                @error('password') <span class="text-red-400 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-slate-300 mb-1.5">Konfirmasi</label>
                                <input type="password" wire:model="password_confirmation" class="block w-full border border-[#334155] rounded-xl bg-[#0f172a] text-white px-4 py-2.5 text-sm focus:border-rose-500 focus:ring-rose-500 placeholder-slate-500" placeholder="Ulangi password">
                            </div>
                        </div>
                        @endif

                        <!-- Active Toggle -->
                        <div class="flex items-center gap-3 pt-2">
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" wire:model="is_active" class="sr-only peer">
                                <div class="w-9 h-5 bg-slate-600 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-rose-500"></div>
                            </label>
                            <span class="text-sm font-medium text-slate-700 dark:text-slate-300">User Aktif</span>
                        </div>
                    </div>

                    <div class="px-6 py-4 flex gap-3 flex-row-reverse border-t border-slate-200 dark:border-[#334155] bg-slate-50 dark:bg-[#0f172a]">
                        <button type="submit" class="inline-flex justify-center rounded-xl px-5 py-2.5 bg-rose-600 text-sm font-bold text-white hover:bg-rose-700 transition shadow-sm">
                            {{ $userId ? 'Perbarui' : 'Simpan User' }}
                        </button>
                        <button type="button" wire:click="$set('isModalOpen', false)" class="inline-flex justify-center rounded-xl border border-slate-200 dark:border-slate-600 px-5 py-2.5 bg-white dark:bg-[#1e293b] text-sm font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition">
                            Batal
                        </button>
                    </div>
                </form>
        </div>
    </div>
    @endif

    <!-- Reset Password Modal -->
    @if($isResetPasswordModalOpen)
    <div class="modal-overlay">
        <div class="modal-backdrop" wire:click="$set('isResetPasswordModalOpen', false)"></div>
        <div class="modal-content max-w-md bg-white dark:bg-[#1e293b] rounded-2xl shadow-2xl border border-slate-200 dark:border-[#334155] animate-fadeIn">
                <form wire:submit="resetPassword">
                    <div class="bg-[#0f172a] px-6 py-4 border-b border-slate-700">
                        <h3 class="text-lg font-bold text-white">Reset Password</h3>
                        <p class="text-xs text-slate-400 mt-0.5">Reset password untuk <strong class="text-white">{{ $resetUserName }}</strong></p>
                    </div>

                    <div class="p-6 space-y-4">
                        <div>
                            <label class="block text-sm font-bold text-slate-300 mb-1.5">Password Baru</label>
                            <input type="password" wire:model="new_password" class="block w-full border border-[#334155] rounded-xl bg-[#0f172a] text-white px-4 py-2.5 text-sm focus:border-rose-500 focus:ring-rose-500 placeholder-slate-500" placeholder="Min. 6 karakter">
                            @error('new_password') <span class="text-red-400 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-slate-300 mb-1.5">Konfirmasi Password Baru</label>
                            <input type="password" wire:model="new_password_confirmation" class="block w-full border border-[#334155] rounded-xl bg-[#0f172a] text-white px-4 py-2.5 text-sm focus:border-rose-500 focus:ring-rose-500 placeholder-slate-500" placeholder="Ulangi password">
                        </div>
                    </div>

                    <div class="px-6 py-4 flex gap-3 flex-row-reverse border-t border-slate-200 dark:border-[#334155] bg-slate-50 dark:bg-[#0f172a]">
                        <button type="submit" class="inline-flex justify-center rounded-xl px-5 py-2.5 bg-amber-600 text-sm font-bold text-white hover:bg-amber-700 transition shadow-sm">
                            Reset Password
                        </button>
                        <button type="button" wire:click="$set('isResetPasswordModalOpen', false)" class="inline-flex justify-center rounded-xl border border-slate-200 dark:border-slate-600 px-5 py-2.5 bg-white dark:bg-[#1e293b] text-sm font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition">
                            Batal
                        </button>
                    </div>
                </form>
        </div>
    </div>
    @endif
</div>
