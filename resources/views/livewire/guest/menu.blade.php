<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use App\Models\Outlet;
use App\Models\Table;
use App\Models\Product;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

new #[Layout('components.layouts.guest-order')] class extends Component {
    
    public $outlet_id;
    public $table_id;
    public $outlet;
    public $tableRecord;

    // Steps: 'welcome', 'menu', 'checkout', 'success'
    public $step = 'welcome';
    
    // Guest Info
    public $guest_name = '';
    public $guest_phone = '';

    // Menu state
    public $category_id = null;
    public $search = '';
    
    // Cart
    public $cart = [];
    public $orderNumber = '';

    public function mount($outlet_id, $table_id = null)
    {
        $this->outlet_id = $outlet_id;
        $this->table_id = $table_id;
        
        $this->outlet = Outlet::findOrFail($outlet_id);
        if ($table_id) {
            $this->tableRecord = Table::find($table_id);
        }

        // Check if session has active guest details
        if (Session::has('guest_name')) {
            $this->guest_name = Session::get('guest_name');
            $this->guest_phone = Session::get('guest_phone');
            $this->step = 'menu';
        }

        if (Session::has('cart_'.$outlet_id)) {
            $this->cart = Session::get('cart_'.$outlet_id, []);
        }
    }

    public function startOrder()
    {
        $this->validate([
            'guest_name' => 'required|string|max:100',
            'guest_phone' => 'nullable|string|max:20',
        ]);

        Session::put('guest_name', $this->guest_name);
        Session::put('guest_phone', $this->guest_phone);
        $this->step = 'menu';
    }

    public function with()
    {
        // Fetch Categories
        $categories = Category::where('outlet_id', $this->outlet_id)->where('is_active', true)->orderBy('sort_order')->get();

        // Fetch Products based on selected category & search
        $productsQuery = Product::where('outlet_id', $this->outlet_id)->where('is_active', true);
        if ($this->category_id) {
            $productsQuery->where('category_id', $this->category_id);
        }
        if ($this->search) {
            $productsQuery->where('name', 'like', '%'.$this->search.'%');
        }
        $products = $productsQuery->orderBy('sort_order')->get();

        return [
            'categories' => $categories,
            'products' => $products,
        ];
    }

    public function setCategory($id)
    {
        $this->category_id = $id;
    }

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
                'quantity' => 1,
            ];
        }
        
        Session::put('cart_'.$this->outlet_id, $this->cart);
    }

    public function updateQty($index, $change)
    {
        $this->cart[$index]['quantity'] += $change;
        if ($this->cart[$index]['quantity'] <= 0) {
            unset($this->cart[$index]);
            $this->cart = array_values($this->cart);
        }
        Session::put('cart_'.$this->outlet_id, $this->cart);
    }

    public function getSubtotalProperty()
    {
        return collect($this->cart)->sum(fn($i) => $i['price'] * $i['quantity']);
    }

    public function getTotalProperty()
    {
        $sub = $this->subtotal;
        $tax = ($sub * $this->outlet->tax_rate) / 100;
        $sc = ($sub * $this->outlet->service_charge_rate) / 100;
        return $sub + $tax + $sc;
    }

    public function viewCart()
    {
        if(count($this->cart) == 0) return;
        $this->step = 'checkout';
    }

    public function submitOrder()
    {
        if (empty($this->cart)) return;

        DB::beginTransaction();
        try {
            $sub = $this->subtotal;
            $tax = ($sub * $this->outlet->tax_rate) / 100;
            $sc = ($sub * $this->outlet->service_charge_rate) / 100;
            $tot = $sub + $tax + $sc;

            $this->orderNumber = 'SORD-' . date('Ymd') . '-' . strtoupper(Str::random(4));

            $order = Order::create([
                'outlet_id' => $this->outlet_id,
                'order_number' => $this->orderNumber,
                'table_id' => $this->table_id,
                'cashier_id' => null,
                'order_type' => 'self_order',
                'status' => 'pending',
                'subtotal' => $sub,
                'tax_amount' => $tax,
                'service_charge' => $sc,
                'total' => $tot,
                'payment_status' => 'unpaid',
                'notes' => 'Customer: ' . $this->guest_name . ' (' . $this->guest_phone . ')',
            ]);

            foreach ($this->cart as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item['product_id'],
                    'product_name' => $item['name'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['price'],
                    'subtotal' => $item['price'] * $item['quantity'],
                ]);
            }

            DB::commit();

            // Clear Cart
            $this->cart = [];
            Session::forget('cart_'.$this->outlet_id);
            
            $this->step = 'success';
        } catch (\Exception $e) {
            DB::rollBack();
            // Handle error (maybe dispatch event or add error variable)
        }
    }
}; ?>

