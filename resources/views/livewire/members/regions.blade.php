<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;
use App\Models\MemberRegion;

new #[Layout('components.layouts.app')] class extends Component {
    use WithPagination;

    public $search = '';
    public $isModalOpen = false;
    public $isDeleteModalOpen = false;
    public $regionId = null;
    public $name = '';
    public $is_active = true;

    public function rules() 
    {
        return [
            'name' => 'required|string|max:255',
            'is_active' => 'boolean',
        ];
    }

    public function updatedSearch() { $this->resetPage(); }

    public function with()
    {
        return [
            'regions' => MemberRegion::withCount('members')
                ->where('name', 'like', '%' . $this->search . '%')
                ->orderBy('name')
                ->paginate(15)
        ];
    }

    public function openModal() 
    {
        $this->resetValidation();
        $this->reset(['regionId', 'name']);
        $this->is_active = true;
        $this->isModalOpen = true;
    }

    public function editModal($id) 
    {
        $this->resetValidation();
        $region = MemberRegion::findOrFail($id);
        $this->regionId = $region->id;
        $this->name = $region->name;
        $this->is_active = $region->is_active;
        $this->isModalOpen = true;
    }

    public function save() 
    {
        $this->validate();
        
        MemberRegion::updateOrCreate(
            ['id' => $this->regionId],
            [
                'name' => $this->name,
                'is_active' => $this->is_active,
            ]
        );
        
        $this->isModalOpen = false;
        session()->flash('message', 'Data wilayah berhasil disimpan.');
    }

    public function confirmDelete($id)
    {
        $this->regionId = $id;
        $this->isDeleteModalOpen = true;
    }

    public function delete()
    {
        MemberRegion::findOrFail($this->regionId)->delete();
        $this->isDeleteModalOpen = false;
        session()->flash('message', 'Data wilayah berhasil dihapus.');
    }
}; ?>

