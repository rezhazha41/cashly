<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use App\Models\Ingredient;
use App\Models\Outlet;

new #[Layout('components.layouts.app')] class extends Component {
    
    public $ingredients;
    public $outlets;
    
    // Form variables
    public $ingredient_id = null;
    public $form_outlet_id;
    public $form_name = '';
    public $form_sku = '';
    public $form_unit = 'Gram';
    public $form_cost_per_unit = 0;
    public $form_current_stock = 0;
    public $form_reorder_level = 0;
    public $form_is_active = true;
    
    public $isModalOpen = false;
    public $isDeleteModalOpen = false;
    
    public function mount()
    {
        $this->outlets = Outlet::all();
        $this->loadData();
    }
    
    public function loadData()
    {
        $this->ingredients = Ingredient::with('outlet')->get();
    }
    
    public function openModal($id = null)
    {
        $this->resetValidation();
        $this->resetForm();
        
        if ($id) {
            $ingredient = Ingredient::findOrFail($id);
            $this->ingredient_id = $ingredient->id;
            $this->form_outlet_id = $ingredient->outlet_id;
            $this->form_name = $ingredient->name;
            $this->form_sku = $ingredient->sku;
            $this->form_unit = $ingredient->unit;
            $this->form_cost_per_unit = $ingredient->cost_per_unit;
            $this->form_current_stock = $ingredient->current_stock;
            $this->form_reorder_level = $ingredient->reorder_level;
            $this->form_is_active = $ingredient->is_active;
        } else {
            // Default active outlet
            $this->form_outlet_id = $this->outlets->first()?->id;
        }
        
        $this->isModalOpen = true;
    }
    
    public function closeModal()
    {
        $this->isModalOpen = false;
    }
    
    public function resetForm()
    {
        $this->ingredient_id = null;
        $this->form_outlet_id = null;
        $this->form_name = '';
        $this->form_sku = '';
        $this->form_unit = 'Gram';
        $this->form_cost_per_unit = 0;
        $this->form_current_stock = 0;
        $this->form_reorder_level = 0;
        $this->form_is_active = true;
    }
    
    public function store()
    {
        $this->validate([
            'form_outlet_id' => 'required|exists:outlets,id',
            'form_name' => 'required|string|max:255',
            'form_unit' => 'required|string|max:50',
            'form_cost_per_unit' => 'required|numeric|min:0',
            'form_current_stock' => 'required|numeric|min:0',
        ]);
        
        Ingredient::updateOrCreate(
            ['id' => $this->ingredient_id],
            [
                'outlet_id' => $this->form_outlet_id,
                'name' => $this->form_name,
                'sku' => $this->form_sku,
                'unit' => $this->form_unit,
                'cost_per_unit' => $this->form_cost_per_unit,
                'current_stock' => $this->form_current_stock,
                'reorder_level' => $this->form_reorder_level,
                'is_active' => $this->form_is_active,
            ]
        );
        
        $this->closeModal();
        $this->loadData();
    }
    
    public function confirmDelete($id)
    {
        $this->ingredient_id = $id;
        $this->isDeleteModalOpen = true;
    }
    
    public function delete()
    {
        Ingredient::findOrFail($this->ingredient_id)->delete();
        $this->isDeleteModalOpen = false;
        $this->loadData();
    }
}; ?>

