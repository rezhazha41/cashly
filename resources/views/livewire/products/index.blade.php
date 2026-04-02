<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use App\Models\Product;
use App\Models\Category;
use App\Models\Outlet;
use Illuminate\Support\Str;

new #[Layout('components.layouts.app')] class extends Component {
    use WithPagination, WithFileUploads;

    public $search = '';
    public $filter_category_id = '';

    public $isModalOpen = false;
    public $isDeleteModalOpen = false;
    public $deleteProductId = null;
    public $productId = null;
    public $form_category_id = '';
    public $name = '';
    public $sku = '';
    public $description = '';
    public $base_price = 0;
    public $cost_price = 0;
    public $is_active = true;
    public $sort_order = 0;
    public $photo;
    public $existingImage = null;

    public function rules() 
    {
        return [
            'form_category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:255',
            'sku' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'base_price' => 'required|numeric|min:0',
            'cost_price' => 'required|numeric|min:0',
            'is_active' => 'boolean',
            'sort_order' => 'integer|min:0',
            'photo' => 'nullable|image|max:2048',
        ];
    }

    public function updatedSearch() { $this->resetPage(); }

    public function with()
    {
        $user = auth()->user();
        $outletId = $user ? $user->outlet_id : null;

        $query = Product::with(['category'])
            ->when($outletId, fn($q) => $q->where('outlet_id', $outletId))
            ->when($this->search, fn($q) => $q->where('name', 'like', '%'.$this->search.'%'))
            ->when($this->filter_category_id, fn($q) => $q->where('category_id', $this->filter_category_id));

        $categories = Category::where('is_active', true)
            ->when($outletId, fn($q) => $q->where('outlet_id', $outletId))
            ->orderBy('sort_order')->get();

        return [
            'products' => $query->orderBy('sort_order')->paginate(15),
            'categories' => $categories,
        ];
    }

    public function openModal() 
    {
        $this->resetValidation();
        $this->reset(['productId', 'name', 'sku', 'description', 'form_category_id', 'photo', 'existingImage']);
        $this->base_price = 0;
        $this->cost_price = 0;
        $this->is_active = true;
        $this->sort_order = 0;
        $this->isModalOpen = true;
    }

    public function editModal($id) 
    {
        $this->resetValidation();
        $this->photo = null;
        $product = Product::findOrFail($id);
        $this->productId = $product->id;
        $this->form_category_id = $product->category_id;
        $this->name = $product->name;
        $this->sku = $product->sku;
        $this->description = $product->description;
        $this->base_price = $product->base_price;
        $this->cost_price = $product->cost_price;
        $this->is_active = $product->is_active;
        $this->sort_order = $product->sort_order;
        $this->existingImage = $product->image;
        $this->isModalOpen = true;
    }

    public function save() 
    {
        $this->validate();
        
        $user = auth()->user();
        $outletId = $user ? $user->outlet_id : 1;

        $data = [
            'outlet_id' => $outletId,
            'category_id' => $this->form_category_id,
            'name' => $this->name,
            'slug' => Str::slug($this->name) . ($this->productId ? '' : '-' . time()),
            'sku' => $this->sku,
            'description' => $this->description,
            'base_price' => $this->base_price,
            'cost_price' => $this->cost_price,
            'is_active' => $this->is_active,
            'sort_order' => $this->sort_order,
        ];

        if ($this->photo) {
            $path = $this->photo->store('products', 'public');
            $data['image'] = $path;
        }

        Product::updateOrCreate(['id' => $this->productId], $data);
        
        $this->isModalOpen = false;
        session()->flash('message', $this->productId ? 'Produk berhasil diperbarui.' : 'Produk baru berhasil ditambahkan.');
    }

    public function confirmDelete($id) 
    {
        $this->deleteProductId = $id;
        $this->isDeleteModalOpen = true;
    }

    public function delete()
    {
        Product::findOrFail($this->deleteProductId)->delete();
        $this->isDeleteModalOpen = false;
        session()->flash('message', 'Produk berhasil dihapus.');
    }
}; ?>

