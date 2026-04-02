<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;
use App\Models\Outlet;

new #[Layout('components.layouts.app')] class extends Component {
    use WithPagination;

    public $search = '';

    public $isModalOpen = false;
    public $outletId = null;
    public $name = '';
    public $address = '';
    public $phone = '';
    public $tax_rate = 0;
    public $service_charge_rate = 0;
    public $is_active = true;

    public function rules() 
    {
        return [
            'name' => 'required|string|max:255',
            'address' => 'nullable|string',
            'phone' => 'nullable|string|max:20',
            'tax_rate' => 'numeric|min:0|max:100',
            'service_charge_rate' => 'numeric|min:0|max:100',
            'is_active' => 'boolean',
        ];
    }

    public function with()
    {
        return [
            'outlets' => Outlet::where('name', 'like', '%'.$this->search.'%')->paginate(10)
        ];
    }

    public function openModal() 
    {
        $this->resetValidation();
        $this->reset(['outletId', 'name', 'address', 'phone', 'tax_rate', 'service_charge_rate', 'is_active']);
        $this->is_active = true;
        $this->tax_rate = 0;
        $this->service_charge_rate = 0;
        $this->isModalOpen = true;
    }

    public function editModal($id) 
    {
        $this->resetValidation();
        $outlet = Outlet::findOrFail($id);
        $this->outletId = $outlet->id;
        $this->name = $outlet->name;
        $this->address = $outlet->address;
        $this->phone = $outlet->phone;
        $this->tax_rate = $outlet->tax_rate;
        $this->service_charge_rate = $outlet->service_charge_rate;
        $this->is_active = $outlet->is_active;
        $this->isModalOpen = true;
    }

    public function save() 
    {
        $this->validate();
        
        Outlet::updateOrCreate(
            ['id' => $this->outletId],
            [
                'name' => $this->name,
                'address' => $this->address,
                'phone' => $this->phone,
                'tax_rate' => $this->tax_rate,
                'service_charge_rate' => $this->service_charge_rate,
                'is_active' => $this->is_active,
            ]
        );
        
        $this->isModalOpen = false;
        $this->dispatch('outlet-saved');
    }

    public function delete($id)
    {
        Outlet::findOrFail($id)->delete();
    }
}; ?>

<div>
    <x-slot name="title">Manajemen Outlet</x-slot>

    <div class="mb-6 flex justify-between items-center">
        <input wire:model.live.debounce.300ms="search" type="search" placeholder="Cari nama outlet..." class="border border-slate-200 dark:border-[#334155] rounded-lg px-4 py-2 w-full md:w-1/3 focus:border-rose-500 focus:ring-rose-500">
        <button wire:click="openModal" class="bg-rose-600 text-slate-900 dark:text-white px-4 py-2 rounded-lg font-bold hover:bg-rose-700 transition">Tambah Outlet</button>
    </div>

    <div class="bg-white dark:bg-[#1e293b] rounded-xl shadow-sm border border-slate-200 dark:border-[#334155] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 dark:bg-[#0f172a] border-b border-slate-200 dark:border-[#334155] text-xs uppercase text-slate-500 font-bold tracking-wider">
                        <th class="p-4">Nama Outlet</th>
                        <th class="p-4">Alamat</th>
                        <th class="p-4">Pajak / SC</th>
                        <th class="p-4">Status</th>
                        <th class="p-4">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($outlets as $outlet)
                    <tr class="hover:bg-slate-50 dark:bg-[#0f172a] transition-colors">
                        <td class="p-4 font-bold text-slate-900 dark:text-white">{{ $outlet->name }}</td>
                        <td class="p-4 text-slate-600 text-sm">{{ $outlet->address ?? '-' }}</td>
                        <td class="p-4 text-slate-600 text-sm">PB1: {{ $outlet->tax_rate }}% <br> SC: {{ $outlet->service_charge_rate }}%</td>
                        <td class="p-4">
                            @if($outlet->is_active)
                                <span class="bg-emerald-100 text-emerald-700 px-2.5 py-1 rounded-full text-xs font-bold">Aktif</span>
                            @else
                                <span class="bg-red-100 text-red-700 px-2.5 py-1 rounded-full text-xs font-bold">Nonaktif</span>
                            @endif
                        </td>
                        <td class="p-4 space-x-3 whitespace-nowrap">
                            <button wire:click="editModal({{ $outlet->id }})" class="text-rose-600 hover:text-rose-900 text-sm font-bold">Edit</button>
                            <button wire:click="delete({{ $outlet->id }})" wire:confirm="Yakin ingin menghapus outlet ini?" class="text-red-500 hover:text-red-700 text-sm font-bold">Hapus</button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="p-8 text-center text-slate-500 font-medium">Belum ada outlet terdaftar.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-200 dark:border-[#334155]">
            {{ $outlets->links() }}
        </div>
    </div>

    <!-- Modal -->
    @if($isModalOpen)
    <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <!-- Background overlay -->
            <div class="fixed inset-0 bg-[#0f172a]0 bg-opacity-75 transition-opacity" aria-hidden="true" wire:click="$set('isModalOpen', false)"></div>

            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            <div class="inline-block align-bottom bg-white dark:bg-[#1e293b] rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg w-full">
                <form wire:submit.prevent="save">
                    <div class="bg-white dark:bg-[#1e293b] px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                        <div class="mb-4">
                            <h3 class="text-lg leading-6 font-medium text-slate-900 dark:text-white" id="modal-title">
                                {{ $outletId ? 'Edit Outlet' : 'Tambah Outlet Baru' }}
                            </h3>
                        </div>

                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-slate-600 dark:text-slate-300">Nama Outlet</label>
                                <input type="text" wire:model="name" class="mt-1 block w-full border border-slate-200 dark:border-[#334155] rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-rose-500 focus:border-rose-500 sm:text-sm">
                                @error('name') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-slate-600 dark:text-slate-300">Telepon</label>
                                <input type="text" wire:model="phone" class="mt-1 block w-full border border-slate-200 dark:border-[#334155] rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-rose-500 focus:border-rose-500 sm:text-sm">
                                @error('phone') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-slate-600 dark:text-slate-300">Alamat Lengkap</label>
                                <textarea wire:model="address" rows="3" class="mt-1 block w-full border border-slate-200 dark:border-[#334155] rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-rose-500 focus:border-rose-500 sm:text-sm"></textarea>
                                @error('address') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-slate-600 dark:text-slate-300">Pajak (PB1) %</label>
                                    <input type="number" step="0.01" wire:model="tax_rate" class="mt-1 block w-full border border-slate-200 dark:border-[#334155] rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-rose-500 focus:border-rose-500 sm:text-sm">
                                    @error('tax_rate') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-slate-600 dark:text-slate-300">Service Charge %</label>
                                    <input type="number" step="0.01" wire:model="service_charge_rate" class="mt-1 block w-full border border-slate-200 dark:border-[#334155] rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-rose-500 focus:border-rose-500 sm:text-sm">
                                    @error('service_charge_rate') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                </div>
                            </div>

                            <div class="flex items-center mt-4">
                                <input type="checkbox" wire:model="is_active" class="h-4 w-4 text-rose-600 focus:ring-rose-500 border-slate-200 dark:border-[#334155] rounded">
                                <label class="ml-2 block text-sm text-slate-900 dark:text-white">
                                    Outlet Aktif
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="bg-slate-50 dark:bg-[#0f172a] px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                        <button type="submit" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-rose-600 text-base font-medium text-slate-900 dark:text-white hover:bg-rose-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-rose-500 sm:ml-3 sm:w-auto sm:text-sm">
                            Simpan Data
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