<div class="h-full">
    <x-slot:header>Inventaris Bahan Baku</x-slot:header>

    <div class="bg-white dark:bg-[#1e293b] rounded-2xl border border-slate-200 dark:border-[#334155] shadow-sm overflow-hidden flex flex-col h-full">
        <!-- Top Action Bar -->
        <div class="p-6 border-b border-slate-200 dark:border-[#334155] flex justify-between items-center shrink-0">
            <div>
                <h3 class="text-lg font-bold text-slate-900 dark:text-white">Daftar Inventaris</h3>
                <p class="text-sm text-slate-500 dark:text-slate-400">Kelola stok bahan mentah/baku Anda (contoh: Kopi Bubuk, Gula, Susu).</p>
            </div>
            <button wire:click="openModal" class="bg-rose-600 hover:bg-rose-700 text-slate-900 dark:text-white px-4 py-2.5 rounded-xl font-bold transition flex items-center gap-2 shadow-sm border border-rose-500">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                Tambah Bahan
            </button>
        </div>

        <!-- Table Content -->
        <div class="flex-1 overflow-auto bg-slate-50 dark:bg-[#0f172a]">
            @if($ingredients->isEmpty())
                <div class="flex flex-col items-center justify-center p-12 text-slate-500 dark:text-slate-400">
                    <div class="w-16 h-16 bg-white dark:bg-[#1e293b] rounded-full flex items-center justify-center mb-4 border border-slate-200 dark:border-[#334155]">
                        <svg class="w-8 h-8 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                    </div>
                    <p class="text-lg font-medium text-slate-900 dark:text-white mb-1">Belum ada Bahan Baku</p>
                    <p class="text-sm">Silakan buat data baru untuk resep produk Anda.</p>
                </div>
            @else
                <table class="min-w-full divide-y divide-[#334155]">
                    <thead class="bg-white dark:bg-[#1e293b] sticky top-0 z-10">
                        <tr>
                            <th scope="col" class="px-6 py-4 text-left font-bold text-slate-600 dark:text-slate-300 uppercase tracking-widest text-xs">Nama Bahan</th>
                            <th scope="col" class="px-6 py-4 text-left font-bold text-slate-600 dark:text-slate-300 uppercase tracking-widest text-xs">SKU</th>
                            <th scope="col" class="px-6 py-4 text-center font-bold text-slate-600 dark:text-slate-300 uppercase tracking-widest text-xs">Satuan</th>
                            <th scope="col" class="px-6 py-4 text-right font-bold text-slate-600 dark:text-slate-300 uppercase tracking-widest text-xs">Stok Saat Ini</th>
                            <th scope="col" class="px-6 py-4 text-right font-bold text-slate-600 dark:text-slate-300 uppercase tracking-widest text-xs">Nilai Modal (HPP)/Unit</th>
                            <th scope="col" class="px-6 py-4 text-center font-bold text-slate-600 dark:text-slate-300 uppercase tracking-widest text-xs">Status</th>
                            <th scope="col" class="px-6 py-4 text-right font-bold text-slate-600 dark:text-slate-300 uppercase tracking-widest text-xs">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#334155]">
                        @foreach($ingredients as $ing)
                            <tr class="hover:bg-white dark:bg-[#1e293b]/50 transition border-slate-200 dark:border-[#334155]">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="font-bold text-slate-900 dark:text-white">{{ $ing->name }}</div>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{{ $ing->outlet->name }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-500 dark:text-slate-400">
                                    {{ $ing->sku ?? '-' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                    <span class="inline-flex py-1 px-3 rounded-md text-xs font-bold bg-white dark:bg-[#1e293b] text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-[#334155]">{{ $ing->unit }}</span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right">
                                    <span class="text-slate-900 dark:text-white font-bold">{{ $ing->current_stock }}</span>
                                    @if($ing->current_stock <= $ing->reorder_level && $ing->reorder_level > 0)
                                        <div class="text-[10px] text-yellow-500 font-bold mt-1 uppercase">Stok Menipis</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm text-rose-400 font-medium">
                                    Rp {{ number_format($ing->cost_per_unit, 0, ',', '.') }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                    @if($ing->is_active)
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 uppercase tracking-wider">Aktif</span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-500/10 text-rose-400 border border-rose-500/20 uppercase tracking-wider">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <div class="flex justify-end gap-3">
                                        <button wire:click="openModal({{ $ing->id }})" class="text-slate-500 dark:text-slate-400 hover:text-rose-500 transition" title="Edit Data">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                                        </button>
                                        <button wire:click="confirmDelete({{ $ing->id }})" class="text-slate-500 hover:text-red-500 transition" title="Hapus Data">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>

    <!-- Form Modal -->
    @if($isModalOpen)
    <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-slate-50 dark:bg-[#0f172a]/90 backdrop-blur-sm transition-opacity" wire:click="closeModal"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            <div class="inline-block align-bottom bg-white dark:bg-[#1e293b] border border-slate-200 dark:border-[#334155] rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-xl w-full">
                <form wire:submit="store">
                    <div class="bg-white dark:bg-[#1e293b] px-6 py-5 border-b border-slate-200 dark:border-[#334155]">
                        <h3 class="text-xl font-bold text-slate-900 dark:text-white" id="modal-title">
                            {{ $ingredient_id ? 'Tinjau / Edit Bahan' : 'Tambah Bahan Baku Baru' }}
                        </h3>
                    </div>
                    <div class="px-6 py-5 space-y-5 flex-1 max-h-[60vh] overflow-y-auto scrollbar-hide">
                        <!-- Outlet -->
                        <div>
                            <label class="block text-sm font-bold text-slate-600 dark:text-slate-300 mb-1">Outlet <span class="text-rose-500">*</span></label>
                            <select wire:model="form_outlet_id" class="w-full bg-slate-50 dark:bg-[#0f172a] border border-slate-200 dark:border-[#334155] text-slate-900 dark:text-white rounded-xl focus:ring-rose-500 focus:border-rose-500 py-2.5 px-3">
                                <option value="">-- Pilih Outlet --</option>
                                @foreach($outlets as $outlet)
                                    <option value="{{ $outlet->id }}">{{ $outlet->name }}</option>
                                @endforeach
                            </select>
                            @error('form_outlet_id') <span class="text-red-400 text-xs font-medium">{{ $message }}</span> @enderror
                        </div>

                        <!-- Name & SKU -->
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-bold text-slate-600 dark:text-slate-300 mb-1">Nama Bahan <span class="text-rose-500">*</span></label>
                                <input type="text" wire:model="form_name" placeholder="Misal: Biji Kopi Arabica" class="w-full bg-slate-50 dark:bg-[#0f172a] border border-slate-200 dark:border-[#334155] text-slate-900 dark:text-white rounded-xl focus:ring-rose-500 focus:border-rose-500 py-2.5 px-4">
                                @error('form_name') <span class="text-red-400 text-xs font-medium">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-slate-600 dark:text-slate-300 mb-1">Kode SKU</label>
                                <input type="text" wire:model="form_sku" placeholder="Opsional" class="w-full bg-slate-50 dark:bg-[#0f172a] border border-slate-200 dark:border-[#334155] text-slate-900 dark:text-white rounded-xl focus:ring-rose-500 focus:border-rose-500 py-2.5 px-4">
                                @error('form_sku') <span class="text-red-400 text-xs font-medium">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <!-- Unit, Cost, Stock -->
                        <div class="grid grid-cols-3 gap-4 border-t border-slate-200 dark:border-[#334155] pt-5 mt-5">
                            <div>
                                <label class="block text-sm font-bold text-slate-600 dark:text-slate-300 mb-1">Satuan Dasar <span class="text-rose-500">*</span></label>
                                <select wire:model="form_unit" class="w-full bg-slate-50 dark:bg-[#0f172a] border border-slate-200 dark:border-[#334155] text-slate-900 dark:text-white rounded-xl focus:ring-rose-500 focus:border-rose-500 py-2.5 px-3">
                                    <option value="Gram">Gram</option>
                                    <option value="ml">MiliLiter (ml)</option>
                                    <option value="Pcs">Pcs / Buah</option>
                                    <option value="Botol">Botol</option>
                                </select>
                                @error('form_unit') <span class="text-red-400 text-xs font-medium">{{ $message }}</span> @enderror
                            </div>
                            <div class="col-span-2">
                                <label class="block text-sm font-bold text-slate-600 dark:text-slate-300 mb-1">Harga Modal (Rp) per Satuan <span class="text-rose-500">*</span></label>
                                <input type="number" wire:model="form_cost_per_unit" step="0.01" class="w-full bg-slate-50 dark:bg-[#0f172a] border border-slate-200 dark:border-[#334155] text-slate-900 dark:text-white rounded-xl focus:ring-rose-500 focus:border-rose-500 py-2.5 px-4">
                                @error('form_cost_per_unit') <span class="text-red-400 text-xs font-medium">{{ $message }}</span> @enderror
                                <p class="text-xs text-slate-500 mt-1">Contoh: Rp100 tiap Gram</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-bold text-slate-600 dark:text-slate-300 mb-1 flex items-center gap-1">
                                    Stok Awal 
                                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                </label>
                                <input type="number" wire:model="form_current_stock" step="0.01" class="w-full bg-slate-50 dark:bg-[#0f172a] border border-slate-200 dark:border-[#334155] text-slate-900 dark:text-white rounded-xl focus:ring-rose-500 focus:border-rose-500 py-2.5 px-4">
                                @error('form_current_stock') <span class="text-red-400 text-xs font-medium">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-slate-600 dark:text-slate-300 mb-1">Peringkat Stok Menipis</label>
                                <input type="number" wire:model="form_reorder_level" step="0.01" class="w-full bg-slate-50 dark:bg-[#0f172a] border border-slate-200 dark:border-[#334155] text-slate-900 dark:text-white rounded-xl focus:ring-rose-500 focus:border-rose-500 py-2.5 px-4">
                                @error('form_reorder_level') <span class="text-red-400 text-xs font-medium">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <!-- Active Toggle -->
                        <div class="flex items-center mt-2 border-t border-slate-200 dark:border-[#334155] pt-5">
                            <input wire:model="form_is_active" id="isActive" type="checkbox" class="h-4 w-4 bg-slate-50 dark:bg-[#0f172a] border-slate-200 dark:border-[#334155] text-rose-600 focus:ring-rose-500 rounded">
                            <label for="isActive" class="ml-2 block text-sm font-bold text-slate-600 dark:text-slate-300">
                                Bahan ini aktif dan bisa digunakan
                            </label>
                        </div>
                    </div>
                    <div class="bg-slate-50 dark:bg-[#0f172a] px-6 py-4 flex gap-3 flex-row-reverse border-t border-slate-200 dark:border-[#334155]">
                        <button type="submit" class="w-full inline-flex justify-center rounded-xl border border-transparent px-4 py-2.5 bg-rose-600 text-base font-bold text-slate-900 dark:text-white hover:bg-rose-700 transition sm:w-auto sm:text-sm shadow-sm ring-1 ring-rose-500/50">
                            Simpan Data
                        </button>
                        <button type="button" wire:click="closeModal" class="mt-3 w-full inline-flex justify-center rounded-xl border border-slate-200 dark:border-[#334155] px-4 py-2.5 bg-white dark:bg-[#1e293b] text-base font-bold text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:text-white hover:bg-slate-700 transition sm:mt-0 sm:w-auto sm:text-sm">
                            Batal
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif

    <!-- Delete Modal -->
    @if($isDeleteModalOpen)
    <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-slate-50 dark:bg-[#0f172a]/90 backdrop-blur-sm transition-opacity" wire:click="$set('isDeleteModalOpen', false)"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            <div class="inline-block align-bottom bg-white dark:bg-[#1e293b] border border-slate-200 dark:border-[#334155] rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md w-full">
                <div class="bg-white dark:bg-[#1e293b] px-6 py-5">
                    <div class="sm:flex sm:items-start">
                        <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-red-500/10 border border-red-500/20 sm:mx-0 sm:h-10 sm:w-10">
                            <svg class="h-6 w-6 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                        </div>
                        <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left">
                            <h3 class="text-lg leading-6 font-bold text-slate-900 dark:text-white" id="modal-title">Hapus Bahan Baku</h3>
                            <div class="mt-2">
                                <p class="text-sm text-slate-500 dark:text-slate-400">Anda yakin ingin menghapus data Bahan Baku ini? Ini mungkin berdampak pada kalkulasi resep menu yang sudah ada.</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="bg-slate-50 dark:bg-[#0f172a] px-6 py-4 flex gap-3 flex-row-reverse border-t border-slate-200 dark:border-[#334155]">
                    <button wire:click="delete" type="button" class="w-full inline-flex justify-center rounded-xl border border-transparent px-4 py-2 bg-red-600 text-base font-bold text-slate-900 dark:text-white shadow-sm hover:bg-red-700 focus:outline-none sm:w-auto sm:text-sm transition">
                        Ya, Hapus
                    </button>
                    <button wire:click="$set('isDeleteModalOpen', false)" type="button" class="mt-3 w-full inline-flex justify-center rounded-xl border border-slate-200 dark:border-[#334155] px-4 py-2 bg-white dark:bg-[#1e293b] text-base font-bold text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:text-white hover:bg-slate-700 focus:outline-none sm:mt-0 sm:w-auto sm:text-sm transition">
                        Batal
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>