<div>
    <x-slot name="title">Wilayah Member</x-slot>

    <!-- Flash Message -->
    @if(session('message'))
        <div class="mb-4 bg-emerald-500/10 border border-emerald-500/30 text-emerald-600 dark:text-emerald-400 px-4 py-3 rounded-xl text-sm font-medium flex items-center gap-2">
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            {{ session('message') }}
        </div>
    @endif

    <div class="mb-6 flex flex-col md:flex-row md:justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-900 dark:text-white">Wilayah Member</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Kelola data wilayah atau cabang untuk pemetaan member.</p>
        </div>
        <div class="flex flex-col sm:flex-row gap-3 w-full md:w-auto">
            <div class="relative">
                <input wire:model.live.debounce.300ms="search" type="search" placeholder="Cari wilayah..." class="block w-full pl-10 pr-3 py-2.5 border border-slate-200 dark:border-[#334155] rounded-xl bg-white dark:bg-[#1e293b] text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:border-rose-500 focus:ring-1 focus:ring-rose-500 text-sm">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                </div>
            </div>
            <button wire:click="openModal" class="bg-rose-600 text-white px-5 py-2.5 rounded-xl font-bold hover:bg-rose-700 transition flex items-center justify-center gap-2 text-sm shadow-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                Tambah Wilayah
            </button>
        </div>
    </div>

    <!-- Data Table -->
    <div class="bg-white dark:bg-[#1e293b] rounded-2xl shadow-sm border border-slate-200 dark:border-[#334155] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 dark:bg-[#0f172a] border-b border-slate-200 dark:border-[#334155] text-xs uppercase text-slate-500 font-bold tracking-wider">
                        <th class="p-4">ID</th>
                        <th class="p-4">Nama Wilayah</th>
                        <th class="p-4">Jumlah Member</th>
                        <th class="p-4 text-center">Status</th>
                        <th class="p-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-[#334155]">
                    @forelse($regions as $region)
                    <tr class="hover:bg-slate-50 dark:hover:bg-[#0f172a]/50 transition-colors">
                        <td class="p-4 text-sm text-slate-500 dark:text-slate-400">#{{ $region->id }}</td>
                        <td class="p-4 font-bold text-slate-900 dark:text-white">{{ $region->name }}</td>
                        <td class="p-4">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 dark:bg-[#0f172a] text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-[#334155]">
                                {{ $region->members_count }} member
                            </span>
                        </td>
                        <td class="p-4 text-center">
                            @if($region->is_active)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-500/20">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>Aktif
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-red-50 dark:bg-red-500/10 text-red-600 dark:text-red-400 border border-red-200 dark:border-red-500/20">
                                    <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>Nonaktif
                                </span>
                            @endif
                        </td>
                        <td class="p-4 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <button wire:click="editModal({{ $region->id }})" class="p-2 text-slate-400 hover:text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-500/10 rounded-lg transition" title="Edit">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                </button>
                                <button wire:click="confirmDelete({{ $region->id }})" class="p-2 text-slate-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-500/10 rounded-lg transition" title="Hapus">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="p-12 text-center">
                            <svg class="w-12 h-12 mx-auto mb-3 opacity-30 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            <p class="font-medium text-slate-500">Belum ada data wilayah member.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-100 dark:border-[#334155]">
            {{ $regions->links() }}
        </div>
    </div>

    <!-- Form Modal -->
    @if($isModalOpen)
    <div class="modal-overlay">
        <div class="modal-backdrop" wire:click="$set('isModalOpen', false)"></div>
        <div class="modal-content max-w-sm bg-white dark:bg-[#1e293b] rounded-2xl shadow-2xl border border-slate-200 dark:border-[#334155] animate-fadeIn">
            <form wire:submit="save">
                <div class="px-6 py-4 border-b border-slate-200 dark:border-[#334155]">
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white">{{ $regionId ? 'Edit Wilayah' : 'Tambah Wilayah' }}</h3>
                </div>
                <div class="p-6 space-y-4">
                    <div>
                        <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1.5">Nama Wilayah <span class="text-rose-500">*</span></label>
                        <input type="text" wire:model="name" class="block w-full border border-slate-200 dark:border-[#334155] rounded-xl bg-white dark:bg-[#0f172a] text-slate-900 dark:text-white px-4 py-2.5 text-sm focus:border-rose-500 focus:ring-rose-500 placeholder-slate-400" placeholder="Cth: Jabodetabek, Jawa Barat, dll">
                        @error('name') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                    </div>
                    
                    <div class="flex items-center gap-3 pt-2">
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" wire:model="is_active" class="sr-only peer">
                            <div class="w-9 h-5 bg-slate-300 dark:bg-slate-600 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-rose-500"></div>
                        </label>
                        <span class="text-sm font-medium text-slate-700 dark:text-slate-300">Wilayah Aktif</span>
                    </div>
                </div>
                <div class="px-6 py-4 flex gap-3 flex-row-reverse border-t border-slate-200 dark:border-[#334155] bg-slate-50 dark:bg-[#0f172a]">
                    <button type="submit" class="inline-flex justify-center rounded-xl px-5 py-2.5 bg-rose-600 text-sm font-bold text-white hover:bg-rose-700 transition shadow-sm">
                        {{ $regionId ? 'Perbarui' : 'Simpan' }}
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
                <h3 class="text-lg font-bold text-slate-900 dark:text-white mb-2">Hapus Wilayah?</h3>
                <p class="text-sm text-slate-500 dark:text-slate-400">Menghapus wilayah ini tidak akan menghapus data member yang ada di dalamnya, namun field wilayah member akan menjadi kosong.</p>
            </div>
            <div class="px-6 py-4 flex gap-3 border-t border-slate-200 dark:border-[#334155] bg-slate-50 dark:bg-[#0f172a]">
                <button wire:click="$set('isDeleteModalOpen', false)" class="flex-1 rounded-xl border border-slate-200 dark:border-slate-600 px-4 py-2.5 bg-white dark:bg-[#1e293b] text-sm font-bold text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition">Batal</button>
                <button wire:click="delete" class="flex-1 rounded-xl px-4 py-2.5 bg-red-600 text-sm font-bold text-white hover:bg-red-700 transition shadow-sm">Hapus</button>
            </div>
        </div>
    </div>
    @endif
</div>
