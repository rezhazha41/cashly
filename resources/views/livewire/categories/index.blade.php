<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;
use App\Models\Category;
use App\Models\Outlet;
use Illuminate\Support\Str;

new #[Layout('components.layouts.app')] class extends Component {
    use WithPagination;

    public $search = '';
    public $outlet_id = '';

    public $isModalOpen = false;
    public $categoryId = null;
    public $form_outlet_id = '';
    public $name = '';
    public $description = '';
    public $sort_order = 0;
    public $is_active = true;

    public function rules() 
    {
        return [
            'form_outlet_id' => 'required|exists:outlets,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'sort_order' => 'integer|min:0',
            'is_active' => 'boolean',
        ];
    }

    public function with()
    {
        $query = Category::with('outlet')->where('name', 'like', '%'.$this->search.'%');
        
        if ($this->outlet_id) {
            $query->where('outlet_id', $this->outlet_id);
        }

        return [
            'categories' => $query->orderBy('sort_order')->paginate(15),
            'outlets' => Outlet::where('is_active', true)->get()
        ];
    }

    public function openModal() 
    {
        $this->resetValidation();
        $this->reset(['categoryId', 'name', 'description', 'form_outlet_id']);
        $this->sort_order = 0;
        $this->is_active = true;
        
        $firstOutlet = Outlet::where('is_active', true)->first();
        if ($this->outlet_id) {
            $this->form_outlet_id = $this->outlet_id;
        } elseif ($firstOutlet) {
            $this->form_outlet_id = $firstOutlet->id;
        }
        
        $this->isModalOpen = true;
    }

    public function editModal($id) 
    {
        $this->resetValidation();
        $category = Category::findOrFail($id);
        $this->categoryId = $category->id;
        $this->form_outlet_id = $category->outlet_id;
        $this->name = $category->name;
        $this->description = $category->description;
        $this->sort_order = $category->sort_order;
        $this->is_active = $category->is_active;
        $this->isModalOpen = true;
    }

    public function save() 
    {
        $this->validate();
        
        Category::updateOrCreate(
            ['id' => $this->categoryId],
            [
                'outlet_id' => $this->form_outlet_id,
                'name' => $this->name,
                'slug' => Str::slug($this->name) . '-' . time(),
                'description' => $this->description,
                'sort_order' => $this->sort_order,
                'is_active' => $this->is_active,
            ]
        );
        
        $this->isModalOpen = false;
        $this->dispatch('category-saved');
    }

    public function delete($id)
    {
        Category::findOrFail($id)->delete();
    }
}; ?>

