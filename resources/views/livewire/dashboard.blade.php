<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use App\Models\Order;
use App\Models\Table;
use App\Models\Product;
use App\Models\Ingredient;
use Carbon\Carbon;

new #[Layout('components.layouts.app')] class extends Component {

    public function with()
    {
        $user = auth()->user();
        $outletId = $user ? $user->outlet_id : null;
        $today = Carbon::today();
        $startOfMonth = Carbon::now()->startOfMonth();

        // Today's metrics
        $salesToday = Order::query()
            ->when($outletId, fn($q) => $q->where('outlet_id', $outletId))
            ->where('payment_status', 'paid')
            ->whereDate('created_at', $today)
            ->sum('total');

        $transactionsToday = Order::query()
            ->when($outletId, fn($q) => $q->where('outlet_id', $outletId))
            ->whereDate('created_at', $today)
            ->count();

        // This month metrics
        $salesMonth = Order::query()
            ->when($outletId, fn($q) => $q->where('outlet_id', $outletId))
            ->where('payment_status', 'paid')
            ->whereBetween('created_at', [$startOfMonth, Carbon::now()])
            ->sum('total');

        $transactionsMonth = Order::query()
            ->when($outletId, fn($q) => $q->where('outlet_id', $outletId))
            ->whereBetween('created_at', [$startOfMonth, Carbon::now()])
            ->count();

        // Active tables
        $activeTables = Table::query()
            ->when($outletId, fn($q) => $q->where('outlet_id', $outletId))
            ->where('status', 'occupied')
            ->count();

        $totalTables = Table::query()
            ->when($outletId, fn($q) => $q->where('outlet_id', $outletId))
            ->where('is_active', true)
            ->count();

        // Low stock alerts
        $lowStockCount = Ingredient::query()
            ->when($outletId, fn($q) => $q->where('outlet_id', $outletId))
            ->whereColumn('current_stock', '<=', 'reorder_level')
            ->where('reorder_level', '>', 0)
            ->count();

        // Last 7 days chart data
        $chartData = collect(range(6, 0))->map(function ($daysAgo) use ($outletId) {
            $date = Carbon::today()->subDays($daysAgo);
            $sales = Order::query()
                ->when($outletId, fn($q) => $q->where('outlet_id', $outletId))
                ->where('payment_status', 'paid')
                ->whereDate('created_at', $date)
                ->sum('total');
            return [
                'date' => $date->format('d M'),
                'day' => $date->translatedFormat('D'),
                'sales' => (float) $sales,
            ];
        });

        // Recent transactions
        $recentOrders = Order::with(['cashier', 'table'])
            ->when($outletId, fn($q) => $q->where('outlet_id', $outletId))
            ->orderBy('created_at', 'desc')
            ->take(8)
            ->get();

        // Top products
        $topProducts = \DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->when($outletId, fn($q) => $q->where('orders.outlet_id', $outletId))
            ->whereBetween('orders.created_at', [$startOfMonth, Carbon::now()])
            ->where('orders.payment_status', 'paid')
            ->select('order_items.product_name', \DB::raw('SUM(order_items.quantity) as total_qty'), \DB::raw('SUM(order_items.subtotal) as total_revenue'))
            ->groupBy('order_items.product_name')
            ->orderByDesc('total_qty')
            ->limit(5)
            ->get();

        return compact(
            'salesToday', 'transactionsToday', 'salesMonth', 'transactionsMonth',
            'activeTables', 'totalTables', 'lowStockCount', 'chartData',
            'recentOrders', 'topProducts'
        );
    }
}; ?>

