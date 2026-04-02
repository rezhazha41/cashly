<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use App\Models\Product;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

new #[Layout('components.layouts.pos')] class extends Component {
    
    public $search = '';
    public $category_id = null;
    public $cart = [];
    public $tax_rate = 0;
    public $service_charge_rate = 0;
    
    // Order Type State (Take Away / Dine In)
    public $order_type = 'takeaway'; // default
    public $pos_mode = 'pos'; // 'pos' or 'self'

    // Discount & Checkout state
    public $isCheckoutModalOpen = false;
    public $payment_method = 'cash';
    public $amount_paid = '';
    
    // Discount
    public $discount_type = 'nominal'; // 'nominal' or 'percent'
    public $discount_value = 0;

    public function mount()
    {
        $user = auth()->user();
        if ($user && $user->outlet) {
            $this->tax_rate = $user->outlet->tax_rate;
            $this->service_charge_rate = $user->outlet->service_charge_rate;
        }
    }

    public function with()
    {
        $user = auth()->user();
        $outlet_id = $user ? $user->outlet_id : null;

        $productsQuery = Product::where('is_active', true);
        if ($outlet_id) {
            $productsQuery->where('outlet_id', $outlet_id);
        }
        if ($this->search) {
            $productsQuery->where('name', 'like', '%'.$this->search.'%');
        }
        if ($this->category_id) {
            $productsQuery->where('category_id', $this->category_id);
        }

        $categoriesQuery = Category::where('is_active', true);
        if ($outlet_id) {
            $categoriesQuery->where('outlet_id', $outlet_id);
        }

        return [
            'products' => $productsQuery->orderBy('sort_order')->get(),
            'categories' => $categoriesQuery->get(),
        ];
    }

    public function setCategory($id) { $this->category_id = $id; }
    public function setOrderType($type) { $this->order_type = $type; }
    public function setPosMode($mode) { $this->pos_mode = $mode; }

    public function addToCart($productId)
    {
        $product = Product::find($productId);
        if (!$product) return;

        $found = false;
        foreach ($this->cart as $index => $item) {
            if ($item['product_id'] == $product->id) {
                $this->cart[$index]['quantity']++;
                $found = true;
                break;
            }
        }

        if (!$found) {
            $this->cart[] = [
                'product_id' => $product->id,
                'name' => $product->name,
                'price' => $product->base_price,
                'cost' => $product->cost_price ?? 0,
                'quantity' => 1,
            ];
        }
    }

    public function increaseQty($index) { $this->cart[$index]['quantity']++; }
    public function decreaseQty($index)
    {
        if ($this->cart[$index]['quantity'] > 1) {
            $this->cart[$index]['quantity']--;
        } else {
            $this->removeItem($index);
        }
    }
    public function removeItem($index)
    {
        unset($this->cart[$index]);
        $this->cart = array_values($this->cart);
    }
    public function clearCart() { $this->cart = []; }

    public function getSubtotalProperty()
    {
        return collect($this->cart)->sum(fn($i) => $i['price'] * $i['quantity']);
    }
    public function getCogsTotalProperty()
    {
        return collect($this->cart)->sum(fn($i) => ($i['cost'] ?? 0) * $i['quantity']);
    }
    public function getCalculatedDiscountProperty()
    {
        if (!$this->discount_value || $this->discount_value <= 0) return 0;
        if ($this->discount_type === 'percent') {
            return ($this->subtotal * $this->discount_value) / 100;
        }
        return $this->discount_value;
    }
    public function getTaxAmountProperty() { return (($this->subtotal - $this->calculated_discount) * $this->tax_rate) / 100; }
    public function getServiceChargeAmountProperty() { return (($this->subtotal - $this->calculated_discount) * $this->service_charge_rate) / 100; }
    public function getTotalProperty() { return ($this->subtotal - $this->calculated_discount) + $this->tax_amount + $this->service_charge_amount; }

    public function applyDiscount()
    {
        if(!auth()->user()->hasAnyRole(['admin', 'owner'])) {
            $this->addError('discount', 'Hanya Admin/Owner yang dapat memberi diskon.');
            return;
        }
    }

    public function proceedToCheckout()
    {
        if (empty($this->cart)) return;
        $this->amount_paid = '';
        $this->isCheckoutModalOpen = true;
    }

    public function processPayment()
    {
        $this->validate([
            'payment_method' => 'required',
            'amount_paid' => 'nullable|numeric|min:0'
        ]);

        $paid = (float) $this->amount_paid;
        $total = $this->total;

        if ($this->payment_method === 'cash') {
            if ($paid < $total) {
                $this->addError('amount_paid', 'Uang tunai kurang dari total belanja.');
                return;
            }
        } else {
            $paid = $total; 
        }

        DB::beginTransaction();

        try {
            $user = auth()->user();
            $outletId = $user ? $user->outlet_id : 1;
            $orderNumber = 'ORD-' . date('Ymd') . '-' . strtoupper(Str::random(5));

            $cogsTotal = $this->cogs_total;
            $order = Order::create([
                'outlet_id' => $outletId,
                'order_number' => $orderNumber,
                'cashier_id' => $user->id ?? null,
                'order_type' => $this->order_type,
                'status' => 'completed',
                'subtotal' => $this->subtotal,
                'discount_amount' => $this->calculated_discount,
                'tax_amount' => $this->tax_amount,
                'service_charge' => $this->service_charge_amount,
                'total' => $total,
                'cogs_total' => $cogsTotal,
                'profit' => $total - $cogsTotal,
                'payment_status' => 'paid',
                'notes' => null,
            ]);

            foreach ($this->cart as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item['product_id'],
                    'product_name' => $item['name'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['price'],
                    'unit_cost' => $item['cost'] ?? 0,
                    'subtotal' => $item['price'] * $item['quantity'],
                    'cogs_subtotal' => ($item['cost'] ?? 0) * $item['quantity'],
                ]);
            }

            $order->payments()->create([
                'payment_method' => $this->payment_method,
                'amount' => $paid,
                'change_amount' => $paid > $total ? $paid - $total : 0,
                'status' => 'success'
            ]);

            DB::commit();

            $this->clearCart();
            $this->isCheckoutModalOpen = false;
            
            $this->dispatch('transaction-completed', orderId: $order->id);

        } catch (\Exception $e) {
            DB::rollBack();
            $this->addError('checkout', 'Error: ' . $e->getMessage());
        }
    }
}; ?>

