<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;
use App\Models\Order;
use App\Models\User;

new #[Layout('components.layouts.app')] class extends Component {
    use WithPagination;

    public $search = '';
    public $filterStatus = '';
    public $filterPaymentStatus = '';
    public $filterOrderType = '';
    public $filterDateFrom = '';
    public $filterDateTo = '';
    
    // Detail modal
    public $isDetailOpen = false;
    public $selectedOrder = null;
    public $selectedOrderItems = [];
    public $selectedPayments = [];

    public function with()
    {
        $user = auth()->user();
        $outletId = $user ? $user->outlet_id : null;

        $query = Order::with(['cashier', 'table', 'payments'])
            ->withCount('items')
            ->when($outletId, fn($q) => $q->where('outlet_id', $outletId))
            ->when($this->search, fn($q) => $q->where('order_number', 'like', '%' . $this->search . '%'))
            ->when($this->filterStatus, fn($q) => $q->where('status', $this->filterStatus))
            ->when($this->filterPaymentStatus, fn($q) => $q->where('payment_status', $this->filterPaymentStatus))
            ->when($this->filterOrderType, fn($q) => $q->where('order_type', $this->filterOrderType))
            ->when($this->filterDateFrom, fn($q) => $q->whereDate('created_at', '>=', $this->filterDateFrom))
            ->when($this->filterDateTo, fn($q) => $q->whereDate('created_at', '<=', $this->filterDateTo))
            ->orderBy('created_at', 'desc');

        return [
            'orders' => $query->paginate(20),
            'totalSales' => (clone $query)->where('payment_status', 'paid')->sum('total'),
            'totalTransactions' => (clone $query)->count(),
        ];
    }

    public function viewDetail($orderId)
    {
        $order = Order::with(['items.product', 'payments', 'cashier', 'table', 'outlet'])->findOrFail($orderId);
        $this->selectedOrder = $order;
        $this->selectedOrderItems = $order->items;
        $this->selectedPayments = $order->payments;
        $this->isDetailOpen = true;
    }

    public function closeDetail()
    {
        $this->isDetailOpen = false;
        $this->selectedOrder = null;
    }

    public function resetFilters()
    {
        $this->reset(['search', 'filterStatus', 'filterPaymentStatus', 'filterOrderType', 'filterDateFrom', 'filterDateTo']);
        $this->resetPage();
    }

    public function getStatusBadge($status)
    {
        return match($status) {
            'pending' => ['bg-yellow-500/10 text-yellow-400 border-yellow-500/20', 'Pending'],
            'confirmed' => ['bg-blue-500/10 text-blue-400 border-blue-500/20', 'Confirmed'],
            'preparing' => ['bg-orange-500/10 text-orange-400 border-orange-500/20', 'Preparing'],
            'ready' => ['bg-cyan-500/10 text-cyan-400 border-cyan-500/20', 'Ready'],
            'completed' => ['bg-emerald-500/10 text-emerald-400 border-emerald-500/20', 'Selesai'],
            'cancelled' => ['bg-slate-500/10 text-slate-500 dark:text-slate-400 border-slate-500/20', 'Cancelled'],
            'voided' => ['bg-red-500/10 text-red-400 border-red-500/20', 'Void'],
            default => ['bg-slate-500/10 text-slate-500 dark:text-slate-400 border-slate-500/20', ucfirst($status)],
        };
    }

    public function getPaymentBadge($status)
    {
        return match($status) {
            'unpaid' => ['bg-red-500/10 text-red-400 border-red-500/20', 'Belum Bayar'],
            'partial' => ['bg-yellow-500/10 text-yellow-400 border-yellow-500/20', 'Sebagian'],
            'paid' => ['bg-emerald-500/10 text-emerald-400 border-emerald-500/20', 'Lunas'],
            'refunded' => ['bg-purple-500/10 text-purple-400 border-purple-500/20', 'Refund'],
            default => ['bg-slate-500/10 text-slate-500 dark:text-slate-400 border-slate-500/20', ucfirst($status)],
        };
    }

    public function getOrderTypeLabel($type)
    {
        return match($type) {
            'dine_in' => 'Dine In',
            'takeaway', 'take_away' => 'Take Away',
            'self_order' => 'Self Order',
            default => ucfirst($type),
        };
    }
}; ?>

