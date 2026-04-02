<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use App\Models\Product;
use App\Models\Ingredient;
use App\Models\RecipeItem;

new #[Layout('components.layouts.app')] class extends Component {
    
    public Product $product;
    public $ingredients;
    public $recipeItems;
    
    // Add form
    public $selected_ingredient_id = '';
    public $quantity_used = '';
    
    public $total_cogs = 0;
    
    public function mount($product_id)
    {
        $this->product = Product::findOrFail($product_id);
        
        // Load active ingredients for the same outlet
        $this->ingredients = Ingredient::where('outlet_id', $this->product->outlet_id)
                                        ->where('is_active', true)
                                        ->orderBy('name')
                                        ->get();
                                        
        $this->loadRecipe();
    }
    
    public function loadRecipe()
    {
        $this->recipeItems = RecipeItem::with('ingredient')
                                        ->where('product_id', $this->product->id)
                                        ->get();
                                        
        $this->calculateCogs();
    }
    
    public function calculateCogs()
    {
        $this->total_cogs = 0;
        foreach ($this->recipeItems as $item) {
            $this->total_cogs += ($item->quantity_used * $item->ingredient->cost_per_unit);
        }
    }
    
    public function addIngredient()
    {
        $this->validate([
            'selected_ingredient_id' => 'required|exists:ingredients,id',
            'quantity_used' => 'required|numeric|min:0.01',
        ]);
        
        // Prevent duplicate ingredient in same recipe (or just update qty)
        $existing = RecipeItem::where('product_id', $this->product->id)
                                ->where('ingredient_id', $this->selected_ingredient_id)
                                ->first();
                                
        if ($existing) {
            $existing->quantity_used += $this->quantity_used;
            $existing->save();
        } else {
            RecipeItem::create([
                'product_id' => $this->product->id,
                'ingredient_id' => $this->selected_ingredient_id,
                'quantity_used' => $this->quantity_used,
            ]);
        }
        
        $this->selected_ingredient_id = '';
        $this->quantity_used = '';
        
        $this->loadRecipe();
    }
    
    public function removeItem($id)
    {
        RecipeItem::findOrFail($id)->delete();
        $this->loadRecipe();
    }
    
    public function syncCostPrice()
    {
        $this->product->cost_price = $this->total_cogs;
        $this->product->save();
        
        // Trigger a simple success message
        session()->flash('message', 'Harga modal (HPP) berhasil disinkronisasi dengan resep!');
    }
    
}; ?>