<div class="min-h-[100dvh] flex flex-col bg-slate-50 dark:bg-[#0f172a] relative transition-colors duration-300">

    @if($step == 'welcome')
    <!-- GUEST WELCOME SCREEN -->
    <div class="flex-1 flex flex-col justify-center items-center p-8 text-center">
        <div class="w-24 h-24 bg-white dark:bg-[#1e293b] rounded-full shadow-lg flex items-center justify-center mb-6 border border-rose-100 dark:border-rose-900 overflow-hidden">
             @if($outlet->logo)
                 <img src="{{ asset('storage/' . $outlet->logo) }}" alt="Logo" class="w-full h-full object-cover">
             @else
                 <div class="font-black text-3xl text-rose-600">{{ substr($outlet->name, 0, 1) }}</div>
             @endif
        </div>
        <h1 class="text-2xl font-black text-slate-900 dark:text-white mb-2">Selamat Datang!</h1>
        <p class="text-slate-500 dark:text-slate-400 mb-2">Silakan isi data Anda sebelum memesan di <br><strong class="text-rose-600">{{ $outlet->name }}</strong>.</p>
        @if($tableRecord)
            <div class="inline-block bg-rose-50 border border-rose-200 text-rose-700 px-4 py-1.5 rounded-full font-bold text-sm mb-8 shadow-sm">
                Meja: {{ $tableRecord->number }} ({{ $tableRecord->section }})
            </div>
        @else
            <div class="mb-8"></div>
        @endif

        <form wire:submit.prevent="startOrder" class="w-full space-y-4 text-left">
            <div>
                <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Nama Pemesan</label>
                <input type="text" wire:model="guest_name" class="w-full border-slate-300 dark:border-[#334155] bg-white dark:bg-[#1e293b] text-slate-900 dark:text-white p-3 rounded-xl focus:ring-rose-500 focus:border-rose-500 shadow-sm" placeholder="Contoh: Budi">
                @error('guest_name') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
            </div>
            <div>
                <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">WhatsApp <span class="text-xs font-normal text-slate-400">(Opsional)</span></label>
                <input type="tel" wire:model="guest_phone" class="w-full border-slate-300 dark:border-[#334155] bg-white dark:bg-[#1e293b] text-slate-900 dark:text-white p-3 rounded-xl focus:ring-rose-500 focus:border-rose-500 shadow-sm" placeholder="Contoh: 0812...">
                @error('guest_phone') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
            </div>
            
            <button type="submit" class="w-full bg-rose-600 text-white font-bold py-4 rounded-xl hover:bg-rose-700 transition shadow-md mt-6">
                Lanjut Pilih Menu
            </button>
        </form>
    </div>

    @elseif($step == 'menu')
    <!-- MENU SELECTION SCREEN -->
    <!-- Header -->
    <header class="bg-white dark:bg-[#1e293b] px-4 pt-6 pb-4 shadow-sm z-10 sticky top-0 border-b border-slate-200 dark:border-[#334155] transition-colors duration-300">
        <div class="flex justify-between items-center mb-4">
            <div>
                <h1 class="font-black text-xl text-slate-900 dark:text-white tracking-tight">{{ $outlet->name }}</h1>
                <p class="text-xs font-bold text-rose-600">Hai, {{ $guest_name }} • @if($tableRecord) Meja {{ $tableRecord->number }} @else Takeaway @endif</p>
            </div>
            <div class="w-10 h-10 rounded-full bg-slate-100 dark:bg-[#0f172a] flex items-center justify-center text-slate-500 dark:text-slate-400 border border-slate-200 dark:border-[#334155] cursor-pointer" wire:click="$set('step', 'welcome')">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
            </div>
        </div>

        <!-- Search & Categories horizontally inside header -->
        <input wire:model.live.debounce.300ms="search" type="search" placeholder="Cari menu favoritmu..." class="w-full bg-slate-50 dark:bg-[#0f172a] border-slate-200 dark:border-[#334155] text-slate-900 dark:text-white focus:border-rose-500 focus:ring-1 focus:ring-rose-500 rounded-xl py-2 px-4 shadow-sm text-sm mb-3">
        
        <div class="flex overflow-x-auto scrollbar-hide gap-2 pb-1">
            <button wire:click="setCategory(null)" class="whitespace-nowrap px-4 py-1.5 rounded-full text-xs font-bold transition-all {{ $category_id === null ? 'bg-rose-600 text-white shadow-md' : 'bg-slate-100 dark:bg-[#334155] text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-600' }}">Semua</button>
            @foreach($categories as $cat)
                <button wire:click="setCategory({{ $cat->id }})" class="whitespace-nowrap px-4 py-1.5 rounded-full text-xs font-bold transition-all {{ $category_id === $cat->id ? 'bg-rose-600 text-white shadow-md' : 'bg-slate-100 dark:bg-[#334155] text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-600' }}">{{ $cat->name }}</button>
            @endforeach
        </div>
    </header>

    <!-- Product List (1 Column Layout optimized for Mobile) -->
    <main class="flex-1 overflow-y-auto px-4 pt-4 pb-24 space-y-3">
        @forelse($products as $prod)
            <div class="bg-white dark:bg-[#1e293b] p-3 rounded-2xl shadow-sm border border-slate-200 dark:border-[#334155] flex justify-between items-center gap-3 active:scale-[0.98] transition-transform">
                <!-- If image exists, it goes here. Placeholder for now -->
                <div class="w-20 h-20 bg-slate-100 dark:bg-[#0f172a] rounded-xl flex items-center justify-center shrink-0 border border-slate-200 dark:border-[#334155] overflow-hidden">
                    @if($prod->image)
                        <img src="{{ asset('storage/' . $prod->image) }}" class="w-full h-full object-cover">
                    @else
                        <svg class="w-8 h-8 text-slate-300 dark:text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                    @endif
                </div>
                <div class="flex-1 min-w-0 py-1">
                    <h3 class="font-bold text-slate-900 dark:text-white text-sm mb-1 leading-snug truncate" title="{{ $prod->name }}">{{ $prod->name }}</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mb-2 truncate">{{ $prod->category->name ?? '' }}</p>
                    <div class="font-black text-rose-600 text-sm">Rp {{ number_format($prod->base_price, 0, ',', '.') }}</div>
                </div>
                <!-- Add Button -->
                <div class="shrink-0 flex items-center h-full">
                    @php
                        $cartQty = 0;
                        $cartIndex = -1;
                        foreach($cart as $idx => $item) {
                            if($item['product_id'] == $prod->id) {
                                $cartQty = $item['quantity'];
                                $cartIndex = $idx;
                                break;
                            }
                        }
                    @endphp

                    @if($cartQty > 0)
                        <div class="flex items-center gap-1 bg-white dark:bg-[#1e293b] rounded-full border border-slate-200 dark:border-[#334155] p-1 shadow-sm">
                            <button wire:click="updateQty({{ $cartIndex }}, -1)" class="w-8 h-8 flex items-center justify-center rounded-full bg-slate-100 dark:bg-[#0f172a] hover:bg-slate-200 dark:hover:bg-[#334155] text-slate-600 dark:text-slate-300 transition">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M20 12H4"></path></svg>
                            </button>
                            <span class="w-6 text-center text-sm font-bold text-slate-900 dark:text-white">{{ $cartQty }}</span>
                            <button wire:click="updateQty({{ $cartIndex }}, 1)" class="w-8 h-8 flex items-center justify-center rounded-full bg-rose-50 dark:bg-rose-900/30 hover:bg-rose-100 dark:hover:bg-rose-900/50 text-rose-600 transition">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M12 4v16m8-8H4"></path></svg>
                            </button>
                        </div>
                    @else
                        <button wire:click="addToCart({{ $prod->id }})" class="bg-rose-50 dark:bg-rose-900/30 text-rose-600 hover:bg-rose-100 dark:hover:bg-rose-900/50 border border-rose-200 dark:border-rose-800 font-bold px-4 py-2 rounded-full text-xs shadow-sm transition-colors mx-1">
                            Tambah
                        </button>
                    @endif
                </div>
            </div>
        @empty
            <div class="text-center text-slate-400 py-10">
                <p>Menu tidak ditemukan.</p>
            </div>
        @endforelse
    </main>

    <!-- Sticky Cart Footer -->
    @if(count($cart) > 0)
    <div class="fixed bottom-0 w-full max-w-md bg-white dark:bg-[#1e293b] border-t border-slate-200 dark:border-[#334155] p-4 shadow-[0_-4px_10px_rgba(0,0,0,0.05)] pb-safe-bottom z-50 transition-colors duration-300">
        <button wire:click="viewCart" class="w-full bg-rose-600 text-white rounded-2xl p-4 flex justify-between items-center shadow-lg hover:bg-rose-700 transition transform hover:scale-[1.02]">
            <div class="flex items-center gap-3">
                <div class="bg-rose-700 w-8 h-8 rounded-full flex items-center justify-center font-black text-sm">
                    {{ collect($cart)->sum('quantity') }}
                </div>
                <div class="font-bold text-left">
                    <div class="text-xs text-rose-200 uppercase tracking-wide">Estimasi Total</div>
                    <div class="text-lg">Rp {{ number_format($this->total, 0, ',', '.') }}</div>
                </div>
            </div>
            <div class="flex items-center gap-1 font-bold text-sm">
                Lihat Pesanan
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
            </div>
        </button>
    </div>
    @endif

    @elseif($step == 'checkout')
    <!-- CHECKOUT CART SCREEN -->
    <header class="bg-white dark:bg-[#1e293b] px-4 py-4 shadow-sm z-10 sticky top-0 border-b border-slate-200 dark:border-[#334155] flex items-center gap-3 transition-colors duration-300">
        <button wire:click="$set('step', 'menu')" class="w-10 h-10 rounded-full bg-slate-100 dark:bg-[#0f172a] flex items-center justify-center text-slate-900 dark:text-white border border-slate-200 dark:border-[#334155] cursor-pointer">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
        </button>
        <h1 class="font-bold text-lg text-slate-900 dark:text-white">Rincian Pesanan</h1>
    </header>

    <main class="flex-1 overflow-y-auto bg-slate-50 dark:bg-[#0f172a] p-4 pb-32">
        <div class="bg-white dark:bg-[#1e293b] rounded-2xl shadow-sm border border-slate-200 dark:border-[#334155] overflow-hidden mb-6">
            <h2 class="font-black text-sm text-slate-500 uppercase tracking-wider p-4 border-b border-slate-100 dark:border-slate-800">Daftar Item</h2>
            <ul class="divide-y divide-slate-100 dark:divide-slate-800">
                @foreach($cart as $index => $item)
                    <li class="p-4 flex flex-col gap-3">
                        <div class="flex justify-between items-start">
                            <span class="font-bold text-slate-900 dark:text-white">{{ $item['name'] }}</span>
                            <span class="font-black text-slate-900 dark:text-white">Rp {{ number_format($item['price'] * $item['quantity'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between items-center text-sm text-slate-500">
                            <span>Rp {{ number_format($item['price'], 0, ',', '.') }} / porsi</span>
                            <div class="flex items-center gap-2 bg-white dark:bg-[#1e293b] rounded-full border border-slate-200 dark:border-[#334155] p-1 shadow-sm">
                                <button wire:click="updateQty({{ $index }}, -1)" class="w-7 h-7 flex items-center justify-center rounded-full bg-slate-100 dark:bg-[#0f172a] text-slate-600 dark:text-slate-400">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M20 12H4"></path></svg>
                                </button>
                                <span class="w-5 text-center text-sm font-bold text-slate-900 dark:text-white">{{ $item['quantity'] }}</span>
                                <button wire:click="updateQty({{ $index }}, 1)" class="w-7 h-7 flex items-center justify-center rounded-full bg-rose-50 dark:bg-rose-900/30 text-rose-600">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M12 4v16m8-8H4"></path></svg>
                                </button>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="bg-white dark:bg-[#1e293b] rounded-2xl shadow-sm border border-slate-200 dark:border-[#334155] p-5 space-y-3 mb-4">
            <h2 class="font-black text-sm text-slate-500 uppercase tracking-wider mb-2">Ringkasan Pembayaran</h2>
            <div class="flex justify-between text-slate-600 dark:text-slate-400 text-sm">
                <span>Subtotal</span>
                <span class="font-bold text-slate-900 dark:text-white">Rp {{ number_format($this->subtotal, 0, ',', '.') }}</span>
            </div>
            @if($outlet->service_charge_rate > 0)
            <div class="flex justify-between text-slate-600 dark:text-slate-400 text-sm">
                <span>SC ({{ $outlet->service_charge_rate }}%)</span>
                <span class="font-bold text-slate-900 dark:text-white">Rp {{ number_format(($this->subtotal * $outlet->service_charge_rate) / 100, 0, ',', '.') }}</span>
            </div>
            @endif
            @if($outlet->tax_rate > 0)
            <div class="flex justify-between text-slate-600 dark:text-slate-400 text-sm">
                <span>Pajak PB1 ({{ $outlet->tax_rate }}%)</span>
                <span class="font-bold text-slate-900 dark:text-white">Rp {{ number_format(($this->subtotal * $outlet->tax_rate) / 100, 0, ',', '.') }}</span>
            </div>
            @endif
            <div class="flex justify-between text-lg font-black text-slate-900 dark:text-white border-t border-slate-200 dark:border-[#334155] pt-3 mt-1">
                <span>Total Bayar</span>
                <span class="text-rose-600">Rp {{ number_format($this->total, 0, ',', '.') }}</span>
            </div>
        </div>
        
        <div class="bg-amber-50 dark:bg-amber-900/20 text-amber-800 dark:text-amber-200 text-sm p-4 rounded-xl border border-amber-200 dark:border-amber-800">
            <strong>Perhatian:</strong> Pembayaran dilakukan langsung ke Kasir setelah Anda menekan tombol di bawah.
        </div>
    </main>

    <div class="fixed bottom-0 w-full max-w-md bg-white dark:bg-[#1e293b] border-t border-slate-200 dark:border-[#334155] p-4 pb-safe-bottom z-50">
        <button wire:click="submitOrder" wire:confirm="Pesanan akan diteruskan ke Dapur dan Kasir. Lanjutkan?" class="w-full bg-rose-600 text-white rounded-xl py-4 font-black shadow-lg hover:bg-rose-700 transition">
            Kirim Pesanan Sekarang
        </button>
    </div>

    @elseif($step == 'success')
    <!-- SUCCESS SCREEN -->
    <div class="flex-1 flex flex-col justify-center items-center p-8 text-center bg-slate-50 dark:bg-[#1e293b]">
        <div class="w-24 h-24 bg-emerald-50 dark:bg-emerald-900/30 rounded-full shadow-inner flex items-center justify-center mb-6 text-emerald-500 outline outline-4 outline-emerald-100 dark:outline-emerald-900/30 outline-offset-4">
            <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="4" d="M5 13l4 4L19 7"></path></svg>
        </div>
        <h1 class="text-2xl font-black text-slate-900 dark:text-white mb-2">Pesanan Diterima!</h1>
        <p class="text-slate-500 dark:text-slate-400 mb-6 leading-relaxed">Terima kasih Kak <strong>{{ $guest_name }}</strong>!<br>Pesanan Anda akan segera disiapkan.</p>
        
        <div class="bg-white dark:bg-[#0f172a] border border-slate-200 dark:border-[#334155] w-full p-4 rounded-2xl mb-8 shadow-sm">
            <p class="text-xs text-slate-500 dark:text-slate-400 font-bold uppercase mb-1">Nomor Pesanan</p>
            <p class="font-black text-xl text-slate-900 dark:text-white tracking-wider">{{ $orderNumber }}</p>
            <p class="text-xs text-slate-400 mt-2">Silakan siapkan pembayaran saat ke Kasir.</p>
        </div>

        <button wire:click="$set('step', 'menu')" class="bg-slate-200 dark:bg-slate-800 hover:bg-slate-300 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-200 font-bold py-3 px-8 rounded-xl shadow-sm transition">
            Pesan Lagi
        </button>
    </div>
    @endif

</div>

