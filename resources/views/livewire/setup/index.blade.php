<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use App\Models\Outlet;

new #[Layout('components.layouts.blank')] class extends Component {
    // Step tracking
    public int $currentStep = 1;
    public int $totalSteps = 2;

    // Step 1: Outlet Info
    public string $outletName = '';
    public string $outletAddress = '';
    public string $outletPhone = '';
    public float $taxRate = 0;
    public float $serviceChargeRate = 0;

    // Step 2: Receipt Settings
    public string $receiptHeader = '';
    public string $receiptFooter = 'Terima kasih atas kunjungan Anda!';

    public function rules()
    {
        return match($this->currentStep) {
            1 => [
                'outletName' => 'required|string|max:255',
                'outletAddress' => 'nullable|string',
                'outletPhone' => 'nullable|string|max:20',
                'taxRate' => 'numeric|min:0|max:100',
                'serviceChargeRate' => 'numeric|min:0|max:100',
            ],
            2 => [
                'receiptHeader' => 'nullable|string|max:500',
                'receiptFooter' => 'nullable|string|max:500',
            ],
            default => [],
        };
    }

    public function nextStep()
    {
        $this->validate();
        if ($this->currentStep < $this->totalSteps) {
            $this->currentStep++;
        }
    }

    public function prevStep()
    {
        if ($this->currentStep > 1) {
            $this->currentStep--;
        }
    }

    public function completeSetup()
    {
        $this->validate();

        // Create outlet
        $outlet = Outlet::create([
            'name' => $this->outletName,
            'address' => $this->outletAddress,
            'phone' => $this->outletPhone,
            'tax_rate' => $this->taxRate,
            'service_charge_rate' => $this->serviceChargeRate,
            'receipt_header' => $this->receiptHeader,
            'receipt_footer' => $this->receiptFooter,
            'is_active' => true,
        ]);

        // Assign current user to this outlet
        $user = auth()->user();
        $user->outlet_id = $outlet->id;
        $user->save();

        return redirect()->route('dashboard')->with('message', 'Selamat! Outlet "' . $outlet->name . '" berhasil dibuat. Cashly siap digunakan.');
    }
}; ?>

