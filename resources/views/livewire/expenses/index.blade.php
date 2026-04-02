<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;
use App\Models\OperationalExpense;
use App\Models\ExpenseCategory;

new #[Layout('components.layouts.app')] class extends Component {
    use WithPagination;

    public $search = '';
    public $filterCategory = '';
    public $filterMonth = '';

    public $isModalOpen = false;
    public $isDeleteModalOpen = false;
    public $isCategoryModalOpen = false;
    public $expenseId = null;
    public $expense_category_id = '';
    public $description = '';
    public $amount = '';
    public $expense_date = '';
    public $categoryName = '';

    public function mount()
    {
        $this->filterMonth = now()->format('Y-m');
        $this->expense_date = now()->format('Y-m-d');
    }

    public function rules()
    {
        return [
            'expense_category_id' => 'required|exists:expense_categories,id',
            'description' => 'required|string|max:255',
            'amount' => 'required|numeric|min:1',
            'expense_date' => 'required|date',
        ];
    }

    public function updatedSearch() { $this->resetPage(); }
    public function updatedFilterCategory() { $this->resetPage(); }
    public function updatedFilterMonth() { $this->resetPage(); }

    public function with()
    {
        $user = auth()->user();
        $outletId = $user ? $user->outlet_id : null;

        $query = OperationalExpense::with(['category', 'recorder'])
            ->when($outletId, fn($q) => $q->where('outlet_id', $outletId))
            ->when($this->search, fn($q) => $q->where('description', 'like', '%' . $this->search . '%'))
            ->when($this->filterCategory, fn($q) => $q->where('expense_category_id', $this->filterCategory))
            ->when($this->filterMonth, fn($q) => $q->whereYear('expense_date', substr($this->filterMonth, 0, 4))->whereMonth('expense_date', substr($this->filterMonth, 5, 2)))
            ->orderBy('expense_date', 'desc');

        return [
            'expenses' => $query->paginate(20),
            'categories' => ExpenseCategory::query()->when($outletId, fn($q) => $q->where('outlet_id', $outletId))->orderBy('name')->get(),
            'totalThisMonth' => (clone $query)->sum('amount'),
        ];
    }

    public function openModal()
    {
        $this->resetValidation();
        $this->reset(['expenseId', 'expense_category_id', 'description', 'amount']);
        $this->expense_date = now()->format('Y-m-d');
        $this->isModalOpen = true;
    }

    public function editModal($id)
    {
        $this->resetValidation();
        $e = OperationalExpense::findOrFail($id);
        $this->expenseId = $e->id;
        $this->expense_category_id = $e->expense_category_id;
        $this->description = $e->description;
        $this->amount = $e->amount;
        $this->expense_date = $e->expense_date->format('Y-m-d');
        $this->isModalOpen = true;
    }

    public function save()
    {
        $this->validate();
        $user = auth()->user();

        OperationalExpense::updateOrCreate(
            ['id' => $this->expenseId],
            [
                'outlet_id' => $user->outlet_id ?? 1,
                'expense_category_id' => $this->expense_category_id,
                'description' => $this->description,
                'amount' => $this->amount,
                'expense_date' => $this->expense_date,
                'recorded_by' => $user->id,
            ]
        );
        $this->isModalOpen = false;
    }

    public function confirmDelete($id) { $this->expenseId = $id; $this->isDeleteModalOpen = true; }

    public function delete()
    {
        OperationalExpense::findOrFail($this->expenseId)->delete();
        $this->isDeleteModalOpen = false;
    }

    public function openCategoryModal() { $this->categoryName = ''; $this->isCategoryModalOpen = true; }

    public function saveCategory()
    {
        $this->validate(['categoryName' => 'required|string|max:255'], [], ['categoryName' => 'Nama Kategori']);
        ExpenseCategory::create([
            'outlet_id' => auth()->user()->outlet_id ?? 1,
            'name' => $this->categoryName,
        ]);
        $this->isCategoryModalOpen = false;
    }
}; ?>