<div>
    <x-slot name="title">Kategori Produk</x-slot>

    <div class="mb-6 flex flex-col md:flex-row md:justify-between items-start md:items-center gap-4">
        <div class="flex flex-col md:flex-row gap-3 w-full md:w-2/3">
            <input wire:model.live.debounce.300ms="search" type="search" placeholder="Cari nama kategori..." class="border border-slate-200 dark:border-[#334155] rounded-lg px-4 py-2 w-full focus:border-rose-500 focus:ring-rose-500">
            
            <select wire:model.live="outlet_id" class="border border-slate-200 dark:border-[#334155] rounded-lg px-4 py-2 w-1/2 focus:border-rose-500 focus:ring-rose-500">
                <option value="">Semua Outlet</option>
                @foreach($outlets as $out)
                    <option value="{{ $out->id }}">{{ $out->name }}</option>
                @endforeach
            </select>
        </div>
        <button wire:click="openModal" class="bg-rose-600 text-slate-900 dark:text-white px-4 py-2 shrink-0 rounded-lg font-bold hover:bg-rose-700 transition">Tambah Kategori</button>
    </div>

    <div class="bg-white dark:bg-[#1e293b] rounded-xl shadow-sm border border-slate-200 dark:border-[#334155] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 dark:bg-[#0f172a] border-b border-slate-200 dark:border-[#334155] text-xs uppercase text-slate-500 font-bold tracking-wider">
                        <th class="p-4">Nama Kategori</th>
                        <th class="p-4">Outlet</th>
                        <th class="p-4">Urutan</th>
                        <th class="p-4">Status</th>
                        <th class="p-4">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($categories as $cat)
                    <tr class="hover:bg-slate-50 dark:bg-[#0f172a] transition-colors">
                        <td class="p-4 font-bold text-slate-900 dark:text-white">{{ $cat->name }}</td>
                        <td class="p-4 text-slate-600 text-sm font-medium">{{ $cat->outlet->name ?? '-' }}</td>
                        <td class="p-4 text-slate-600 text-sm">{{ $cat->sort_order }}</td>
                        <td class="p-4">
                            @if($cat->is_active)
                                <span class="bg-emerald-100 text-emerald-700 px-2.5 py-1 rounded-full text-xs font-bold">Aktif</span>
                            @else
                                <span class="bg-red-100 text-red-700 px-2.5 py-1 rounded-full text-xs font-bold">Nonaktif</span>
                            @endif
                        </td>
                        <td class="p-4 space-x-3 whitespace-nowrap">
                            <button wire:click="editModal({{ $cat->id }})" class="text-rose-600 hover:text-rose-900 text-sm font-bold">Edit</button>
                            <button wire:click="delete({{ $cat->id }})" wire:confirm="Yakin ingin menghapus kategori ini?" class="text-red-500 hover:text-red-700 text-sm font-bold">Hapus</button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="p-8 text-center text-slate-500 font-medium">Belum ada data kategori.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-200 dark:border-[#334155]">
            {{ $categories->links() }}
        </div>
    </div>

    <!-- Modal -->
    @if($isModalOpen)
    <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-[#0f172a]0 bg-opacity-75 transition-opacity" aria-hidden="true" wire:click="$set('isModalOpen', false)"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            <div class="inline-block align-bottom bg-white dark:bg-[#1e293b] rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg w-full">
                <form wire:submit.prevent="save">
                    <div class="bg-white dark:bg-[#1e293b] px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                        <div class="mb-4">
                            <h3 class="text-lg leading-6 font-medium text-slate-900 dark:text-white" id="modal-title">
                                {{ $categoryId ? 'Edit Kategori' : 'Tambah Kategori Baru' }}
                            </h3>
                        </div>

                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-slate-600 dark:text-slate-300">Pilih Outlet</label>
                                <select wire:model="form_outlet_id" class="mt-1 block w-full border border-slate-200 dark:border-[#334155] rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-rose-500 focus:border-rose-500 sm:text-sm">
                                    <option value="">-- Pilih Outlet --</option>
                                    @foreach($outlets as $out)
                                        <option value="{{ $out->id }}">{{ $out->name }}</option>
                                    @endforeach
                                </select>
                                @error('form_outlet_id') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-slate-600 dark:text-slate-300">Nama Kategori</label>
                                <input type="text" wire:model="name" class="mt-1 block w-full border border-slate-200 dark:border-[#334155] rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-rose-500 focus:border-rose-500 sm:text-sm">
                                @error('name') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-slate-600 dark:text-slate-300">Urutan (Sort Order)</label>
                                <input type="number" wire:model="sort_order" min="0" class="mt-1 block w-full border border-slate-200 dark:border-[#334155] rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-rose-500 focus:border-rose-500 sm:text-sm">
                                @error('sort_order') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                            </div>

                            <div class="flex items-center mt-4">
                                <input type="checkbox" wire:model="is_active" class="h-4 w-4 text-rose-600 focus:ring-rose-500 border-slate-200 dark:border-[#334155] rounded">
                                <label class="ml-2 block text-sm text-slate-900 dark:text-white">
                                    Kategori Aktif
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="bg-slate-50 dark:bg-[#0f172a] px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                        <button type="submit" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-rose-600 text-base font-medium text-slate-900 dark:text-white hover:bg-rose-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-rose-500 sm:ml-3 sm:w-auto sm:text-sm">
                            Simpan
                        </button>
                        <button type="button" wire:click="$set('isModalOpen', false)" class="mt-3 w-full inline-flex justify-center rounded-md border border-slate-200 dark:border-[#334155] shadow-sm px-4 py-2 bg-white dark:bg-[#1e293b] text-base font-medium text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:bg-[#0f172a] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-rose-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                            Batal
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif
</div>