<div>
    <!-- Flash -->
    @if(session('message'))
        <div class="mb-4 bg-emerald-500/10 border border-emerald-500/30 text-emerald-600 dark:text-emerald-400 px-4 py-3 rounded-xl text-sm font-medium flex items-center gap-2">
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            {{ session('message') }}
        </div>
    @endif

    <!-- Header -->
    <div class="mb-6">
        <h1 class="text-2xl font-black text-slate-900 dark:text-white">Manajemen Produk</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Kelola menu & produk yang dijual.</p>
    </div>

    <!-- Toolbar -->
    <div class="mb-6 flex flex-col md:flex-row gap-4 items-start md:items-center justify-between">
        <div class="flex flex-col sm:flex-row gap-3 w-full md:w-auto">
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                </div>
                <input wire:model.live.debounce.300ms="search" type="search" placeholder="Cari produk..." class="block w-full pl-10 pr-3 py-2.5 border border-slate-200 dark:border-[#334155] rounded-xl bg-white dark:bg-[#1e293b] text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:border-rose-500 focus:ring-1 focus:ring-rose-500 text-sm">
            </div>
            <select wire:model.live="filter_category_id" class="border border-slate-200 dark:border-[#334155] rounded-xl px-4 py-2.5 bg-white dark:bg-[#1e293b] text-slate-900 dark:text-white focus:outline-none focus:border-rose-500 focus:ring-1 focus:ring-rose-500 text-sm">
                <option value="">Semua Kategori</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>
        <button wire:click="openModal" class="bg-rose-600 text-white px-5 py-2.5 rounded-xl font-bold hover:bg-rose-700 transition text-sm flex items-center gap-2 shrink-0 shadow-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
            Tambah Produk
        </button>
    </div>

    <!-- Product Grid Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
        @forelse($products as $prod)
        <div class="bg-white dark:bg-[#1e293b] rounded-2xl border border-slate-200 dark:border-[#334155] overflow-hidden hover:shadow-lg transition-shadow group">
            <!-- Image -->
            <div class="h-40 bg-gradient-to-br from-slate-100 to-slate-200 dark:from-slate-700 dark:to-slate-800 relative overflow-hidden">
                @if($prod->image)
                    <img src="{{ asset('storage/' . $prod->image) }}" alt="{{ $prod->name }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                @else
                    <div class="flex items-center justify-center h-full">
                        <svg class="w-12 h-12 text-slate-300 dark:text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                    </div>
                @endif
                <!-- Status badge -->
                @if(!$prod->is_active)
                    <div class="absolute top-2 left-2 bg-red-500 text-white text-[10px] font-bold px-2 py-0.5 rounded-full">Nonaktif</div>
                @endif
                <div class="absolute top-2 right-2 bg-black/50 backdrop-blur-sm text-white text-[10px] font-bold px-2 py-0.5 rounded-full">
                    {{ $prod->category->name ?? '-' }}
                </div>
            </div>
            <!-- Info -->
            <div class="p-4">
                <h3 class="font-bold text-slate-900 dark:text-white text-sm truncate">{{ $prod->name }}</h3>
                <p class="text-[11px] text-slate-400 mt-0.5">SKU: {{ $prod->sku ?? '-' }}</p>
                <div class="flex items-center justify-between mt-3">
                    <div>
                        <span class="text-rose-600 dark:text-rose-400 font-black text-sm">Rp {{ number_format($prod->base_price, 0, ',', '.') }}</span>
                        @if($prod->cost_price > 0)
                            <span class="text-[10px] text-slate-400 block">HPP: Rp {{ number_format($prod->cost_price, 0, ',', '.') }}</span>
                        @endif
                    </div>
                    <div class="flex items-center gap-1">
                        <button wire:click="editModal({{ $prod->id }})" class="p-2 text-slate-400 hover:text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-500/10 rounded-lg transition" title="Edit">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                        </button>
                        <button wire:click="confirmDelete({{ $prod->id }})" class="p-2 text-slate-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-500/10 rounded-lg transition" title="Hapus">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        @empty
        <div class="col-span-full">
            <div class="bg-white dark:bg-[#1e293b] rounded-2xl border border-slate-200 dark:border-[#334155] p-12 text-center">
                <svg class="w-12 h-12 mx-auto mb-3 opacity-30 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                <p class="font-medium text-slate-500">Belum ada produk.</p>
            </div>
        </div>
        @endforelse
    </div>

    <div class="mt-6">
        {{ $products->links() }}
    </div>

    <!-- Add/Edit Modal -->
    @if($isModalOpen)
    <div class="modal-overlay">
        <div class="modal-backdrop" wire:click="$set('isModalOpen', false)"></div>
        <div class="modal-content max-w-2xl bg-white dark:bg-[#1e293b] rounded-2xl shadow-2xl border border-slate-200 dark:border-[#334155] animate-fadeIn">
            <form wire:submit="save">
                <div class="px-6 py-4 border-b border-slate-200 dark:border-[#334155]">
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white">{{ $productId ? 'Edit Produk' : 'Tambah Produk Baru' }}</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Lengkapi detail produk untuk dijual di kasir.</p>
                </div>
                <div class="p-6 space-y-4">
                    <!-- Photo Upload -->
                    <div>
                        <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1.5">Foto Produk</label>
                        <div class="flex items-center gap-4">
                            <div class="w-20 h-20 rounded-xl border-2 border-dashed border-slate-300 dark:border-slate-600 overflow-hidden flex items-center justify-center bg-slate-50 dark:bg-[#0f172a]">
                                @if($photo)
                                    <img src="{{ $photo->temporaryUrl() }}" class="w-full h-full object-cover">
                                @elseif($existingImage)
                                    <img src="{{ asset('storage/' . $existingImage) }}" class="w-full h-full object-cover">
                                @else
                                    <svg class="w-8 h-8 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                @endif
                            </div>
                            <div>
                                <input type="file" wire:model="photo" accept="image/*" class="text-sm text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:bg-rose-50 dark:file:bg-rose-500/10 file:text-rose-600 file:font-bold file:text-xs hover:file:bg-rose-100 dark:hover:file:bg-rose-500/20 cursor-pointer">
                                @error('photo') <span class="text-red-500 text-xs block mt-1">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <!-- Name -->
                        <div class="col-span-2">
                            <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1.5">Nama Produk <span class="text-rose-500">*</span></label>
                            <input type="text" wire:model="name" class="block w-full border border-slate-200 dark:border-[#334155] rounded-xl bg-white dark:bg-[#0f172a] text-slate-900 dark:text-white px-4 py-2.5 text-sm focus:border-rose-500 focus:ring-rose-500 placeholder-slate-400" placeholder="Contoh: Cappuccino">
                            @error('name') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <!-- Category -->
                        <div>
                            <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1.5">Kategori <span class="text-rose-500">*</span></label>
                            <select wire:model="form_category_id" class="block w-full border border-slate-200 dark:border-[#334155] rounded-xl bg-white dark:bg-[#0f172a] text-slate-900 dark:text-white px-4 py-2.5 text-sm focus:border-rose-500 focus:ring-rose-500">
                                <option value="">-- Pilih --</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                            @error('form_category_id') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <!-- SKU -->
                        <div>
                            <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1.5">Kode SKU</label>
                            <input type="text" wire:model="sku" class="block w-full border border-slate-200 dark:border-[#334155] rounded-xl bg-white dark:bg-[#0f172a] text-slate-900 dark:text-white px-4 py-2.5 text-sm focus:border-rose-500 focus:ring-rose-500 placeholder-slate-400" placeholder="ESP-ICED-01">
                        </div>
                        <!-- Base Price -->
                        <div>
                            <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1.5">Harga Jual (Rp) <span class="text-rose-500">*</span></label>
                            <input type="number" wire:model="base_price" min="0" class="block w-full border border-slate-200 dark:border-[#334155] rounded-xl bg-white dark:bg-[#0f172a] text-slate-900 dark:text-white px-4 py-2.5 text-sm focus:border-rose-500 focus:ring-rose-500">
                            @error('base_price') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <!-- Cost Price -->
                        <div>
                            <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1.5">Harga Modal / HPP (Rp)</label>
                            <input type="number" wire:model="cost_price" min="0" class="block w-full border border-slate-200 dark:border-[#334155] rounded-xl bg-white dark:bg-[#0f172a] text-slate-900 dark:text-white px-4 py-2.5 text-sm focus:border-rose-500 focus:ring-rose-500">
                        </div>
                        <!-- Description -->
                        <div class="col-span-2">
                            <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1.5">Deskripsi</label>
                            <textarea wire:model="description" rows="2" class="block w-full border border-slate-200 dark:border-[#334155] rounded-xl bg-white dark:bg-[#0f172a] text-slate-900 dark:text-white px-4 py-2.5 text-sm focus:border-rose-500 focus:ring-rose-500 placeholder-slate-400" placeholder="Deskripsi singkat produk..."></textarea>
                        </div>
                    </div>
                    <!-- Active toggle -->
                    <div class="flex items-center gap-3 pt-2">
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" wire:model="is_active" class="sr-only peer">
                            <div class="w-9 h-5 bg-slate-300 dark:bg-slate-600 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-rose-500"></div>
                        </label>
                        <span class="text-sm font-medium text-slate-700 dark:text-slate-300">Produk Aktif</span>
                    </div>
                </div>
                <div class="px-6 py-4 flex gap-3 flex-row-reverse border-t border-slate-200 dark:border-[#334155] bg-slate-50 dark:bg-[#0f172a]">
                    <button type="submit" class="inline-flex justify-center rounded-xl px-5 py-2.5 bg-rose-600 text-sm font-bold text-white hover:bg-rose-700 transition shadow-sm">
                        {{ $productId ? 'Perbarui' : 'Simpan Produk' }}
                    </button>
                    <button type="button" wire:click="$set('isModalOpen', false)" class="inline-flex justify-center rounded-xl border border-slate-200 dark:border-slate-600 px-5 py-2.5 bg-white dark:bg-[#1e293b] text-sm font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif

    <!-- Delete Modal -->
    @if($isDeleteModalOpen)
    <div class="modal-overlay">
        <div class="modal-backdrop" wire:click="$set('isDeleteModalOpen', false)"></div>
        <div class="modal-content max-w-sm bg-white dark:bg-[#1e293b] rounded-2xl shadow-2xl border border-slate-200 dark:border-[#334155] animate-fadeIn">
            <div class="p-6 text-center">
                <div class="w-14 h-14 mx-auto bg-red-50 dark:bg-red-500/10 rounded-full flex items-center justify-center mb-4">
                    <svg class="w-7 h-7 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                </div>
                <h3 class="text-lg font-bold text-slate-900 dark:text-white mb-2">Hapus Produk?</h3>
                <p class="text-sm text-slate-500 dark:text-slate-400">Produk akan dihapus secara permanen.</p>
            </div>
            <div class="px-6 py-4 flex gap-3 border-t border-slate-200 dark:border-[#334155] bg-slate-50 dark:bg-[#0f172a]">
                <button wire:click="$set('isDeleteModalOpen', false)" class="flex-1 rounded-xl border border-slate-200 dark:border-slate-600 px-4 py-2.5 bg-white dark:bg-[#1e293b] text-sm font-bold text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition">Batal</button>
                <button wire:click="delete" class="flex-1 rounded-xl px-4 py-2.5 bg-red-600 text-sm font-bold text-white hover:bg-red-700 transition shadow-sm">Hapus</button>
            </div>
        </div>
    </div>
    @endif
</div>