<div>
    <div class="mb-6">
        <h1 class="text-2xl font-black text-slate-900 dark:text-white">Pengeluaran Operasional</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Catat semua beban operasional untuk laporan laba-rugi.</p>
    </div>

    <!-- Summary -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
        <div class="bg-white dark:bg-[#1e293b] border border-slate-200 dark:border-[#334155] rounded-xl p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-slate-400 font-medium uppercase tracking-wider">Total Bulan Ini</p>
                    <p class="text-2xl font-black text-red-500 dark:text-red-400 mt-1">Rp {{ number_format($totalThisMonth, 0, ',', '.') }}</p>
                </div>
                <div class="w-10 h-10 bg-red-50 dark:bg-red-500/10 rounded-xl flex items-center justify-center">
                    <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-[#1e293b] border border-slate-200 dark:border-[#334155] rounded-xl p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-slate-400 font-medium uppercase tracking-wider">Periode</p>
                    <p class="text-lg font-bold text-slate-900 dark:text-white mt-1">
                        {{ \Carbon\Carbon::createFromFormat('Y-m', $filterMonth)->translatedFormat('F Y') }}
                    </p>
                </div>
                <input wire:model.live="filterMonth" type="month" class="border border-slate-200 dark:border-[#334155] rounded-xl px-3 py-2 bg-white dark:bg-[#0f172a] text-slate-900 dark:text-white focus:outline-none focus:border-rose-500 focus:ring-1 focus:ring-rose-500 text-sm">
            </div>
        </div>
    </div>

    <!-- Toolbar -->
    <div class="mb-6 flex flex-col sm:flex-row gap-4 items-start sm:items-center justify-between">
        <div class="flex gap-3 w-full sm:w-auto">
            <div class="relative flex-1 sm:w-72">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                </div>
                <input wire:model.live.debounce.300ms="search" type="search" placeholder="Cari deskripsi..." class="block w-full pl-10 pr-3 py-2.5 border border-slate-200 dark:border-[#334155] rounded-xl bg-white dark:bg-[#1e293b] text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:border-rose-500 focus:ring-1 focus:ring-rose-500 text-sm">
            </div>
            <select wire:model.live="filterCategory" class="border border-slate-200 dark:border-[#334155] rounded-xl px-4 py-2.5 bg-white dark:bg-[#1e293b] text-slate-900 dark:text-white focus:outline-none focus:border-rose-500 focus:ring-1 focus:ring-rose-500 text-sm">
                <option value="">Semua Kategori</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-2">
            <button wire:click="openCategoryModal" class="border border-slate-200 dark:border-[#334155] bg-white dark:bg-[#1e293b] text-slate-700 dark:text-slate-300 px-4 py-2.5 rounded-xl font-bold hover:bg-slate-50 dark:hover:bg-[#334155] transition text-sm flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path></svg>
                + Kategori
            </button>
            <button wire:click="openModal" class="bg-rose-600 text-white px-5 py-2.5 rounded-xl font-bold hover:bg-rose-700 transition text-sm flex items-center gap-2 shadow-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
                Catat Pengeluaran
            </button>
        </div>
    </div>

    <!-- Table -->
    <div class="bg-white dark:bg-[#1e293b] rounded-xl shadow-sm border border-slate-200 dark:border-[#334155] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 dark:bg-[#0f172a] border-b border-slate-200 dark:border-[#334155] text-xs uppercase text-slate-500 font-bold tracking-wider">
                        <th class="p-4">Tanggal</th>
                        <th class="p-4">Kategori</th>
                        <th class="p-4">Deskripsi</th>
                        <th class="p-4">Jumlah</th>
                        <th class="p-4">Dicatat oleh</th>
                        <th class="p-4">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-[#334155]">
                    @forelse($expenses as $expense)
                    <tr class="hover:bg-slate-50 dark:hover:bg-[#0f172a]/50 transition-colors">
                        <td class="p-4 text-sm text-slate-600 dark:text-slate-300">{{ $expense->expense_date->format('d M Y') }}</td>
                        <td class="p-4">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 dark:bg-[#0f172a] text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-[#334155]">
                                {{ $expense->category?->name ?? '—' }}
                            </span>
                        </td>
                        <td class="p-4 text-sm text-slate-900 dark:text-white font-medium">{{ $expense->description }}</td>
                        <td class="p-4 font-black text-red-500 dark:text-red-400 text-sm">Rp {{ number_format($expense->amount, 0, ',', '.') }}</td>
                        <td class="p-4 text-sm text-slate-500 dark:text-slate-400">{{ $expense->recorder?->name ?? '—' }}</td>
                        <td class="p-4">
                            <div class="flex items-center gap-1">
                                <button wire:click="editModal({{ $expense->id }})" class="p-2 text-slate-400 hover:text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-500/10 rounded-lg transition" title="Edit">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                </button>
                                <button wire:click="confirmDelete({{ $expense->id }})" class="p-2 text-slate-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-500/10 rounded-lg transition" title="Hapus">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="p-12 text-center text-slate-400">
                            <svg class="w-12 h-12 mx-auto mb-3 opacity-30" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            <p class="font-medium">Belum ada pengeluaran dicatat.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-100 dark:border-[#334155]">
            {{ $expenses->links() }}
        </div>
    </div>

    <!-- Expense Modal -->
    @if($isModalOpen)
    <div class="modal-overlay">
        <div class="modal-backdrop" wire:click="$set('isModalOpen', false)"></div>
        <div class="modal-content max-w-lg bg-white dark:bg-[#1e293b] rounded-2xl shadow-2xl border border-slate-200 dark:border-[#334155] animate-fadeIn">
            <form wire:submit="save">
                <div class="px-6 py-4 border-b border-slate-200 dark:border-[#334155]">
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white">{{ $expenseId ? 'Edit Pengeluaran' : 'Catat Pengeluaran Baru' }}</h3>
                </div>
                <div class="p-6 space-y-4">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1.5">Kategori <span class="text-rose-500">*</span></label>
                            <select wire:model="expense_category_id" class="block w-full border border-slate-200 dark:border-[#334155] rounded-xl bg-white dark:bg-[#0f172a] text-slate-900 dark:text-white px-4 py-2.5 text-sm focus:border-rose-500 focus:ring-rose-500">
                                <option value="">-- Pilih --</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                            @error('expense_category_id') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1.5">Tanggal <span class="text-rose-500">*</span></label>
                            <input type="date" wire:model="expense_date" class="block w-full border border-slate-200 dark:border-[#334155] rounded-xl bg-white dark:bg-[#0f172a] text-slate-900 dark:text-white px-4 py-2.5 text-sm focus:border-rose-500 focus:ring-rose-500">
                            @error('expense_date') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1.5">Deskripsi <span class="text-rose-500">*</span></label>
                        <input type="text" wire:model="description" class="block w-full border border-slate-200 dark:border-[#334155] rounded-xl bg-white dark:bg-[#0f172a] text-slate-900 dark:text-white px-4 py-2.5 text-sm focus:border-rose-500 focus:ring-rose-500 placeholder-slate-400" placeholder="Bayar listrik bulan April">
                        @error('description') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1.5">Jumlah (Rp) <span class="text-rose-500">*</span></label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400 font-bold text-sm">Rp</span>
                            <input type="number" wire:model="amount" class="block w-full border border-slate-200 dark:border-[#334155] rounded-xl bg-white dark:bg-[#0f172a] text-slate-900 dark:text-white pl-12 pr-4 py-2.5 text-sm focus:border-rose-500 focus:ring-rose-500 placeholder-slate-400" placeholder="0">
                        </div>
                        @error('amount') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                    </div>
                </div>
                <div class="px-6 py-4 flex gap-3 flex-row-reverse border-t border-slate-200 dark:border-[#334155] bg-slate-50 dark:bg-[#0f172a]">
                    <button type="submit" class="inline-flex justify-center rounded-xl px-5 py-2.5 bg-rose-600 text-sm font-bold text-white hover:bg-rose-700 transition shadow-sm">
                        {{ $expenseId ? 'Perbarui' : 'Simpan' }}
                    </button>
                    <button type="button" wire:click="$set('isModalOpen', false)" class="inline-flex justify-center rounded-xl border border-slate-200 dark:border-slate-600 px-5 py-2.5 bg-white dark:bg-[#1e293b] text-sm font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition">Batal</button>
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
                <h3 class="text-lg font-bold text-slate-900 dark:text-white mb-2">Hapus Pengeluaran?</h3>
                <p class="text-sm text-slate-500 dark:text-slate-400">Data pengeluaran ini akan dihapus permanen.</p>
            </div>
            <div class="px-6 py-4 flex gap-3 border-t border-slate-200 dark:border-[#334155] bg-slate-50 dark:bg-[#0f172a]">
                <button wire:click="$set('isDeleteModalOpen', false)" class="flex-1 rounded-xl border border-slate-200 dark:border-slate-600 px-4 py-2.5 bg-white dark:bg-[#1e293b] text-sm font-bold text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition">Batal</button>
                <button wire:click="delete" class="flex-1 rounded-xl px-4 py-2.5 bg-red-600 text-sm font-bold text-white hover:bg-red-700 transition shadow-sm">Hapus</button>
            </div>
        </div>
    </div>
    @endif

    <!-- Category Modal -->
    @if($isCategoryModalOpen)
    <div class="modal-overlay">
        <div class="modal-backdrop" wire:click="$set('isCategoryModalOpen', false)"></div>
        <div class="modal-content max-w-sm bg-white dark:bg-[#1e293b] rounded-2xl shadow-2xl border border-slate-200 dark:border-[#334155] animate-fadeIn">
            <form wire:submit="saveCategory">
                <div class="px-6 py-4 border-b border-slate-200 dark:border-[#334155]">
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white">Tambah Kategori</h3>
                </div>
                <div class="p-6">
                    <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1.5">Nama Kategori <span class="text-rose-500">*</span></label>
                    <input type="text" wire:model="categoryName" class="block w-full border border-slate-200 dark:border-[#334155] rounded-xl bg-white dark:bg-[#0f172a] text-slate-900 dark:text-white px-4 py-2.5 text-sm focus:border-rose-500 focus:ring-rose-500 placeholder-slate-400" placeholder="Contoh: Gaji, Sewa, Listrik">
                    @error('categoryName') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                </div>
                <div class="px-6 py-4 flex gap-3 flex-row-reverse border-t border-slate-200 dark:border-[#334155] bg-slate-50 dark:bg-[#0f172a]">
                    <button type="submit" class="inline-flex justify-center rounded-xl px-5 py-2.5 bg-rose-600 text-sm font-bold text-white hover:bg-rose-700 transition shadow-sm">Simpan</button>
                    <button type="button" wire:click="$set('isCategoryModalOpen', false)" class="inline-flex justify-center rounded-xl border border-slate-200 dark:border-slate-600 px-5 py-2.5 bg-white dark:bg-[#1e293b] text-sm font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition">Batal</button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>
