<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;
use App\Models\Supplier;

new #[Layout('components.layouts.app')] class extends Component {
    use WithPagination;

    public $search = '';
    public $isModalOpen = false;
    public $isDeleteModalOpen = false;
    public $supplierId = null;
    public $name = '';
    public $contact_person = '';
    public $phone = '';
    public $email = '';
    public $address = '';
    public $is_active = true;

    public function rules()
    {
        return [
            'name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
        ];
    }

    public function updatedSearch() { $this->resetPage(); }

    public function with()
    {
        $user = auth()->user();
        $outletId = $user ? $user->outlet_id : null;

        return [
            'suppliers' => Supplier::query()
                ->when($outletId, fn($q) => $q->where('outlet_id', $outletId))
                ->when($this->search, fn($q) => $q->where(function ($q) {
                    $q->where('name', 'like', '%' . $this->search . '%')
                      ->orWhere('contact_person', 'like', '%' . $this->search . '%')
                      ->orWhere('phone', 'like', '%' . $this->search . '%');
                }))
                ->withCount('purchases')
                ->orderBy('name')
                ->paginate(15),
        ];
    }

    public function openModal()
    {
        $this->resetValidation();
        $this->reset(['supplierId', 'name', 'contact_person', 'phone', 'email', 'address']);
        $this->is_active = true;
        $this->isModalOpen = true;
    }

    public function editModal($id)
    {
        $this->resetValidation();
        $s = Supplier::findOrFail($id);
        $this->supplierId = $s->id;
        $this->name = $s->name;
        $this->contact_person = $s->contact_person ?? '';
        $this->phone = $s->phone ?? '';
        $this->email = $s->email ?? '';
        $this->address = $s->address ?? '';
        $this->is_active = $s->is_active;
        $this->isModalOpen = true;
    }

    public function save()
    {
        $this->validate();
        $user = auth()->user();

        Supplier::updateOrCreate(
            ['id' => $this->supplierId],
            [
                'outlet_id' => $user->outlet_id ?? 1,
                'name' => $this->name,
                'contact_person' => $this->contact_person,
                'phone' => $this->phone,
                'email' => $this->email,
                'address' => $this->address,
                'is_active' => $this->is_active,
            ]
        );

        $this->isModalOpen = false;
    }

    public function confirmDelete($id)
    {
        $this->supplierId = $id;
        $this->isDeleteModalOpen = true;
    }

    public function delete()
    {
        Supplier::findOrFail($this->supplierId)->delete();
        $this->isDeleteModalOpen = false;
    }
}; ?>

