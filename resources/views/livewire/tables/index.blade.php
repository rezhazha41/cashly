<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;
use App\Models\Table;
use App\Models\Outlet;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

new #[Layout('components.layouts.app')] class extends Component {
    use WithPagination;

    public $search = '';
    public $outlet_id = '';

    public $isModalOpen = false;
    public $isDeleteModalOpen = false;
    public $isQrModalOpen = false;
    
    // Form fields
    public $tableId = null;
    public $form_outlet_id = '';
    public $capacity = 4;
    public $section = '';
    public $status = 'available';
    public $is_active = true;
    
    public $addMode = 'single'; // 'single' or 'bulk'
    
    // Single Add fields
    public $number = '';
    
    // Bulk Add fields
    public $bulk_prefix = '';
    public $bulk_start = 1;
    public $bulk_end = 10;

    // QR fields
    public $selectedTableForQr = null;

    public function rules() 
    {
        $rules = [
            'form_outlet_id' => 'required|exists:outlets,id',
            'section' => 'nullable|string|max:100',
            'capacity' => 'required|integer|min:1',
            'status' => 'required|in:available,occupied,reserved',
            'is_active' => 'boolean',
        ];

        if ($this->tableId || $this->addMode === 'single') {
            $rules['number'] = 'required|string|max:50';
        } else {
            $rules['bulk_prefix'] = 'required|string|max:10';
            $rules['bulk_start'] = 'required|integer|min:1';
            $rules['bulk_end'] = 'required|integer|min:2|gt:bulk_start';
        }

        return $rules;
    }

    public function with()
    {
        $query = Table::with('outlet')->where('number', 'like', '%'.$this->search.'%');
        
        if ($this->outlet_id) {
            $query->where('outlet_id', $this->outlet_id);
        }

        return [
            'tables' => $query->paginate(15),
            'outlets' => Outlet::where('is_active', true)->get()
        ];
    }

    public function openModal() 
    {
        $this->resetValidation();
        $this->reset(['tableId', 'number', 'capacity', 'section', 'is_active', 'form_outlet_id', 'bulk_prefix', 'bulk_start', 'bulk_end']);
        $this->addMode = 'single';
        $this->capacity = 4;
        $this->status = 'available';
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
        $table = Table::findOrFail($id);
        $this->addMode = 'single';
        $this->tableId = $table->id;
        $this->form_outlet_id = $table->outlet_id;
        $this->number = $table->number;
        $this->section = $table->section;
        $this->capacity = $table->capacity;
        $this->status = $table->status;
        $this->is_active = $table->is_active;
        $this->isModalOpen = true;
    }

    public function viewQr($id)
    {
        $this->selectedTableForQr = Table::findOrFail($id);
        $this->isQrModalOpen = true;
    }

    public function save() 
    {
        $this->validate();
        
        if ($this->tableId) {
            // Edit existing
            Table::where('id', $this->tableId)->update([
                'outlet_id' => $this->form_outlet_id,
                'number' => $this->number,
                'section' => $this->section,
                'capacity' => $this->capacity,
                'status' => $this->status,
                'is_active' => $this->is_active,
            ]);
            $msg = 'Meja berhasil diperbarui.';
        } else {
            if ($this->addMode === 'single') {
                Table::create([
                    'outlet_id' => $this->form_outlet_id,
                    'number' => $this->number,
                    'section' => $this->section,
                    'capacity' => $this->capacity,
                    'status' => $this->status,
                    'is_active' => $this->is_active,
                ]);
                $msg = 'Satu meja berhasil ditambahkan.';
            } else {
                // Bulk insert
                $tablesToInsert = [];
                for ($i = $this->bulk_start; $i <= $this->bulk_end; $i++) {
                    $numStr = str_pad($i, 2, '0', STR_PAD_LEFT);
                    $tablesToInsert[] = [
                        'outlet_id' => $this->form_outlet_id,
                        'number' => $this->bulk_prefix . $numStr,
                        'section' => $this->section,
                        'capacity' => $this->capacity,
                        'status' => $this->status,
                        'is_active' => $this->is_active,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
                Table::insert($tablesToInsert);
                $msg = 'Meja berhasil ditambahkan secara massal.';
            }
        }
        
        $this->isModalOpen = false;
        session()->flash('message', $msg);
    }

    public function confirmDelete($id)
    {
        $this->tableId = $id;
        $this->isDeleteModalOpen = true;
    }

    public function delete()
    {
        Table::findOrFail($this->tableId)->delete();
        $this->isDeleteModalOpen = false;
        session()->flash('message', 'Meja berhasil dihapus.');
    }
}; ?>

<div>
    <x-slot name="title">Meja & QR Code</x-slot>

    <!-- Flash Message -->
    @if(session('message'))
        <div class="mb-4 bg-emerald-500/10 border border-emerald-500/30 text-emerald-600 dark:text-emerald-400 px-4 py-3 rounded-xl text-sm font-medium flex items-center gap-2">
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            {{ session('message') }}
        </div>
    @endif

    <div class="mb-6 flex flex-col md:flex-row md:justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-900 dark:text-white">Meja & QR Code</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Manajemen nomor meja dan cetak QR code self order.</p>
        </div>
        <div class="flex flex-col sm:flex-row gap-3 w-full md:w-auto">
            <div class="relative min-w-[200px]">
                <input wire:model.live.debounce.300ms="search" type="search" placeholder="Cari nomor meja..." class="block w-full pl-10 pr-3 py-2.5 border border-slate-200 dark:border-[#334155] rounded-xl bg-white dark:bg-[#1e293b] text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:border-rose-500 focus:ring-1 focus:ring-rose-500 text-sm">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                </div>
            </div>
            <select wire:model.live="outlet_id" class="border border-slate-200 dark:border-[#334155] rounded-xl px-4 py-2.5 bg-white dark:bg-[#1e293b] text-slate-900 dark:text-white focus:outline-none focus:border-rose-500 focus:ring-1 focus:ring-rose-500 text-sm">
                <option value="">Semua Outlet</option>
                @foreach($outlets as $out)
                    <option value="{{ $out->id }}">{{ $out->name }}</option>
                @endforeach
            </select>
            <button wire:click="openModal" class="bg-rose-600 text-white px-5 py-2.5 rounded-xl font-bold hover:bg-rose-700 transition flex items-center justify-center gap-2 text-sm shadow-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                Tambah Meja
            </button>
        </div>
    </div>

    <!-- Data Table -->
    <div class="bg-white dark:bg-[#1e293b] rounded-2xl shadow-sm border border-slate-200 dark:border-[#334155] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 dark:bg-[#0f172a] border-b border-slate-200 dark:border-[#334155] text-xs uppercase text-slate-500 font-bold tracking-wider">
                        <th class="p-4">Nomor Meja</th>
                        <th class="p-4">QR Code</th>
                        <th class="p-4">Area / Section</th>
                        <th class="p-4">Kapasitas</th>
                        <th class="p-4 text-center">Status</th>
                        <th class="p-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-[#334155]">
                    @forelse($tables as $table)
                    <tr class="hover:bg-slate-50 dark:hover:bg-[#0f172a]/50 transition-colors">
                        <td class="p-4">
                            <span class="font-black text-slate-900 dark:text-white text-lg block">{{ $table->number }}</span>
                            <span class="text-xs text-slate-500">{{ $table->outlet->name ?? '-' }}</span>
                        </td>
                        <td class="p-4">
                            <button wire:click="viewQr({{ $table->id }})" class="flex items-center gap-2 text-rose-600 dark:text-rose-400 hover:text-rose-800 dark:hover:text-rose-300 font-bold text-sm bg-rose-50 dark:bg-rose-500/10 px-3 py-1.5 rounded-lg transition">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path></svg>
                                Lihat QR
                            </button>
                        </td>
                        <td class="p-4 text-sm text-slate-600 dark:text-slate-300">{{ $table->section ?? '-' }}</td>
                        <td class="p-4 text-sm text-slate-600 dark:text-slate-300">{{ $table->capacity }} Orang</td>
                        <td class="p-4 text-center">
                            @if($table->status === 'available')
                                <span class="bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-500/20 px-2.5 py-1 rounded-full text-[11px] font-bold">Terseia</span>
                            @elseif($table->status === 'occupied')
                                <span class="bg-yellow-50 dark:bg-yellow-500/10 text-yellow-600 dark:text-yellow-400 border border-yellow-200 dark:border-yellow-500/20 px-2.5 py-1 rounded-full text-[11px] font-bold">Terisi</span>
                            @else
                                <span class="bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-600 px-2.5 py-1 rounded-full text-[11px] font-bold">Booking</span>
                            @endif
                        </td>
                        <td class="p-4 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <button wire:click="editModal({{ $table->id }})" class="p-2 text-slate-400 hover:text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-500/10 rounded-lg transition" title="Edit">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                </button>
                                <button wire:click="confirmDelete({{ $table->id }})" class="p-2 text-slate-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-500/10 rounded-lg transition" title="Hapus">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="p-12 text-center">
                            <svg class="w-12 h-12 mx-auto mb-3 opacity-30 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"></path></svg>
                            <p class="font-medium text-slate-500">Belum ada meja. Tambahkan meja agar pelanggan bisa order via tabel / QR.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-100 dark:border-[#334155]">
            {{ $tables->links() }}
        </div>
    </div>

    <!-- Form Modal -->
    @if($isModalOpen)
    <div class="modal-overlay">
        <div class="modal-backdrop" wire:click="$set('isModalOpen', false)"></div>
        <div class="modal-content max-w-lg bg-white dark:bg-[#1e293b] rounded-2xl shadow-2xl border border-slate-200 dark:border-[#334155] animate-fadeIn">
            <form wire:submit="save">
                <div class="px-6 py-4 border-b border-slate-200 dark:border-[#334155] flex items-center justify-between">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white">{{ $tableId ? 'Edit Meja' : 'Tambah Meja' }}</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Atur area nomor meja dan kapasitas pax kursi tamu.</p>
                    </div>
                </div>

                <div class="p-6 space-y-4">
                    @if(!$tableId)
                    <!-- Mode Selector -->
                    <div class="flex p-1 bg-slate-100 dark:bg-[#0f172a] rounded-xl max-w-sm mb-6">
                        <button type="button" wire:click="$set('addMode', 'single')" class="flex-1 py-1.5 text-sm font-bold rounded-lg transition-all {{ $addMode === 'single' ? 'bg-white dark:bg-[#1e293b] shadow-sm text-slate-900 dark:text-white' : 'text-slate-500 hover:text-slate-700 dark:hover:text-slate-300' }}">Meja Satuan</button>
                        <button type="button" wire:click="$set('addMode', 'bulk')" class="flex-1 py-1.5 text-sm font-bold rounded-lg transition-all {{ $addMode === 'bulk' ? 'bg-white dark:bg-[#1e293b] shadow-sm text-slate-900 dark:text-white' : 'text-slate-500 hover:text-slate-700 dark:hover:text-slate-300' }}">Tambah Banyak</button>
                    </div>
                    @endif

                    @if($addMode === 'single')
                    <div>
                        <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1.5">Nomor Meja</label>
                        <input type="text" wire:model="number" class="block w-full border border-slate-200 dark:border-[#334155] rounded-xl bg-white dark:bg-[#0f172a] text-slate-900 dark:text-white px-4 py-2.5 text-sm focus:border-rose-500 focus:ring-rose-500 placeholder-slate-400" placeholder="A1">
                        @error('number') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                    </div>
                    @else
                    <div class="grid grid-cols-3 gap-4 bg-blue-50 dark:bg-blue-500/10 border border-blue-200 dark:border-blue-500/20 p-4 rounded-xl">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Prefix</label>
                            <input type="text" wire:model="bulk_prefix" class="block w-full border border-slate-200 dark:border-[#334155] rounded-xl bg-white dark:bg-[#0f172a] text-slate-900 dark:text-white px-3 py-2 text-sm focus:border-rose-500 focus:ring-rose-500 placeholder-slate-400" placeholder="T">
                            @error('bulk_prefix') <span class="text-red-500 text-[10px] mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">No Awal</label>
                            <input type="number" wire:model="bulk_start" class="block w-full border border-slate-200 dark:border-[#334155] rounded-xl bg-white dark:bg-[#0f172a] text-slate-900 dark:text-white px-3 py-2 text-sm focus:border-rose-500 focus:ring-rose-500" min="1">
                            @error('bulk_start') <span class="text-red-500 text-[10px] mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">No Akhir</label>
                            <input type="number" wire:model="bulk_end" class="block w-full border border-slate-200 dark:border-[#334155] rounded-xl bg-white dark:bg-[#0f172a] text-slate-900 dark:text-white px-3 py-2 text-sm focus:border-rose-500 focus:ring-rose-500" min="2">
                            @error('bulk_end') <span class="text-red-500 text-[10px] mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div class="col-span-3 text-xs text-blue-600 dark:text-blue-400 font-medium pt-1 text-center">
                            Akan terbuat meja: <span class="font-bold">{{ $bulk_prefix }}{{ str_pad($bulk_start, 2, '0', STR_PAD_LEFT) }}</span> s/d <span class="font-bold">{{ $bulk_prefix }}{{ str_pad($bulk_end, 2, '0', STR_PAD_LEFT) }}</span>
                        </div>
                    </div>
                    @endif

                    <div class="grid grid-cols-2 gap-4">
                        <div class="col-span-2">
                            <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1.5">Pilih Outlet</label>
                            <select wire:model="form_outlet_id" class="block w-full border border-slate-200 dark:border-[#334155] rounded-xl bg-white dark:bg-[#0f172a] text-slate-900 dark:text-white px-4 py-2.5 text-sm focus:border-rose-500 focus:ring-rose-500">
                                <option value="">-- Pilih Outlet --</option>
                                @foreach($outlets as $out)
                                    <option value="{{ $out->id }}">{{ $out->name }}</option>
                                @endforeach
                            </select>
                            @error('form_outlet_id') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1.5">Area/Section</label>
                            <input type="text" wire:model="section" class="block w-full border border-slate-200 dark:border-[#334155] rounded-xl bg-white dark:bg-[#0f172a] text-slate-900 dark:text-white px-4 py-2.5 text-sm focus:border-rose-500 focus:ring-rose-500 placeholder-slate-400" placeholder="Indoor Lantai 1">
                            @error('section') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1.5">Kapasitas (Pax)</label>
                            <input type="number" wire:model="capacity" min="1" class="block w-full border border-slate-200 dark:border-[#334155] rounded-xl bg-white dark:bg-[#0f172a] text-slate-900 dark:text-white px-4 py-2.5 text-sm focus:border-rose-500 focus:ring-rose-500">
                            @error('capacity') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div class="col-span-2">
                            <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1.5">Status Saat Ini</label>
                            <select wire:model="status" class="block w-full border border-slate-200 dark:border-[#334155] rounded-xl bg-white dark:bg-[#0f172a] text-slate-900 dark:text-white px-4 py-2.5 text-sm focus:border-rose-500 focus:ring-rose-500">
                                <option value="available">Tersedia (Kosong)</option>
                                <option value="occupied">Terisi</option>
                                <option value="reserved">Booked/Direservasi</option>
                            </select>
                            @error('status') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>
                <div class="px-6 py-4 flex gap-3 flex-row-reverse border-t border-slate-200 dark:border-[#334155] bg-slate-50 dark:bg-[#0f172a]">
                    <button type="submit" class="inline-flex justify-center rounded-xl px-5 py-2.5 bg-rose-600 text-sm font-bold text-white hover:bg-rose-700 transition shadow-sm">
                        {{ $tableId ? 'Perbarui' : 'Simpan' }}
                    </button>
                    <button type="button" wire:click="$set('isModalOpen', false)" class="inline-flex justify-center rounded-xl border border-slate-200 dark:border-slate-600 px-5 py-2.5 bg-white dark:bg-[#1e293b] text-sm font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif

    <!-- Generate QR Modal -->
    @if($isQrModalOpen && $selectedTableForQr)
    <div class="modal-overlay">
        <div class="modal-backdrop" wire:click="$set('isQrModalOpen', false)"></div>
        <div class="modal-content max-w-sm w-full bg-white dark:bg-[#1e293b] rounded-3xl shadow-2xl border-2 border-slate-200 dark:border-[#334155] overflow-hidden animate-fadeIn">
            <!-- Modal Body -->
            <div class="p-8 text-center bg-gradient-to-b from-white to-slate-50 dark:from-[#1e293b] dark:to-[#0f172a]">
                <div class="inline-flex items-center justify-center p-3 bg-rose-50 dark:bg-rose-500/10 rounded-2xl mb-6 shadow-sm border border-rose-100 dark:border-rose-500/20">
                    <svg class="w-8 h-8 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path>
                    </svg>
                </div>
                
                <h3 class="text-2xl font-black text-slate-900 dark:text-white mb-1">Meja {{ $selectedTableForQr->number }}</h3>
                <p class="text-sm font-medium text-slate-500 dark:text-slate-400 mb-6">Scan QR untuk mandiri pesan</p>
                
                <div class="bg-white p-4 rounded-2xl shadow-sm border-[3px] border-slate-100 dark:border-slate-800 inline-block mx-auto">
                    {!! QrCode::size(200)->generate(url('/menu/' . $selectedTableForQr->outlet_id . '/' . $selectedTableForQr->id)) !!}
                </div>
                
                <p class="text-[11px] font-mono text-slate-400 mt-4 break-all bg-slate-100 dark:bg-[#0f172a] p-2 rounded-lg border border-slate-200 dark:border-[#334155]">
                    {{ url('/menu/' . $selectedTableForQr->outlet_id . '/' . $selectedTableForQr->id) }}
                </p>
            </div>
            
            <!-- Modal Footer -->
            <div class="p-6 pt-0 bg-slate-50 dark:bg-[#0f172a] flex flex-col gap-3">
                <button onclick="window.print()" class="w-full inline-flex justify-center items-center gap-2 rounded-xl px-5 py-3.5 bg-rose-600 text-sm font-bold text-white hover:bg-rose-700 transition shadow-md shadow-rose-500/20">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                    Cetak Media / Print
                </button>
                <button wire:click="$set('isQrModalOpen', false)" class="w-full inline-flex justify-center rounded-xl border border-slate-300 dark:border-slate-600 px-5 py-3.5 bg-white dark:bg-[#1e293b] text-sm font-bold text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition">
                    Tutup
                </button>
            </div>
            
            <!-- Hidden Printable CSS specific to QR code -->
            <style>
                @media print {
                    body * { visibility: hidden; }
                    .modal-content, .modal-content * { visibility: visible; }
                    .modal-content { position: absolute; left: 0; top: 0; width: 100%; box-shadow: none; border: none; }
                    button, .modal-backdrop { display: none !important; }
                }
            </style>
        </div>
    </div>
    @endif

    <!-- Delete Confirmation Modal  -->
    <!-- ... same as before ...  -->
    @if($isDeleteModalOpen)
    <div class="modal-overlay">
        <div class="modal-backdrop" wire:click="$set('isDeleteModalOpen', false)"></div>
        <div class="modal-content max-w-sm bg-white dark:bg-[#1e293b] rounded-2xl shadow-2xl border border-slate-200 dark:border-[#334155] animate-fadeIn">
            <div class="p-6 text-center">
                <div class="w-14 h-14 mx-auto bg-red-50 dark:bg-red-500/10 rounded-full flex items-center justify-center mb-4">
                    <svg class="w-7 h-7 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                </div>
                <h3 class="text-lg font-bold text-slate-900 dark:text-white mb-2">Hapus Meja?</h3>
                <p class="text-sm text-slate-500 dark:text-slate-400">Meja akan dihapus dari sistem namun data transaksinya akan tetap terjaga.</p>
            </div>
            <div class="px-6 py-4 flex gap-3 border-t border-slate-200 dark:border-[#334155] bg-slate-50 dark:bg-[#0f172a]">
                <button wire:click="$set('isDeleteModalOpen', false)" class="flex-1 rounded-xl border border-slate-200 dark:border-slate-600 px-4 py-2.5 bg-white dark:bg-[#1e293b] text-sm font-bold text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition">Batal</button>
                <button wire:click="delete" class="flex-1 rounded-xl px-4 py-2.5 bg-red-600 text-sm font-bold text-white hover:bg-red-700 transition shadow-sm">Hapus</button>
            </div>
        </div>
    </div>
    @endif
</div>