<div>
    <!-- Header -->
    <div class="mb-6">
        <h1 class="text-2xl font-black text-slate-900 dark:text-white">Riwayat Transaksi</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Semua data order dan pembayaran.</p>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
        <div class="bg-white dark:bg-[#1e293b] border border-slate-200 dark:border-[#334155] rounded-xl p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-medium uppercase tracking-wider">Total Transaksi</p>
                    <p class="text-2xl font-black text-slate-900 dark:text-white mt-1">{{ number_format($totalTransactions) }}</p>
                </div>
                <div class="w-10 h-10 bg-blue-500/10 rounded-xl flex items-center justify-center">
                    <svg class="w-5 h-5 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-[#1e293b] border border-slate-200 dark:border-[#334155] rounded-xl p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-medium uppercase tracking-wider">Total Penjualan</p>
                    <p class="text-2xl font-black text-emerald-400 mt-1">Rp {{ number_format($totalSales, 0, ',', '.') }}</p>
                </div>
                <div class="w-10 h-10 bg-emerald-500/10 rounded-xl flex items-center justify-center">
                    <svg class="w-5 h-5 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
            </div>
        </div>
        <div class="bg-gradient-to-r from-rose-600/20 to-pink-600/20 border border-rose-500/20 rounded-xl p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-rose-300 font-medium uppercase tracking-wider">Filter Aktif</p>
                    <p class="text-sm font-bold text-slate-900 dark:text-white mt-1">
                        @if($filterDateFrom || $filterDateTo)
                            {{ $filterDateFrom ?: '...' }} — {{ $filterDateTo ?: '...' }}
                        @else
                            Semua Periode
                        @endif
                    </p>
                </div>
                @if($filterDateFrom || $filterDateTo || $filterStatus || $filterPaymentStatus || $filterOrderType)
                <button wire:click="resetFilters" class="text-xs bg-rose-600 text-slate-900 dark:text-white px-3 py-1.5 rounded-lg font-bold hover:bg-rose-700 transition">Reset</button>
                @endif
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="mb-6 flex flex-col lg:flex-row gap-3 items-start lg:items-center">
        <!-- Search -->
        <div class="relative flex-shrink-0">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <svg class="h-4 w-4 text-slate-500 dark:text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
            </div>
            <input wire:model.live.debounce.300ms="search" type="search" placeholder="Cari no. order..." class="block w-full pl-10 pr-3 py-2.5 border border-slate-200 dark:border-[#334155] rounded-xl bg-white dark:bg-[#1e293b] text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:border-rose-500 focus:ring-1 focus:ring-rose-500 text-sm">
        </div>

        <!-- Date Range -->
        <input wire:model.live="filterDateFrom" type="date" class="border border-slate-200 dark:border-[#334155] rounded-xl px-4 py-2.5 bg-white dark:bg-[#1e293b] text-slate-900 dark:text-white focus:outline-none focus:border-rose-500 focus:ring-1 focus:ring-rose-500 text-sm">
        <span class="text-slate-500 text-sm hidden lg:block">—</span>
        <input wire:model.live="filterDateTo" type="date" class="border border-slate-200 dark:border-[#334155] rounded-xl px-4 py-2.5 bg-white dark:bg-[#1e293b] text-slate-900 dark:text-white focus:outline-none focus:border-rose-500 focus:ring-1 focus:ring-rose-500 text-sm">

        <!-- Status -->
        <select wire:model.live="filterStatus" class="border border-slate-200 dark:border-[#334155] rounded-xl px-4 py-2.5 bg-white dark:bg-[#1e293b] text-slate-900 dark:text-white focus:outline-none focus:border-rose-500 focus:ring-1 focus:ring-rose-500 text-sm">
            <option value="">Semua Status</option>
            <option value="pending">Pending</option>
            <option value="completed">Selesai</option>
            <option value="cancelled">Cancelled</option>
            <option value="voided">Voided</option>
        </select>

        <!-- Payment Status -->
        <select wire:model.live="filterPaymentStatus" class="border border-slate-200 dark:border-[#334155] rounded-xl px-4 py-2.5 bg-white dark:bg-[#1e293b] text-slate-900 dark:text-white focus:outline-none focus:border-rose-500 focus:ring-1 focus:ring-rose-500 text-sm">
            <option value="">Semua Pembayaran</option>
            <option value="unpaid">Belum Bayar</option>
            <option value="paid">Lunas</option>
            <option value="refunded">Refund</option>
        </select>

        <!-- Order Type -->
        <select wire:model.live="filterOrderType" class="border border-slate-200 dark:border-[#334155] rounded-xl px-4 py-2.5 bg-white dark:bg-[#1e293b] text-slate-900 dark:text-white focus:outline-none focus:border-rose-500 focus:ring-1 focus:ring-rose-500 text-sm">
            <option value="">Semua Tipe</option>
            <option value="dine_in">Dine In</option>
            <option value="takeaway">Take Away</option>
            <option value="self_order">Self Order</option>
        </select>
    </div>

    <!-- Table -->
    <div class="bg-white dark:bg-[#1e293b] rounded-xl shadow-sm border border-slate-200 dark:border-[#334155] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 dark:bg-[#0f172a] border-b border-slate-200 dark:border-[#334155] text-xs uppercase text-slate-500 font-bold tracking-wider">
                        <th class="p-4">Order</th>
                        <th class="p-4">Tanggal</th>
                        <th class="p-4">Tipe</th>
                        <th class="p-4">Kasir</th>
                        <th class="p-4">Item</th>
                        <th class="p-4">Total</th>
                        <th class="p-4">Status</th>
                        <th class="p-4">Bayar</th>
                        <th class="p-4">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#334155]">
                    @forelse($orders as $order)
                    <tr class="hover:bg-slate-50 dark:bg-[#0f172a]/50 transition-colors">
                        <td class="p-4">
                            <div class="font-bold text-slate-900 dark:text-white text-sm">{{ $order->order_number }}</div>
                            @if($order->table)
                                <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Meja {{ $order->table->number }}</div>
                            @endif
                        </td>
                        <td class="p-4 text-sm text-slate-600 dark:text-slate-300">
                            <div>{{ $order->created_at->format('d M Y') }}</div>
                            <div class="text-xs text-slate-500">{{ $order->created_at->format('H:i') }}</div>
                        </td>
                        <td class="p-4">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-50 dark:bg-[#0f172a] text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-[#334155]">
                                @if($order->order_type === 'dine_in')
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg>
                                @else
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                                @endif
                                {{ $this->getOrderTypeLabel($order->order_type) }}
                            </span>
                        </td>
                        <td class="p-4 text-sm text-slate-500 dark:text-slate-400">{{ $order->cashier?->name ?? '—' }}</td>
                        <td class="p-4 text-sm text-slate-600 dark:text-slate-300 font-bold">{{ $order->items_count }}</td>
                        <td class="p-4">
                            <div class="font-black text-slate-900 dark:text-white text-sm">Rp {{ number_format($order->total, 0, ',', '.') }}</div>
                            @if($order->tax_amount > 0 || $order->service_charge > 0)
                                <div class="text-[10px] text-slate-500 mt-0.5">
                                    Sub: Rp {{ number_format($order->subtotal, 0, ',', '.') }}
                                </div>
                            @endif
                        </td>
                        <td class="p-4">
                            @php [$statusClass, $statusLabel] = $this->getStatusBadge($order->status); @endphp
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold border {{ $statusClass }}">
                                <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                                {{ $statusLabel }}
                            </span>
                        </td>
                        <td class="p-4">
                            @php [$payClass, $payLabel] = $this->getPaymentBadge($order->payment_status); @endphp
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold border {{ $payClass }}">
                                {{ $payLabel }}
                            </span>
                        </td>
                        <td class="p-4">
                            <div class="flex items-center gap-1">
                                <button wire:click="viewDetail({{ $order->id }})" class="p-2 text-slate-500 dark:text-slate-400 hover:text-rose-400 hover:bg-rose-500/10 rounded-lg transition" title="Lihat Detail">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                </button>
                                <a href="{{ route('receipt.print', $order->id) }}" target="_blank" class="p-2 text-slate-500 dark:text-slate-400 hover:text-emerald-400 hover:bg-emerald-500/10 rounded-lg transition" title="Print Struk">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                                </a>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="p-12 text-center">
                            <div class="text-slate-500">
                                <svg class="w-12 h-12 mx-auto mb-3 opacity-30" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                                <p class="font-medium">Belum ada transaksi.</p>
                                <p class="text-xs mt-1">Mulai transaksi dari menu POS.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-200 dark:border-[#334155]">
            {{ $orders->links() }}
        </div>
    </div>

    <!-- Detail Modal -->
    @if($isDetailOpen && $selectedOrder)
    <div class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-slate-50 dark:bg-[#0f172a]/90 backdrop-blur-sm transition-opacity" wire:click="closeDetail"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>

            <div class="inline-block align-bottom bg-white dark:bg-[#1e293b] rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl w-full border border-slate-700">
                <!-- Header -->
                <div class="bg-slate-50 dark:bg-[#0f172a] px-6 py-4 border-b border-slate-700 flex justify-between items-start">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white">Detail Transaksi</h3>
                        <p class="text-rose-500 font-black text-sm mt-0.5">{{ $selectedOrder->order_number }}</p>
                    </div>
                    <div class="text-right">
                        @php [$sClass, $sLabel] = $this->getStatusBadge($selectedOrder->status); @endphp
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold border {{ $sClass }}">{{ $sLabel }}</span>
                    </div>
                </div>

                <div class="p-6 space-y-5 max-h-[70vh] overflow-y-auto">
                    <!-- Order Info Grid -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                        <div class="bg-slate-50 dark:bg-[#0f172a] rounded-xl p-3 border border-slate-200 dark:border-[#334155]">
                            <p class="text-[10px] text-slate-500 uppercase font-bold">Tanggal</p>
                            <p class="text-sm font-bold text-slate-900 dark:text-white mt-0.5">{{ $selectedOrder->created_at->format('d M Y') }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $selectedOrder->created_at->format('H:i:s') }}</p>
                        </div>
                        <div class="bg-slate-50 dark:bg-[#0f172a] rounded-xl p-3 border border-slate-200 dark:border-[#334155]">
                            <p class="text-[10px] text-slate-500 uppercase font-bold">Tipe Order</p>
                            <p class="text-sm font-bold text-slate-900 dark:text-white mt-0.5">{{ $this->getOrderTypeLabel($selectedOrder->order_type) }}</p>
                            @if($selectedOrder->table)
                                <p class="text-xs text-slate-500 dark:text-slate-400">Meja {{ $selectedOrder->table->number }}</p>
                            @endif
                        </div>
                        <div class="bg-slate-50 dark:bg-[#0f172a] rounded-xl p-3 border border-slate-200 dark:border-[#334155]">
                            <p class="text-[10px] text-slate-500 uppercase font-bold">Kasir</p>
                            <p class="text-sm font-bold text-slate-900 dark:text-white mt-0.5">{{ $selectedOrder->cashier?->name ?? '—' }}</p>
                        </div>
                        <div class="bg-slate-50 dark:bg-[#0f172a] rounded-xl p-3 border border-slate-200 dark:border-[#334155]">
                            <p class="text-[10px] text-slate-500 uppercase font-bold">Outlet</p>
                            <p class="text-sm font-bold text-slate-900 dark:text-white mt-0.5">{{ $selectedOrder->outlet?->name ?? '—' }}</p>
                        </div>
                    </div>

                    <!-- Items Table -->
                    <div>
                        <h4 class="text-sm font-bold text-slate-900 dark:text-white mb-3">Item Pesanan</h4>
                        <div class="bg-slate-50 dark:bg-[#0f172a] rounded-xl border border-slate-200 dark:border-[#334155] overflow-hidden">
                            <table class="w-full text-sm">
                                <thead>
                                    <tr class="border-b border-slate-200 dark:border-[#334155] text-xs text-slate-500 uppercase">
                                        <th class="p-3 text-left">Item</th>
                                        <th class="p-3 text-center">Qty</th>
                                        <th class="p-3 text-right">Harga</th>
                                        <th class="p-3 text-right">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#334155]">
                                    @foreach($selectedOrderItems as $item)
                                    <tr>
                                        <td class="p-3">
                                            <div class="font-bold text-slate-900 dark:text-white">{{ $item->product_name }}</div>
                                            @if($item->notes)
                                                <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 italic">{{ $item->notes }}</div>
                                            @endif
                                        </td>
                                        <td class="p-3 text-center text-slate-600 dark:text-slate-300 font-bold">{{ $item->quantity }}</td>
                                        <td class="p-3 text-right text-slate-500 dark:text-slate-400">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                                        <td class="p-3 text-right text-slate-900 dark:text-white font-bold">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Totals -->
                    <div class="bg-slate-50 dark:bg-[#0f172a] rounded-xl p-4 border border-slate-200 dark:border-[#334155] space-y-2">
                        <div class="flex justify-between text-sm text-slate-500 dark:text-slate-400">
                            <span>Subtotal</span>
                            <span class="font-bold text-slate-900 dark:text-white">Rp {{ number_format($selectedOrder->subtotal, 0, ',', '.') }}</span>
                        </div>
                        @if($selectedOrder->tax_amount > 0)
                        <div class="flex justify-between text-sm text-slate-500 dark:text-slate-400">
                            <span>Pajak</span>
                            <span class="font-bold text-slate-900 dark:text-white">Rp {{ number_format($selectedOrder->tax_amount, 0, ',', '.') }}</span>
                        </div>
                        @endif
                        @if($selectedOrder->service_charge > 0)
                        <div class="flex justify-between text-sm text-slate-500 dark:text-slate-400">
                            <span>Service Charge</span>
                            <span class="font-bold text-slate-900 dark:text-white">Rp {{ number_format($selectedOrder->service_charge, 0, ',', '.') }}</span>
                        </div>
                        @endif
                        <div class="flex justify-between text-base font-black border-t border-slate-700 pt-2 mt-2">
                            <span class="text-slate-900 dark:text-white">Total</span>
                            <span class="text-rose-500">Rp {{ number_format($selectedOrder->total, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    <!-- Payments -->
                    <div>
                        <h4 class="text-sm font-bold text-slate-900 dark:text-white mb-3">Pembayaran</h4>
                        <div class="space-y-2">
                            @foreach($selectedPayments as $payment)
                            <div class="bg-slate-50 dark:bg-[#0f172a] rounded-xl p-3 border border-slate-200 dark:border-[#334155] flex justify-between items-center">
                                <div>
                                    <span class="text-sm font-bold text-slate-900 dark:text-white uppercase">{{ $payment->payment_method }}</span>
                                    <span class="text-xs text-slate-500 dark:text-slate-400 ml-2">{{ $payment->created_at->format('H:i:s') }}</span>
                                </div>
                                <div class="text-right">
                                    <div class="font-bold text-slate-900 dark:text-white text-sm">Rp {{ number_format($payment->amount, 0, ',', '.') }}</div>
                                    @if($payment->change_amount > 0)
                                        <div class="text-xs text-emerald-400">Kembalian: Rp {{ number_format($payment->change_amount, 0, ',', '.') }}</div>
                                    @endif
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- Notes -->
                    @if($selectedOrder->notes)
                    <div class="bg-yellow-500/10 border border-yellow-500/20 rounded-xl p-3">
                        <p class="text-xs font-bold text-yellow-400 mb-1">Catatan:</p>
                        <p class="text-sm text-yellow-200">{{ $selectedOrder->notes }}</p>
                    </div>
                    @endif
                </div>

                <!-- Footer -->
                <div class="bg-slate-50 dark:bg-[#0f172a] px-6 py-4 flex gap-3 justify-between border-t border-slate-700">
                    <a href="{{ route('receipt.print', $selectedOrder->id) }}" target="_blank" class="inline-flex items-center gap-2 rounded-xl px-5 py-2.5 bg-emerald-600 text-sm font-bold text-slate-900 dark:text-white hover:bg-emerald-700 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                        Print Struk
                    </a>
                    <button type="button" wire:click="closeDetail" class="inline-flex justify-center rounded-xl border border-slate-600 px-5 py-2.5 bg-white dark:bg-[#1e293b] text-sm font-medium text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:text-white hover:bg-slate-700 transition">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>