<div>
    <div class="mb-6">
        <h1 class="text-2xl font-black text-slate-900 dark:text-white">Supplier</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Data pemasok bahan baku untuk inventory.</p>
    </div>

    <div class="mb-6 flex flex-col sm:flex-row gap-4 items-start sm:items-center justify-between">
        <div class="relative w-full sm:w-80">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
            </div>
            <input wire:model.live.debounce.300ms="search" type="search" placeholder="Cari supplier..." class="block w-full pl-10 pr-3 py-2.5 border border-slate-200 dark:border-[#334155] rounded-xl bg-white dark:bg-[#1e293b] text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:border-rose-500 focus:ring-1 focus:ring-rose-500 text-sm">
        </div>
        <button wire:click="openModal" class="bg-rose-600 text-white px-5 py-2.5 rounded-xl font-bold hover:bg-rose-700 transition text-sm flex items-center gap-2 shrink-0 shadow-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
            Tambah Supplier
        </button>
    </div>

    <div class="bg-white dark:bg-[#1e293b] rounded-xl shadow-sm border border-slate-200 dark:border-[#334155] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 dark:bg-[#0f172a] border-b border-slate-200 dark:border-[#334155] text-xs uppercase text-slate-500 font-bold tracking-wider">
                        <th class="p-4">Nama Supplier</th>
                        <th class="p-4">Kontak</th>
                        <th class="p-4">Telepon</th>
                        <th class="p-4">Email</th>
                        <th class="p-4">PO</th>
                        <th class="p-4">Status</th>
                        <th class="p-4">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-[#334155]">
                    @forelse($suppliers as $supplier)
                    <tr class="hover:bg-slate-50 dark:hover:bg-[#0f172a]/50 transition-colors">
                        <td class="p-4">
                            <div class="font-bold text-slate-900 dark:text-white text-sm">{{ $supplier->name }}</div>
                            @if($supplier->address)
                                <div class="text-xs text-slate-400 mt-0.5 truncate max-w-48">{{ $supplier->address }}</div>
                            @endif
                        </td>
                        <td class="p-4 text-sm text-slate-600 dark:text-slate-300">{{ $supplier->contact_person ?? '—' }}</td>
                        <td class="p-4 text-sm text-slate-500 dark:text-slate-400">{{ $supplier->phone ?? '—' }}</td>
                        <td class="p-4 text-sm text-slate-500 dark:text-slate-400">{{ $supplier->email ?? '—' }}</td>
                        <td class="p-4">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 dark:bg-[#0f172a] text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-[#334155]">
                                {{ $supplier->purchases_count }} order
                            </span>
                        </td>
                        <td class="p-4">
                            @if($supplier->is_active)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-500/20">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>Aktif
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-red-50 dark:bg-red-500/10 text-red-600 dark:text-red-400 border border-red-200 dark:border-red-500/20">
                                    <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>Nonaktif
                                </span>
                            @endif
                        </td>
                        <td class="p-4">
                            <div class="flex items-center gap-1">
                                <button wire:click="editModal({{ $supplier->id }})" class="p-2 text-slate-400 hover:text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-500/10 rounded-lg transition" title="Edit">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                </button>
                                <button wire:click="confirmDelete({{ $supplier->id }})" class="p-2 text-slate-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-500/10 rounded-lg transition" title="Hapus">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="p-12 text-center text-slate-400">
                            <svg class="w-12 h-12 mx-auto mb-3 opacity-30" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                            <p class="font-medium">Belum ada supplier terdaftar.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-100 dark:border-[#334155]">
            {{ $suppliers->links() }}
        </div>
    </div>

    <!-- Form Modal -->
    @if($isModalOpen)
    <div class="modal-overlay" x-data x-init="$nextTick(() => $refs.firstInput?.focus())">
        <div class="modal-backdrop" wire:click="$set('isModalOpen', false)"></div>
        <div class="modal-content max-w-lg bg-white dark:bg-[#1e293b] rounded-2xl shadow-2xl border border-slate-200 dark:border-[#334155] animate-fadeIn">
            <form wire:submit="save">
                <div class="px-6 py-4 border-b border-slate-200 dark:border-[#334155]">
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white">{{ $supplierId ? 'Edit Supplier' : 'Tambah Supplier Baru' }}</h3>
                </div>
                <div class="p-6 space-y-4">
                    <div>
                        <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1.5">Nama Supplier <span class="text-rose-500">*</span></label>
                        <input type="text" wire:model="name" x-ref="firstInput" class="block w-full border border-slate-200 dark:border-[#334155] rounded-xl bg-white dark:bg-[#0f172a] text-slate-900 dark:text-white px-4 py-2.5 text-sm focus:border-rose-500 focus:ring-rose-500 placeholder-slate-400" placeholder="PT. Supplier Indonesia">
                        @error('name') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1.5">Contact Person</label>
                            <input type="text" wire:model="contact_person" class="block w-full border border-slate-200 dark:border-[#334155] rounded-xl bg-white dark:bg-[#0f172a] text-slate-900 dark:text-white px-4 py-2.5 text-sm focus:border-rose-500 focus:ring-rose-500 placeholder-slate-400" placeholder="Nama kontak">
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1.5">Telepon</label>
                            <input type="text" wire:model="phone" class="block w-full border border-slate-200 dark:border-[#334155] rounded-xl bg-white dark:bg-[#0f172a] text-slate-900 dark:text-white px-4 py-2.5 text-sm focus:border-rose-500 focus:ring-rose-500 placeholder-slate-400" placeholder="08xxx">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1.5">Email</label>
                        <input type="email" wire:model="email" class="block w-full border border-slate-200 dark:border-[#334155] rounded-xl bg-white dark:bg-[#0f172a] text-slate-900 dark:text-white px-4 py-2.5 text-sm focus:border-rose-500 focus:ring-rose-500 placeholder-slate-400" placeholder="supplier@email.com">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1.5">Alamat</label>
                        <textarea wire:model="address" rows="2" class="block w-full border border-slate-200 dark:border-[#334155] rounded-xl bg-white dark:bg-[#0f172a] text-slate-900 dark:text-white px-4 py-2.5 text-sm focus:border-rose-500 focus:ring-rose-500 placeholder-slate-400" placeholder="Alamat lengkap supplier"></textarea>
                    </div>
                    <div class="flex items-center gap-3 pt-2">
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" wire:model="is_active" class="sr-only peer">
                            <div class="w-9 h-5 bg-slate-300 dark:bg-slate-600 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-rose-500"></div>
                        </label>
                        <span class="text-sm font-medium text-slate-700 dark:text-slate-300">Supplier Aktif</span>
                    </div>
                </div>
                <div class="px-6 py-4 flex gap-3 flex-row-reverse border-t border-slate-200 dark:border-[#334155] bg-slate-50 dark:bg-[#0f172a]">
                    <button type="submit" class="inline-flex justify-center rounded-xl px-5 py-2.5 bg-rose-600 text-sm font-bold text-white hover:bg-rose-700 transition shadow-sm">
                        {{ $supplierId ? 'Perbarui' : 'Simpan Supplier' }}
                    </button>
                    <button type="button" wire:click="$set('isModalOpen', false)" class="inline-flex justify-center rounded-xl border border-slate-200 dark:border-slate-600 px-5 py-2.5 bg-white dark:bg-[#1e293b] text-sm font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif

    <!-- Delete Confirmation Modal -->
    @if($isDeleteModalOpen)
    <div class="modal-overlay">
        <div class="modal-backdrop" wire:click="$set('isDeleteModalOpen', false)"></div>
        <div class="modal-content max-w-sm bg-white dark:bg-[#1e293b] rounded-2xl shadow-2xl border border-slate-200 dark:border-[#334155] animate-fadeIn">
            <div class="p-6 text-center">
                <div class="w-14 h-14 mx-auto bg-red-50 dark:bg-red-500/10 rounded-full flex items-center justify-center mb-4">
                    <svg class="w-7 h-7 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                </div>
                <h3 class="text-lg font-bold text-slate-900 dark:text-white mb-2">Hapus Supplier?</h3>
                <p class="text-sm text-slate-500 dark:text-slate-400">Data supplier akan dihapus secara permanen. Tindakan ini tidak dapat dibatalkan.</p>
            </div>
            <div class="px-6 py-4 flex gap-3 border-t border-slate-200 dark:border-[#334155] bg-slate-50 dark:bg-[#0f172a]">
                <button wire:click="$set('isDeleteModalOpen', false)" class="flex-1 rounded-xl border border-slate-200 dark:border-slate-600 px-4 py-2.5 bg-white dark:bg-[#1e293b] text-sm font-bold text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition">Batal</button>
                <button wire:click="delete" class="flex-1 rounded-xl px-4 py-2.5 bg-red-600 text-sm font-bold text-white hover:bg-red-700 transition shadow-sm">Hapus</button>
            </div>
        </div>
    </div>
    @endif
</div>