<div class="flex items-center justify-center min-h-screen p-4">
<div class="w-full max-w-xl">
    <!-- Logo & Welcome -->
    <div class="text-center mb-8">
        <div class="inline-flex items-center gap-2 mb-4">
            <div class="bg-rose-500 rounded-lg p-1.5">
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
            </div>
            <span class="text-2xl font-black tracking-tight text-white">Cashly<span class="text-rose-500">.</span></span>
        </div>
        <h1 class="text-2xl font-black text-white mt-2">Selamat Datang! 🎉</h1>
        <p class="text-sm text-slate-400 mt-2">Mari setup toko Anda dalam beberapa langkah mudah.</p>
    </div>

    <!-- Progress Steps -->
    <div class="flex items-center justify-center gap-3 mb-8">
        @for($i = 1; $i <= $totalSteps; $i++)
        <div class="flex items-center gap-2">
            <div class="w-8 h-8 rounded-full flex items-center justify-center text-sm font-black transition-all duration-300
                {{ $currentStep >= $i ? 'bg-rose-500 text-white shadow-lg shadow-rose-500/30' : 'bg-[#1e293b] text-slate-500 border border-[#334155]' }}">
                @if($currentStep > $i)
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
                @else
                    {{ $i }}
                @endif
            </div>
            <span class="text-xs font-bold {{ $currentStep >= $i ? 'text-white' : 'text-slate-500' }}">
                {{ $i === 1 ? 'Informasi Toko' : 'Pengaturan Struk' }}
            </span>
        </div>
        @if($i < $totalSteps)
        <div class="w-12 h-0.5 {{ $currentStep > $i ? 'bg-rose-500' : 'bg-[#334155]' }} transition-all duration-300"></div>
        @endif
        @endfor
    </div>

    <!-- Card -->
    <div class="bg-[#1e293b] border border-[#334155] rounded-2xl shadow-2xl overflow-hidden">
        <!-- Step 1: Outlet Info -->
        @if($currentStep === 1)
        <div class="p-6 border-b border-[#334155]">
            <h2 class="text-lg font-bold text-white">Informasi Toko / Outlet</h2>
            <p class="text-xs text-slate-400 mt-1">Data dasar toko yang muncul di struk dan dashboard.</p>
        </div>
        <div class="p-6 space-y-4">
            <div>
                <label class="block text-sm font-bold text-slate-300 mb-1.5">Nama Toko / Outlet <span class="text-rose-500">*</span></label>
                <input type="text" wire:model="outletName" class="block w-full border border-[#334155] rounded-xl bg-[#0f172a] text-white px-4 py-3 text-sm focus:border-rose-500 focus:ring-rose-500 placeholder-slate-500" placeholder="Contoh: Cashly Coffee Main Branch" autofocus>
                @error('outletName') <span class="text-red-400 text-xs mt-1 block">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="block text-sm font-bold text-slate-300 mb-1.5">Alamat</label>
                <textarea wire:model="outletAddress" rows="2" class="block w-full border border-[#334155] rounded-xl bg-[#0f172a] text-white px-4 py-3 text-sm focus:border-rose-500 focus:ring-rose-500 placeholder-slate-500" placeholder="Jl. Example No. 123, Jakarta"></textarea>
            </div>
            <div>
                <label class="block text-sm font-bold text-slate-300 mb-1.5">Nomor Telepon</label>
                <input type="text" wire:model="outletPhone" class="block w-full border border-[#334155] rounded-xl bg-[#0f172a] text-white px-4 py-3 text-sm focus:border-rose-500 focus:ring-rose-500 placeholder-slate-500" placeholder="08xx-xxxx-xxxx">
            </div>
            <div class="grid grid-cols-2 gap-4 pt-2">
                <div>
                    <label class="block text-sm font-bold text-slate-300 mb-1.5">Pajak PB1 (%)</label>
                    <input type="number" step="0.01" wire:model="taxRate" class="block w-full border border-[#334155] rounded-xl bg-[#0f172a] text-white px-4 py-3 text-sm focus:border-rose-500 focus:ring-rose-500" placeholder="0">
                    <p class="text-[10px] text-slate-500 mt-1">Isi 0 jika belum PKP</p>
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-300 mb-1.5">Service Charge (%)</label>
                    <input type="number" step="0.01" wire:model="serviceChargeRate" class="block w-full border border-[#334155] rounded-xl bg-[#0f172a] text-white px-4 py-3 text-sm focus:border-rose-500 focus:ring-rose-500" placeholder="0">
                    <p class="text-[10px] text-slate-500 mt-1">Opsional, biasa 5-10%</p>
                </div>
            </div>
        </div>
        @endif

        <!-- Step 2: Receipt -->
        @if($currentStep === 2)
        <div class="p-6 border-b border-[#334155]">
            <h2 class="text-lg font-bold text-white">Pengaturan Struk</h2>
            <p class="text-xs text-slate-400 mt-1">Header & footer yang tercetak di struk belanja.</p>
        </div>
        <div class="p-6 space-y-4">
            <div>
                <label class="block text-sm font-bold text-slate-300 mb-1.5">Header Struk</label>
                <textarea wire:model="receiptHeader" rows="3" class="block w-full border border-[#334155] rounded-xl bg-[#0f172a] text-white px-4 py-3 text-sm focus:border-rose-500 focus:ring-rose-500 placeholder-slate-500" placeholder="Nama toko, alamat, NPWP, dll"></textarea>
                <p class="text-[10px] text-slate-500 mt-1">Muncul di bagian atas struk. Kosongkan untuk menggunakan nama outlet.</p>
            </div>
            <div>
                <label class="block text-sm font-bold text-slate-300 mb-1.5">Footer Struk</label>
                <textarea wire:model="receiptFooter" rows="2" class="block w-full border border-[#334155] rounded-xl bg-[#0f172a] text-white px-4 py-3 text-sm focus:border-rose-500 focus:ring-rose-500 placeholder-slate-500" placeholder="Terima kasih, follow ig @tokoanda, dll"></textarea>
            </div>

            <!-- Preview -->
            <div class="bg-[#0f172a] border border-[#334155] rounded-xl p-5 mt-4">
                <p class="text-[10px] text-slate-500 uppercase font-bold tracking-widest mb-3">Preview Struk</p>
                <div class="bg-white text-black rounded-lg p-4 text-xs font-mono text-center space-y-1 max-w-[240px] mx-auto shadow-lg">
                    <p class="font-bold text-sm">{{ $outletName ?: 'Nama Toko' }}</p>
                    @if($receiptHeader)
                        <p class="text-[10px] whitespace-pre-line">{{ $receiptHeader }}</p>
                    @else
                        <p class="text-[10px]">{{ $outletAddress ?: 'Alamat toko' }}</p>
                        <p class="text-[10px]">{{ $outletPhone ?: 'Telp: -' }}</p>
                    @endif
                    <p class="border-t border-dashed border-gray-300 pt-2 mt-2 text-left">
                        No: ORD-XXXXXX<br>
                        {{ now()->format('d/m/Y H:i') }}<br>
                        Kasir: {{ auth()->user()->name }}
                    </p>
                    <p class="border-t border-dashed border-gray-300 pt-2 mt-2 text-left">
                        1x Espresso &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; 25.000<br>
                        1x Croissant &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; 18.000
                    </p>
                    <p class="border-t border-dashed border-gray-300 pt-2 mt-2 text-right font-bold">
                        Total: Rp 43.000
                    </p>
                    @if($receiptFooter)
                        <p class="border-t border-dashed border-gray-300 pt-2 mt-2 text-[10px] italic">{{ $receiptFooter }}</p>
                    @endif
                </div>
            </div>
        </div>
        @endif

        <!-- Actions -->
        <div class="p-6 bg-[#0f172a] border-t border-[#334155] flex justify-between items-center">
            @if($currentStep > 1)
                <button wire:click="prevStep" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl border border-[#334155] text-sm font-bold text-slate-300 hover:text-white hover:bg-slate-700 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                    Kembali
                </button>
            @else
                <div></div>
            @endif

            @if($currentStep < $totalSteps)
                <button wire:click="nextStep" class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-rose-600 text-sm font-bold text-white hover:bg-rose-700 transition shadow-lg shadow-rose-500/20">
                    Lanjut
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                </button>
            @else
                <button wire:click="completeSetup" class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-emerald-600 text-sm font-bold text-white hover:bg-emerald-700 transition shadow-lg shadow-emerald-500/20">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    Selesai & Mulai
                </button>
            @endif
        </div>
    </div>

    <p class="text-center text-xs text-slate-500 mt-6">Cashly POS v1.0 — Made with ❤️</p>
</div>
</div>