<div class="h-full">
    <x-slot:header>Resep & HPP: {{ $product->name }}</x-slot:header>

    @if (session()->has('message'))
        <div class="mb-4 bg-emerald-500/10 border border-emerald-500/50 text-emerald-400 px-4 py-3 rounded-xl flex items-center gap-3">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <span class="font-bold text-sm">{{ session('message') }}</span>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 h-full pb-6">
        
        <!-- Left: Product Summary & HPP Analysis -->
        <div class="space-y-6">
            <div class="bg-[#1e293b] rounded-2xl border border-[#334155] shadow-sm p-6 relative overflow-hidden">
                <div class="absolute -right-6 -top-6 text-slate-700/30">
                    <svg class="w-32 h-32" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                </div>
                
                <h3 class="text-sm font-bold text-slate-400 mb-1">Informasi Produk</h3>
                <h2 class="text-2xl font-black text-white mb-6 relative z-10">{{ $product->name }}</h2>
                
                <div class="space-y-4 relative z-10">
                    <div class="flex justify-between items-center pb-4 border-b border-[#334155]">
                        <span class="text-slate-400 text-sm">Harga Jual (Pricelist)</span>
                        <span class="text-white font-bold text-lg">Rp {{ number_format($product->base_price, 0, ',', '.') }}</span>
                    </div>
                    
                    <div class="flex justify-between items-center pb-4 border-b border-[#334155]">
                        <span class="text-slate-400 text-sm">Total Modal Resep (HPP)</span>
                        <span class="text-rose-500 font-bold text-lg">Rp {{ number_format($total_cogs, 0, ',', '.') }}</span>
                    </div>

                    @php
                        $margin = $product->base_price - $total_cogs;
                        $margin_percent = $product->base_price > 0 ? ($margin / $product->base_price) * 100 : 0;
                    @endphp
                    <div class="flex justify-between items-center pt-2">
                        <span class="text-slate-400 text-sm">Proyeksi Margin</span>
                        <div class="text-right">
                            <span class="text-emerald-400 font-black text-xl block">Rp {{ number_format($margin, 0, ',', '.') }}</span>
                            <span class="text-xs {{ $margin_percent < 30 ? 'text-red-400' : 'text-emerald-500' }} font-bold bg-[#0f172a] px-2 py-1 rounded-md">{{ number_format($margin_percent, 1) }}% Profit</span>
                        </div>
                    </div>
                </div>
                
                <div class="mt-8 pt-6 border-t border-[#334155]">
                    <p class="text-xs text-slate-500 mb-3">Harga Pokok Penjualan yang terdaftar di database saat ini: <strong>Rp {{ number_format($product->cost_price, 0, ',', '.') }}</strong></p>
                    <button wire:click="syncCostPrice" class="w-full bg-[#0f172a] hover:bg-slate-800 text-white border border-[#334155] rounded-xl py-3 text-sm font-bold transition flex justify-center items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                        Sinkronisasi HPP Product
                    </button>
                    @if($product->cost_price != $total_cogs)
                        <p class="text-[10px] text-yellow-500 mt-2 text-center font-bold">HPP Belum Sinkron! Klik tombol di atas.</p>
                    @endif
                </div>
            </div>
            
            <a href="{{ route('products.index') }}" class="flex justify-center items-center gap-2 text-slate-400 hover:text-white text-sm font-medium transition py-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                Kembali ke Daftar Produk
            </a>
        </div>

        <!-- Right: Recipe Builder (BOM) -->
        <div class="lg:col-span-2 bg-[#1e293b] rounded-2xl border border-[#334155] shadow-sm flex flex-col h-full pl-0">
            
            <!-- Quick Add Form -->
            <div class="p-6 border-b border-[#334155] bg-[#0f172a]/30 rounded-t-2xl shrink-0">
                <h3 class="text-base font-bold text-white mb-4">Tambah Komposisi</h3>
                <form wire:submit="addIngredient" class="flex flex-col sm:flex-row gap-4">
                    <div class="flex-1">
                        <select wire:model="selected_ingredient_id" class="w-full bg-[#0f172a] border border-[#334155] text-white rounded-xl focus:ring-rose-500 focus:border-rose-500 py-3 px-4 text-sm">
                            <option value="">-- Pilih Bahan Baku --</option>
                            @foreach($ingredients as $ing)
                                <option value="{{ $ing->id }}">{{ $ing->name }} (Rp {{ number_format($ing->cost_per_unit, 0, ',', '.') }} / {{ $ing->unit }})</option>
                            @endforeach
                        </select>
                        @error('selected_ingredient_id') <span class="text-red-400 text-xs font-medium block mt-1">{{ $message }}</span> @enderror
                    </div>
                    
                    <div class="w-full sm:w-40 relative">
                        <input type="number" step="0.01" wire:model="quantity_used" placeholder="Takaran" class="w-full bg-[#0f172a] border border-[#334155] text-white rounded-xl focus:ring-rose-500 focus:border-rose-500 py-3 px-4 text-sm">
                        <div class="absolute inset-y-0 right-0 flex items-center pr-4 pointer-events-none">
                            <span class="text-slate-500 text-xs font-bold" wire:ignore>
                                <!-- Optionally show unit if linked, but omitted for simplicity -->
                                Qty
                            </span>
                        </div>
                        @error('quantity_used') <span class="text-red-400 text-xs font-medium block mt-1">{{ $message }}</span> @enderror
                    </div>
                    
                    <button type="submit" class="bg-rose-600 hover:bg-rose-700 text-white font-bold py-3 px-6 rounded-xl transition shadow-sm text-sm shrink-0 flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        Tambah
                    </button>
                </form>
            </div>

            <!-- Recipe List -->
            <div class="flex-1 overflow-auto p-6">
                <h3 class="text-base font-bold text-white mb-4">Daftar Komposisi (Bill of Materials)</h3>
                
                @if($recipeItems->isEmpty())
                    <div class="flex flex-col items-center justify-center p-12 text-slate-500 border border-dashed border-[#334155] rounded-xl h-48">
                        <svg class="w-10 h-10 mb-3 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"></path></svg>
                        <p class="text-sm font-medium">BOM Kosong. Tambahkan komposisi resep.</p>
                    </div>
                @else
                    <div class="space-y-3">
                        @foreach($recipeItems as $item)
                        @php
                            $cost = $item->quantity_used * $item->ingredient->cost_per_unit;
                        @endphp
                        <div class="bg-[#0f172a] border border-[#334155] rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4 hover:border-slate-500 transition group">
                            <div class="flex items-center gap-4">
                                <div class="w-10 h-10 rounded-lg bg-[#1e293b] flex items-center justify-center border border-[#334155] group-hover:bg-rose-500/10 group-hover:border-rose-500/30 group-hover:text-rose-400 transition">
                                    <svg class="w-5 h-5 text-slate-400 group-hover:text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                                </div>
                                <div>
                                    <h4 class="font-bold text-white">{{ $item->ingredient->name }}</h4>
                                    <p class="text-xs text-slate-400 mt-0.5">Rp {{ number_format($item->ingredient->cost_per_unit, 0, ',', '.') }} / {{ $item->ingredient->unit }}</p>
                                </div>
                            </div>
                            
                            <div class="flex items-center justify-between sm:justify-end gap-6 flex-1">
                                <div class="flex items-center gap-6">
                                    <div class="text-right">
                                        <p class="text-[10px] text-slate-500 font-bold uppercase tracking-wider mb-0.5">Takaran</p>
                                        <p class="font-black text-white text-lg">{{ $item->quantity_used }} <span class="text-xs font-normal text-slate-400">{{ $item->ingredient->unit }}</span></p>
                                    </div>
                                    <div class="w-px h-8 bg-[#334155] hidden sm:block"></div>
                                    <div class="text-right">
                                        <p class="text-[10px] text-slate-500 font-bold uppercase tracking-wider mb-0.5">Total Modal</p>
                                        <p class="font-bold text-rose-400">Rp {{ number_format($cost, 0, ',', '.') }}</p>
                                    </div>
                                </div>
                                
                                <button wire:click="removeItem({{ $item->id }})" wire:confirm="Hapus bahan ini dari resep?" class="w-8 h-8 rounded-full bg-red-500/10 hover:bg-red-500 flex items-center justify-center text-red-500 hover:text-white transition group-hover:opacity-100 opacity-50 sm:opacity-0">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                </button>
                            </div>
                        </div>
                        @endforeach
                    </div>
                @endif
            </div>
            
        </div>
    </div>
</div>