<div class="h-full flex flex-col md:flex-row bg-slate-50 dark:bg-[#0f172a] text-slate-900 dark:text-white overflow-hidden">
    <!-- Left Section: Menu Grid -->
    <div class="flex-1 flex flex-col h-full overflow-hidden">
        
        <!-- Header Mode Toggles -->
        <div class="p-4 flex justify-end shrink-0 gap-2">
            <div class="bg-white dark:bg-[#1e293b] border border-slate-200 dark:border-transparent shadow-sm dark:shadow-none rounded-lg p-1 flex">
                <button wire:click="setPosMode('pos')" class="px-4 py-1.5 rounded-md text-sm font-medium transition {{ $pos_mode == 'pos' ? 'bg-rose-500 text-white' : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white' }}">
                    POS Order
                </button>
                <button wire:click="setPosMode('self')" class="flex items-center gap-2 px-4 py-1.5 rounded-md text-sm font-medium transition {{ $pos_mode == 'self' ? 'bg-rose-500 text-white' : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white' }}">
                    Self Order
                    <span class="w-5 h-5 bg-rose-600 rounded-full text-[10px] flex items-center justify-center text-white">1</span>
                </button>
            </div>
        </div>

        <!-- Toolbar (Search, Filter, Type, Voucher) -->
        <div class="px-6 pb-4 flex flex-wrap gap-4 items-center justify-between shrink-0">
            <!-- Search & Categories -->
            <div class="flex items-center gap-3 w-full lg:w-auto">
                <div class="relative min-w-[200px] w-full lg:w-64">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="h-5 w-5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                    </div>
                    <input wire:model.live.debounce.300ms="search" type="text" class="block w-full pl-10 pr-3 py-2 border border-slate-300 dark:border-[#334155] rounded-xl leading-5 bg-white dark:bg-[#1e293b] text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:border-rose-500 focus:ring-1 focus:ring-rose-500 sm:text-sm" placeholder="Cari produk...">
                </div>
                
                <select wire:model.live="category_id" class="border border-slate-300 dark:border-[#334155] rounded-xl px-4 py-2 bg-white dark:bg-[#1e293b] text-slate-900 dark:text-white focus:outline-none focus:border-rose-500 focus:ring-1 focus:ring-rose-500 sm:text-sm">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Take Away / Dine In -->
            <div class="hidden md:flex bg-white dark:bg-[#1e293b] shadow-sm dark:shadow-none rounded-lg p-1 border border-slate-200 dark:border-[#334155]">
                <button wire:click="setOrderType('takeaway')" class="px-6 py-1.5 rounded-md text-sm font-bold transition {{ $order_type == 'takeaway' ? 'bg-rose-600 text-white shadow-md' : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white' }}">Take Away</button>
                <button wire:click="setOrderType('dine_in')" class="px-6 py-1.5 rounded-md text-sm font-bold transition {{ $order_type == 'dine_in' ? 'bg-rose-600 text-white shadow-md' : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white' }}">Dine In</button>
            </div>

            <!-- Voucher Box -->
            <div class="flex items-center gap-2">
                <input type="text" placeholder="Masukkan kode" class="border border-slate-300 dark:border-[#334155] rounded-xl px-4 py-2 bg-white dark:bg-[#1e293b] text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:border-rose-500 focus:ring-1 focus:ring-rose-500 sm:text-sm w-40 shadow-sm">
                <button class="bg-slate-800 dark:bg-[#334155] hover:bg-slate-900 dark:hover:bg-[#475569] text-white font-medium px-4 py-2 rounded-xl transition text-sm shadow-sm border border-slate-700 dark:border-[#334155]">Proses</button>
            </div>
        </div>

        <!-- Product Grid -->
        <div class="flex-1 overflow-y-auto px-6 pb-6 scrollbar-hide">
            @if($products->isEmpty())
                <div class="flex flex-col items-center justify-center h-full text-slate-400 dark:text-slate-500">
                    <svg class="w-16 h-16 mb-4 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                    <p class="text-sm font-medium">Menu tidak ditemukan</p>
                </div>
            @endif
            
            <!-- Adjust grid to be responsive: 2, 3, 4, 5 columns -->
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4">
                @foreach($products as $prod)
                    <div wire:click="addToCart({{ $prod->id }})" class="bg-white dark:bg-[#1e293b] shadow-sm dark:shadow-none rounded-2xl overflow-hidden border border-slate-200 dark:border-[#334155] hover:border-rose-500 focus:outline-none focus:ring-2 focus:ring-rose-500 hover:shadow-[0_4px_20px_rgba(244,63,94,0.15)] cursor-pointer transition flex flex-col relative group h-44">
                        <!-- Pseudo-image (Using gradient placeholder due to no actual image upload logic yet) -->
                        <div class="h-28 bg-gradient-to-br from-slate-100 to-slate-200 dark:from-slate-700 dark:to-slate-800 w-full relative shrink-0">
                            <!-- Simulated Image Content -->
                            <div class="absolute inset-0 flex items-center justify-center opacity-30 group-hover:opacity-10 transition">
                                <svg class="w-10 h-10 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                            </div>
                            <!-- Variant Badge (Hardcoded simulation based on reference) -->
                            <div class="absolute top-2 right-2 bg-slate-900/60 dark:bg-black/60 backdrop-blur-sm px-2 py-0.5 rounded-full text-[10px] font-bold text-white shadow-sm border border-white/10">1 Varian</div>
                        </div>
                        
                        <div class="p-3 flex flex-col justify-between flex-1">
                            <div class="font-bold text-slate-800 dark:text-slate-100 text-sm leading-tight line-clamp-1 truncate" title="{{ $prod->name }}">{{ $prod->name }}</div>
                            <div class="font-bold text-rose-500 dark:text-rose-400 text-sm mt-1">Rp {{ number_format($prod->base_price, 0, ',', '.') }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Right Cart Sidebar (Dynamic Dark/Light Mode) -->
    <div class="w-full md:w-80 bg-white dark:bg-[#1e293b] flex flex-col h-full shrink-0 border-l border-slate-200 dark:border-[#334155]">
        <!-- Cart Header -->
        <div class="p-5 flex justify-between items-center shrink-0 border-b border-slate-200 dark:border-slate-700/50">
            <h2 class="font-bold text-slate-900 dark:text-slate-200">Keranjang</h2>
            <button class="text-slate-400 hover:text-slate-600 dark:hover:text-white transition group relative" title="Riwayat/Tunda">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </button>
        </div>

        <!-- Cart Items Body -->
        <div class="flex-1 overflow-y-auto p-4 scrollbar-hide flex flex-col">
            @if(count($cart) == 0)
                <div class="m-auto text-center text-slate-400 dark:text-slate-500 text-sm">
                    Keranjang masih kosong.
                </div>
            @else
                <ul class="space-y-3">
                    @foreach($cart as $index => $item)
                        <li class="bg-slate-50 dark:bg-[#2a374c] rounded-xl p-3 border border-slate-200 dark:border-slate-600/50 shadow-sm relative group">
                            <!-- Delete Button (Hover) -->
                            <button wire:click="removeItem({{ $index }})" class="absolute -top-2 -right-2 bg-red-500 text-white rounded-full w-5 h-5 flex items-center justify-center opacity-0 group-hover:opacity-100 transition shadow-md hover:bg-red-600">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12"></path></svg>
                            </button>

                            <div class="font-bold text-sm text-slate-800 dark:text-slate-100 mb-2 truncate pr-4">{{ $item['name'] }}</div>
                            <div class="flex justify-between items-end">
                                <div class="font-bold text-rose-500 text-sm">Rp {{ number_format($item['price'] * $item['quantity'], 0, ',', '.') }}</div>
                                
                                <!-- Qty controls -->
                                <div class="flex items-center gap-2 bg-white dark:bg-[#1e293b] rounded-lg p-1 border border-slate-200 dark:border-slate-700">
                                    <button wire:click="decreaseQty({{ $index }})" class="w-6 h-6 flex items-center justify-center rounded text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-700 transition">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M20 12H4"></path></svg>
                                    </button>
                                    <span class="w-5 text-center text-xs font-bold text-slate-900 dark:text-white">{{ $item['quantity'] }}</span>
                                    <button wire:click="increaseQty({{ $index }})" class="w-6 h-6 flex items-center justify-center rounded text-rose-500 hover:text-white hover:bg-rose-600 transition">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M12 4v16m8-8H4"></path></svg>
                                    </button>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <!-- Cart Summary Footer -->
        <div class="p-5 shrink-0 border-t border-slate-200 dark:border-slate-700/50">
            @if(auth()->user() && auth()->user()->hasAnyRole(['admin', 'owner']) && count($cart) > 0)
            <div class="mb-4 bg-slate-50 dark:bg-slate-800 rounded-xl p-3 border border-slate-200 dark:border-slate-700">
                <label class="text-xs font-bold text-slate-600 dark:text-slate-400 mb-1 block">Terapkan Diskon</label>
                <div class="flex items-center gap-2">
                    <select wire:model.live="discount_type" class="bg-white dark:bg-[#0f172a] border border-slate-300 dark:border-slate-600 text-xs rounded-lg p-1.5 focus:ring-rose-500 dark:text-white">
                        <option value="nominal">Rp.</option>
                        <option value="percent">%</option>
                    </select>
                    <input type="number" wire:model.live.debounce.500ms="discount_value" placeholder="0" class="flex-1 min-w-0 bg-white dark:bg-[#0f172a] border border-slate-300 dark:border-slate-600 text-xs rounded-lg p-1.5 focus:ring-rose-500 dark:text-white">
                </div>
                @error('discount') <span class="text-rose-500 text-[10px] mt-1">{{ $message }}</span> @enderror
            </div>
            @endif

            <div class="space-y-3 text-sm mb-5">
                <div class="flex justify-between text-slate-600 dark:text-slate-400">
                    <span>Subtotal</span>
                    <span class="font-bold text-slate-900 dark:text-white">Rp {{ number_format($this->subtotal, 0, ',', '.') }}</span>
                </div>
                
                @if($this->calculated_discount > 0)
                <div class="flex justify-between text-emerald-600 dark:text-emerald-400">
                    <span>Diskon</span>
                    <span class="font-bold">- Rp {{ number_format($this->calculated_discount, 0, ',', '.') }}</span>
                </div>
                @endif
                
                @if($this->service_charge_rate > 0)
                <div class="flex justify-between text-slate-600 dark:text-slate-400">
                    <span>SC ({{ $this->service_charge_rate }}%)</span>
                    <span class="font-bold text-slate-900 dark:text-white">Rp {{ number_format($this->service_charge_amount, 0, ',', '.') }}</span>
                </div>
                @endif
                
                @if($this->tax_rate > 0)
                <div class="flex justify-between text-slate-600 dark:text-slate-400">
                    <span>Pajak PB1 ({{ $this->tax_rate }}%)</span>
                    <span class="font-bold text-slate-900 dark:text-white">Rp {{ number_format($this->tax_amount, 0, ',', '.') }}</span>
                </div>
                @endif
                
                <div class="flex justify-between text-base font-black border-t border-slate-200 dark:border-slate-700 pt-3 mt-3">
                    <span class="text-slate-900 dark:text-white">Total</span>
                    <span class="text-rose-600">Rp {{ number_format($this->total, 0, ',', '.') }}</span>
                </div>
            </div>

            <!-- Action Buttons Row -->
            <div class="grid grid-cols-3 gap-2">
                <button wire:click="clearCart" wire:confirm="Hapus seluruh pesanan?" class="bg-slate-100 dark:bg-[#1e293b] border border-slate-300 dark:border-[#334155] hover:bg-slate-200 dark:hover:bg-[#334155] text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white text-xs font-bold py-3 rounded-xl transition">
                    Reset
                </button>
                <button class="bg-amber-100 dark:bg-[#2a2d26] border border-amber-300 dark:border-[#4d523b] hover:bg-amber-200 dark:hover:bg-yellow-900/40 text-amber-700 dark:text-yellow-500 text-xs font-bold py-3 rounded-xl transition cursor-not-allowed" title="Fitur Hold belum aktif">
                    Hold
                </button>
                <button 
                    wire:click="proceedToCheckout"
                    @if(count($cart) == 0) disabled @endif
                    class="bg-rose-600 disabled:bg-rose-300 dark:disabled:bg-rose-900/50 disabled:text-rose-100 dark:disabled:text-rose-400/50 hover:bg-rose-700 text-white text-xs font-bold py-3 rounded-xl transition shadow-md"
                >
                    Checkout
                </button>
            </div>
        </div>
    </div>

    <!-- Checkout Modal simulation Dark/Light Theme -->
    @if($isCheckoutModalOpen)
    <div class="modal-overlay">
        <div class="modal-backdrop pointer-events-auto" wire:click="$set('isCheckoutModalOpen', false)"></div>
        <div class="modal-content max-w-lg bg-white dark:bg-[#1e293b] rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-700 animate-fadeIn z-50">
                <form wire:submit="processPayment">
                    @error('checkout')
                        <div class="bg-red-50 dark:bg-red-500/20 p-4 border-b border-red-200 dark:border-red-500/50 text-red-600 dark:text-red-200 text-sm font-bold text-center">
                            {{ $message }}
                        </div>
                    @enderror

                    <div class="bg-slate-50 dark:bg-[#0f172a] px-6 py-4 flex justify-between items-center border-b border-slate-200 dark:border-slate-700 rounded-t-2xl">
                        <h3 class="text-xl font-bold text-slate-900 dark:text-white">Proses Pembayaran</h3>
                        <div class="text-rose-600 text-2xl font-black">
                            Rp {{ number_format($this->total, 0, ',', '.') }}
                        </div>
                    </div>

                    <div class="p-6 space-y-6">
                        <div>
                            <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-2">Metode Pembayaran</label>
                            <div class="grid grid-cols-2 gap-3">
                                <label class="border rounded-xl p-3 flex items-center cursor-pointer transition {{ $payment_method == 'cash' ? 'border-rose-500 bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-white' : 'border-slate-200 dark:border-slate-600 hover:bg-slate-50 dark:hover:bg-slate-700/50 text-slate-700 dark:text-slate-200' }}">
                                    <input type="radio" wire:model.live="payment_method" value="cash" class="sr-only">
                                    <span class="font-bold">Tunai Cash</span>
                                </label>
                                <label class="border rounded-xl p-3 flex items-center cursor-pointer transition {{ $payment_method == 'qris' ? 'border-rose-500 bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-white' : 'border-slate-200 dark:border-slate-600 hover:bg-slate-50 dark:hover:bg-slate-700/50 text-slate-700 dark:text-slate-200' }}">
                                    <input type="radio" wire:model.live="payment_method" value="qris" class="sr-only">
                                    <span class="font-bold">QRIS</span>
                                </label>
                            </div>
                        </div>

                        @if($payment_method === 'cash')
                        <div>
                            <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-2">Uang Diterima dari Pelanggan</label>
                            <div class="relative mt-1">
                                <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-slate-500 dark:text-slate-400 font-bold">Rp</span>
                                <input type="number" wire:model.live="amount_paid" class="block w-full rounded-xl border-slate-300 dark:border-slate-600 bg-white dark:bg-[#0f172a] pl-12 pr-4 text-xl font-bold text-slate-900 dark:text-white focus:border-rose-500 focus:ring-rose-500 py-3" placeholder="0">
                            </div>
                            @error('amount_paid') <span class="text-red-500 dark:text-red-400 text-xs font-medium mt-1 block">{{ $message }}</span> @enderror
                            
                            @if($amount_paid && $amount_paid >= $this->total)
                            <div class="mt-4 bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 p-4 rounded-xl border border-emerald-200 dark:border-emerald-500/30 flex justify-between items-center">
                                <span class="font-bold">Total Kembalian:</span>
                                <span class="font-black text-2xl">Rp {{ number_format($amount_paid - $this->total, 0, ',', '.') }}</span>
                            </div>
                            @endif
                        </div>
                        @else
                        <div class="bg-rose-50 dark:bg-rose-500/10 p-4 rounded-xl border border-rose-200 dark:border-rose-500/30 text-rose-600 dark:text-rose-300 font-medium text-sm text-center">
                            Pindai QRIS senilai <strong>Rp {{ number_format($this->total, 0, ',', '.') }}</strong>
                        </div>
                        @endif
                    </div>
                    
                    <div class="bg-slate-50 dark:bg-[#0f172a] px-6 py-4 flex gap-3 flex-row-reverse border-t border-slate-200 dark:border-slate-700 rounded-b-2xl">
                        <button type="submit" class="flex-1 inline-flex justify-center rounded-xl px-4 py-3 bg-rose-600 text-base font-bold text-white hover:bg-rose-700 transition shadow-sm">
                            Konfirmasi Pembayaran
                        </button>
                        <button type="button" wire:click="$set('isCheckoutModalOpen', false)" class="inline-flex justify-center rounded-xl border border-slate-300 dark:border-slate-600 px-4 py-3 bg-white dark:bg-[#1e293b] text-base font-medium text-slate-700 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white hover:bg-slate-50 dark:hover:bg-slate-700 transition">
                            Tutup
                        </button>
                    </div>
                </form>
        </div>
    </div>
    @endif

    <!-- Script for Auto-Print Receipt via IFrame -->
    @script
    <script>
        $wire.on('transaction-completed', (event) => {
            const orderId = event[0]?.orderId || event.orderId;
            if (!orderId) return;
            const printUrl = `/receipt/${orderId}`;
            
            let printFrame = document.createElement('iframe');
            printFrame.style.display = 'none';
            printFrame.src = printUrl;
            document.body.appendChild(printFrame);
            
            setTimeout(() => { document.body.removeChild(printFrame); }, 5000);
        });
    </script>
    @endscript
</div>

