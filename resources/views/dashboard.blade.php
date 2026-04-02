<x-layouts.app>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- Main Content Area (Left 2 Columns) -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Top Metric Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Card: Transaksi -->
                <div class="bg-[#1e293b] rounded-2xl p-6 border border-[#334155] shadow-lg relative overflow-hidden group hover:border-[#475569] transition">
                    <div class="w-10 h-10 bg-[#0f172a] rounded-lg flex items-center justify-center mb-6 border border-[#334155]">
                        <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                    </div>
                    <div class="space-y-1">
                        <p class="text-sm font-medium text-slate-400">Transaksi Hari Ini</p>
                        <div class="flex items-baseline justify-between">
                            <h3 class="text-4xl font-black text-white tracking-tight">0</h3>
                            <div class="flex items-center gap-2">
                                <span class="bg-rose-500/10 text-rose-500 text-xs font-bold px-2 py-1 rounded-md border border-rose-500/20">-100%</span>
                                <span class="text-[10px] text-slate-500 font-medium">vs Kemarin</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card: Omzet -->
                <div class="bg-[#1e293b] rounded-2xl p-6 border border-[#334155] shadow-lg relative overflow-hidden group hover:border-[#475569] transition">
                    <div class="w-10 h-10 bg-[#0f172a] rounded-lg flex items-center justify-center mb-6 border border-[#334155]">
                        <span class="text-slate-400 font-bold">$</span>
                    </div>
                    <div class="space-y-1">
                        <p class="text-sm font-medium text-slate-400">Omzet (Net Sales) Hari Ini</p>
                        <h3 class="text-4xl font-black text-white tracking-tight">Rp0</h3>
                    </div>
                </div>
            </div>

            <!-- Line Chart: Statistik Penjualan -->
            <div class="bg-[#1e293b] rounded-2xl p-6 border border-[#334155] shadow-lg">
                <div class="flex items-center justify-between mb-6">
                    <div>
                        <h3 class="text-lg font-bold text-white">Statistik Penjualan</h3>
                        <p class="text-xs text-slate-400 mt-1">Statistik pergerakan penjualan per periode</p>
                    </div>
                    <div class="flex items-center gap-2 bg-[#0f172a] border border-[#334155] px-3 py-1.5 rounded-lg text-sm font-medium text-slate-300">
                        <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                        <span>Mar 26 - Apr 1</span>
                    </div>
                </div>
                
                <div class="h-64 relative w-full">
                    <canvas id="salesChart"></canvas>
                </div>
            </div>
            
            <!-- Table: Transaksi Terakhir -->
            <div class="bg-[#1e293b] rounded-2xl border border-[#334155] shadow-lg overflow-hidden">
                <div class="p-6 border-b border-[#334155]">
                    <h3 class="text-lg font-bold text-white">Transaksi Terakhir</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-slate-400">
                        <thead class="text-xs text-slate-300 uppercase bg-[#0f172a]/50 border-b border-[#334155]">
                            <tr>
                                <th scope="col" class="px-6 py-4 font-bold">Kode</th>
                                <th scope="col" class="px-6 py-4 font-bold">Customer</th>
                                <th scope="col" class="px-6 py-4 font-bold">Total</th>
                                <th scope="col" class="px-6 py-4 font-bold">Status</th>
                                <th scope="col" class="px-6 py-4 font-bold">Waktu</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="border-b border-[#334155] bg-[#1e293b] hover:bg-slate-700/20 transition-colors">
                                <td colspan="5" class="px-6 py-12 text-center">
                                    <div class="flex flex-col items-center justify-center">
                                        <p class="mb-2 text-slate-500">Belum ada data.</p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Right Column -->
        <div class="space-y-6">
            <!-- Donut Chart: Target Bulan Ini -->
            <div class="bg-[#1e293b] rounded-2xl p-6 border border-[#334155] shadow-lg">
                <div class="flex justify-between items-start mb-2">
                    <div>
                        <h3 class="text-lg font-bold text-white">Target bulan ini</h3>
                        <p class="text-xs text-slate-400 mt-1">Target pendapatan yang diharapkan untuk bulan ini</p>
                    </div>
                    <button class="text-slate-400 hover:text-white p-1">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v.01M12 12v.01M12 19v.01M12 6a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2z"></path></svg>
                    </button>
                </div>
                
                <!-- Semi-circle indicator (CSS Mockup) -->
                <div class="relative w-full h-40 flex items-end justify-center mt-6 mb-4">
                    <!-- Base Track -->
                    <svg class="absolute w-[200px] h-[100px]" viewBox="0 0 200 100">
                        <path d="M 10,100 A 90,90 0 0,1 190,100" fill="none" class="stroke-[#334155]" stroke-width="12" stroke-linecap="round" />
                    </svg>
                    
                    <!-- Progress (Currently 0%, colored slightly for visibility in 0 state like the image, mostly just a dot) -->
                    <div class="absolute w-[200px] h-[100px] pointer-events-none">
                        <!-- Dot at 0 -->
                        <div class="absolute bottom-[-6px] left-[4px] w-3 h-3 bg-rose-500 rounded-full border border-[#1e293b] z-10"></div>
                    </div>
                    
                    <div class="text-center absolute bottom-4">
                        <span class="text-4xl font-black text-white tracking-tight">0%</span>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4 mt-6 pt-6 border-t border-[#334155] text-center">
                    <div>
                        <p class="text-[11px] font-medium text-slate-400 mb-1">Target Bulan Ini</p>
                        <p class="text-sm font-bold text-white">Rp10.000.000</p>
                    </div>
                    <div class="border-l border-[#334155]">
                        <p class="text-[11px] font-medium text-slate-400 mb-1">Omzet Bulan Ini</p>
                        <p class="text-sm font-bold text-white">Rp0</p>
                    </div>
                </div>
            </div>

            <!-- List: Produk Terlaris -->
            <div class="bg-[#1e293b] rounded-2xl p-6 border border-[#334155] shadow-lg min-h-[300px] flex flex-col">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-lg font-bold text-white">Produk Terlaris</h3>
                    <span class="text-xs font-medium text-slate-400">Apr 2026</span>
                </div>
                
                <div class="grid grid-cols-2 gap-4 pb-3 border-b border-[#334155] mb-4">
                    <div class="text-[11px] font-medium text-slate-400 uppercase tracking-widest text-left">Produk</div>
                    <div class="text-[11px] font-medium text-slate-400 uppercase tracking-widest text-right">Terjual</div>
                </div>
                
                <div class="flex-1 flex items-center justify-center">
                    <p class="text-sm text-slate-500">Belum ada data.</p>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const ctx = document.getElementById('salesChart').getContext('2d');
            
            // Create gradient
            let gradient = ctx.createLinearGradient(0, 0, 0, 400);
            gradient.addColorStop(0, 'rgba(244, 63, 94, 0.4)'); // Rose-500 opacity
            gradient.addColorStop(1, 'rgba(244, 63, 94, 0.0)');

            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: ['26 Mar', '27 Mar', '28 Mar', '29 Mar', '30 Mar', '31 Mar', '01 Apr'],
                    datasets: [{
                        label: 'Penjualan',
                        data: [0, 0, 0, 0, 0, 15000, 0], // The spike matching the image
                        borderColor: '#f43f5e', // Rose 500
                        backgroundColor: gradient,
                        borderWidth: 2,
                        fill: true,
                        pointBackgroundColor: '#0f172a',
                        pointBorderColor: '#f43f5e',
                        pointBorderWidth: 2,
                        pointRadius: 0,
                        pointHoverRadius: 4,
                        tension: 0.1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            titleColor: '#f8fafc',
                            bodyColor: '#f8fafc',
                            borderColor: '#334155',
                            borderWidth: 1,
                            padding: 10,
                            displayColors: false,
                            callbacks: {
                                label: function(context) {
                                    return 'Rp ' + context.parsed.y;
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 20000,
                            ticks: {
                                color: '#64748b',
                                font: {
                                    size: 10
                                },
                                callback: function(value) {
                                    if(value === 0) return '0';
                                    return (value/1000) + 'K';
                                },
                                stepSize: 5000
                            },
                            grid: {
                                color: 'rgba(51, 65, 85, 0)', // Hide Y grid lines
                                drawBorder: false
                            },
                            border: {
                                display: false
                            }
                        },
                        x: {
                            ticks: {
                                color: '#64748b',
                                font: {
                                    size: 10
                                }
                            },
                            grid: {
                                color: 'rgba(51, 65, 85, 0)', // Hide X grid lines
                                drawBorder: false
                            },
                            border: {
                                display: false
                            }
                        }
                    },
                    interaction: {
                        mode: 'index',
                        intersect: false,
                    },
                }
            });
        });
    </script>
</x-layouts.app>