<div>
    <!-- Header -->
    <div class="mb-6 flex justify-between items-start">
        <div>
            <h1 class="text-2xl font-black text-slate-900 dark:text-white">Dashboard</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Selamat datang kembali, <span class="text-slate-900 dark:text-white font-bold">{{ auth()->user()->name }}</span> 👋</p>
        </div>
        <div class="text-right text-sm text-slate-500 dark:text-slate-400">
            <p class="font-bold text-slate-900 dark:text-white">{{ now()->translatedFormat('l, d F Y') }}</p>
            <p>{{ now()->format('H:i') }} WIB</p>
        </div>
    </div>

    <!-- Stat Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <!-- Sales Today -->
        <div class="bg-gradient-to-br from-rose-600/20 to-pink-600/20 border border-rose-500/20 rounded-2xl p-5 relative overflow-hidden">
            <div class="absolute -right-4 -top-4 w-24 h-24 bg-rose-500/5 rounded-full"></div>
            <div class="relative">
                <div class="flex items-center justify-between mb-3">
                    <div class="w-10 h-10 bg-rose-500/15 rounded-xl flex items-center justify-center">
                        <svg class="w-5 h-5 text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                    <span class="text-[10px] font-bold text-rose-400 uppercase tracking-widest">Hari ini</span>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400 font-medium">Penjualan Hari Ini</p>
                <p class="text-2xl font-black text-slate-900 dark:text-white mt-0.5">Rp {{ number_format($salesToday, 0, ',', '.') }}</p>
            </div>
        </div>

        <!-- Transactions Today -->
        <div class="bg-white dark:bg-[#1e293b] border border-slate-200 dark:border-[#334155] rounded-2xl p-5 relative overflow-hidden">
            <div class="absolute -right-4 -top-4 w-24 h-24 bg-blue-500/5 rounded-full"></div>
            <div class="relative">
                <div class="flex items-center justify-between mb-3">
                    <div class="w-10 h-10 bg-blue-500/15 rounded-xl flex items-center justify-center">
                        <svg class="w-5 h-5 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                    </div>
                    <span class="text-[10px] font-bold text-blue-400 uppercase tracking-widest">Hari ini</span>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400 font-medium">Transaksi</p>
                <p class="text-2xl font-black text-slate-900 dark:text-white mt-0.5">{{ number_format($transactionsToday) }}</p>
            </div>
        </div>

        <!-- Active Tables -->
        <div class="bg-white dark:bg-[#1e293b] border border-slate-200 dark:border-[#334155] rounded-2xl p-5 relative overflow-hidden">
            <div class="absolute -right-4 -top-4 w-24 h-24 bg-emerald-500/5 rounded-full"></div>
            <div class="relative">
                <div class="flex items-center justify-between mb-3">
                    <div class="w-10 h-10 bg-emerald-500/15 rounded-xl flex items-center justify-center">
                        <svg class="w-5 h-5 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"></path></svg>
                    </div>
                    <span class="text-[10px] font-bold text-emerald-400 uppercase tracking-widest">Live</span>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400 font-medium">Meja Terisi</p>
                <p class="text-2xl font-black text-slate-900 dark:text-white mt-0.5">{{ $activeTables }} <span class="text-sm font-bold text-slate-500">/ {{ $totalTables }}</span></p>
            </div>
        </div>

        <!-- Low Stock -->
        <div class="bg-white dark:bg-[#1e293b] border border-slate-200 dark:border-[#334155] rounded-2xl p-5 relative overflow-hidden {{ $lowStockCount > 0 ? 'border-amber-500/30' : '' }}">
            <div class="absolute -right-4 -top-4 w-24 h-24 bg-amber-500/5 rounded-full"></div>
            <div class="relative">
                <div class="flex items-center justify-between mb-3">
                    <div class="w-10 h-10 bg-amber-500/15 rounded-xl flex items-center justify-center">
                        <svg class="w-5 h-5 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.34 16.5c-.77.833.192 2.5 1.732 2.5z"></path></svg>
                    </div>
                    @if($lowStockCount > 0)
                        <span class="flex items-center gap-1 text-[10px] font-bold text-amber-400 uppercase tracking-widest">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-400 animate-pulse"></span>Alert
                        </span>
                    @endif
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400 font-medium">Stok Rendah</p>
                <p class="text-2xl font-black {{ $lowStockCount > 0 ? 'text-amber-400' : 'text-slate-900 dark:text-white' }} mt-0.5">{{ $lowStockCount }} <span class="text-sm font-bold text-slate-500">item</span></p>
            </div>
        </div>
    </div>

    <!-- Monthly Summary -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
        <div class="bg-white dark:bg-[#1e293b] border border-slate-200 dark:border-[#334155] rounded-2xl p-5">
            <p class="text-xs text-slate-500 dark:text-slate-400 font-medium uppercase tracking-wider">Penjualan Bulan Ini</p>
            <p class="text-xl font-black text-emerald-400 mt-1">Rp {{ number_format($salesMonth, 0, ',', '.') }}</p>
            <p class="text-xs text-slate-500 mt-1">{{ now()->translatedFormat('F Y') }}</p>
        </div>
        <div class="bg-white dark:bg-[#1e293b] border border-slate-200 dark:border-[#334155] rounded-2xl p-5">
            <p class="text-xs text-slate-500 dark:text-slate-400 font-medium uppercase tracking-wider">Total Transaksi Bulan Ini</p>
            <p class="text-xl font-black text-slate-900 dark:text-white mt-1">{{ number_format($transactionsMonth) }} <span class="text-sm font-bold text-slate-500">order</span></p>
            <p class="text-xs text-slate-500 mt-1">{{ now()->translatedFormat('F Y') }}</p>
        </div>
    </div>

    <!-- Chart + Top Products -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        <!-- Chart Area -->
        <div class="lg:col-span-2 bg-white dark:bg-[#1e293b] border border-slate-200 dark:border-[#334155] rounded-2xl p-5">
            <div class="flex justify-between items-center mb-4">
                <div>
                    <h3 class="font-bold text-slate-900 dark:text-white text-sm">Tren Penjualan</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">7 hari terakhir</p>
                </div>
            </div>
            <div class="h-64">
                <canvas id="salesChart"></canvas>
            </div>
        </div>

        <!-- Top Products -->
        <div class="bg-white dark:bg-[#1e293b] border border-slate-200 dark:border-[#334155] rounded-2xl p-5">
            <h3 class="font-bold text-slate-900 dark:text-white text-sm mb-4">Produk Terlaris</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mb-4">Bulan {{ now()->translatedFormat('F') }}</p>
            <div class="space-y-3">
                @forelse($topProducts as $i => $product)
                <div class="flex items-center gap-3">
                    <div class="w-7 h-7 rounded-lg flex items-center justify-center text-xs font-black 
                        {{ $i === 0 ? 'bg-amber-500/20 text-amber-400' : ($i === 1 ? 'bg-slate-400/20 text-slate-300' : 'bg-orange-600/20 text-orange-400') }}">
                        {{ $i + 1 }}
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-bold text-slate-900 dark:text-white truncate">{{ $product->product_name }}</p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ number_format($product->total_qty) }} terjual</p>
                    </div>
                    <span class="text-xs font-bold text-emerald-400">Rp {{ number_format($product->total_revenue, 0, ',', '.') }}</span>
                </div>
                @empty
                <div class="text-center py-6">
                    <svg class="w-8 h-8 mx-auto text-slate-600 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                    <p class="text-xs text-slate-500">Belum ada data penjualan.</p>
                </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Recent Transactions -->
    <div class="bg-white dark:bg-[#1e293b] border border-slate-200 dark:border-[#334155] rounded-2xl overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 dark:border-[#334155] flex justify-between items-center">
            <div>
                <h3 class="font-bold text-slate-900 dark:text-white text-sm">Transaksi Terbaru</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">8 order terakhir</p>
            </div>
            <a href="{{ route('transactions.index') }}" class="text-xs text-rose-400 font-bold hover:text-rose-300 transition">Lihat Semua →</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-slate-50 dark:bg-[#0f172a] text-xs uppercase text-slate-500 font-bold tracking-wider">
                        <th class="p-4 text-left">Order</th>
                        <th class="p-4 text-left">Waktu</th>
                        <th class="p-4 text-left">Kasir</th>
                        <th class="p-4 text-left">Tipe</th>
                        <th class="p-4 text-right">Total</th>
                        <th class="p-4 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#334155]">
                    @forelse($recentOrders as $order)
                    <tr class="hover:bg-slate-50 dark:bg-[#0f172a]/50 transition-colors">
                        <td class="p-4 font-bold text-slate-900 dark:text-white">{{ $order->order_number }}</td>
                        <td class="p-4 text-slate-500 dark:text-slate-400">{{ $order->created_at->format('H:i') }}</td>
                        <td class="p-4 text-slate-300">{{ $order->cashier?->name ?? '—' }}</td>
                        <td class="p-4">
                            <span class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase">{{ str_replace('_', ' ', $order->order_type) }}</span>
                        </td>
                        <td class="p-4 text-right font-black text-slate-900 dark:text-white">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                        <td class="p-4 text-center">
                            @if($order->payment_status === 'paid')
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>Lunas
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold bg-yellow-500/10 text-yellow-400 border border-yellow-500/20">
                                    {{ ucfirst($order->payment_status) }}
                                </span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="p-8 text-center text-slate-500 text-sm">
                            Belum ada transaksi hari ini.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Chart.js Script -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const ctx = document.getElementById('salesChart');
        if (!ctx) return;

        const chartData = @json($chartData);

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: chartData.map(d => d.day + '\n' + d.date),
                datasets: [{
                    label: 'Penjualan (Rp)',
                    data: chartData.map(d => d.sales),
                    borderColor: 'rgb(244, 63, 94)',
                    backgroundColor: 'rgba(244, 63, 94, 0.08)',
                    borderWidth: 2.5,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: 'rgb(244, 63, 94)',
                    pointBorderColor: '#1e293b',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        titleColor: '#e2e8f0',
                        bodyColor: '#94a3b8',
                        borderColor: '#334155',
                        borderWidth: 1,
                        cornerRadius: 12,
                        padding: 12,
                        callbacks: {
                            label: function(context) {
                                return 'Rp ' + context.parsed.y.toLocaleString('id-ID');
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { color: 'rgba(51, 65, 85, 0.3)', drawBorder: false },
                        ticks: { color: '#64748b', font: { size: 11 } }
                    },
                    y: {
                        grid: { color: 'rgba(51, 65, 85, 0.3)', drawBorder: false },
                        ticks: {
                            color: '#64748b',
                            font: { size: 11 },
                            callback: function(value) {
                                if (value >= 1000000) return 'Rp ' + (value / 1000000).toFixed(1) + 'jt';
                                if (value >= 1000) return 'Rp ' + (value / 1000).toFixed(0) + 'rb';
                                return 'Rp ' + value;
                            }
                        },
                        beginAtZero: true,
                    }
                }
            }
        });
    });
    </script>
</div>

