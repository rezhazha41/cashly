<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Outlet;
use App\Models\User;
use App\Models\Supplier;
use App\Models\ExpenseCategory;
use App\Models\OperationalExpense;
use App\Models\Ingredient;
use App\Models\Category;
use App\Models\Product;
use App\Models\Table;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;

class DummyDataSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Create Outlet
        $outlet = Outlet::firstOrCreate(['name' => 'Cashly Coffee Main'], [
            'address' => 'Jl. Merdeka No. 12, Jakarta Selatan',
            'phone' => '021-55512345',
            'tax_rate' => 10,
            'service_charge_rate' => 5,
            'receipt_header' => "Cashly Coffee\nJl. Merdeka No. 12\nJakarta Selatan",
            'receipt_footer' => 'Terima kasih atas kunjungan Anda! ☕',
            'is_active' => true,
        ]);

        // Assign admin to outlet
        $admin = User::where('email', 'admin@cashly.com')->first();
        if ($admin && !$admin->outlet_id) {
            $admin->outlet_id = $outlet->id;
            $admin->save();
        }

        // 2. Create additional users
        $users = [
            ['name' => 'Rina Kasir', 'email' => 'rina@cashly.com', 'password' => bcrypt('password'), 'phone' => '081234500001', 'outlet_id' => $outlet->id, 'is_active' => true],
            ['name' => 'Budi Manager', 'email' => 'budi@cashly.com', 'password' => bcrypt('password'), 'phone' => '081234500002', 'outlet_id' => $outlet->id, 'is_active' => true],
            ['name' => 'Sari Dapur', 'email' => 'sari@cashly.com', 'password' => bcrypt('password'), 'phone' => '081234500003', 'outlet_id' => $outlet->id, 'is_active' => true],
        ];
        foreach ($users as $u) {
            $user = User::firstOrCreate(['email' => $u['email']], $u);
            if ($user->wasRecentlyCreated) {
                $role = match($u['email']) {
                    'rina@cashly.com' => 'cashier',
                    'budi@cashly.com' => 'manager',
                    'sari@cashly.com' => 'kitchen',
                };
                $user->assignRole($role);
            }
        }

        // 3. Tables
        $tables = [
            ['number' => 'A1', 'section' => 'Indoor', 'capacity' => 4],
            ['number' => 'A2', 'section' => 'Indoor', 'capacity' => 4],
            ['number' => 'A3', 'section' => 'Indoor', 'capacity' => 2],
            ['number' => 'B1', 'section' => 'Outdoor', 'capacity' => 6],
            ['number' => 'B2', 'section' => 'Outdoor', 'capacity' => 4],
            ['number' => 'VIP1', 'section' => 'VIP Room', 'capacity' => 8],
        ];
        foreach ($tables as $t) {
            Table::firstOrCreate([
                'outlet_id' => $outlet->id,
                'number' => $t['number'],
            ], array_merge($t, ['outlet_id' => $outlet->id, 'status' => 'available', 'is_active' => true]));
        }

        // 4. Categories
        $categories = [
            ['name' => 'Kopi', 'slug' => 'kopi', 'sort_order' => 1],
            ['name' => 'Non-Kopi', 'slug' => 'non-kopi', 'sort_order' => 2],
            ['name' => 'Makanan Ringan', 'slug' => 'makanan-ringan', 'sort_order' => 3],
            ['name' => 'Makanan Berat', 'slug' => 'makanan-berat', 'sort_order' => 4],
            ['name' => 'Dessert', 'slug' => 'dessert', 'sort_order' => 5],
        ];
        foreach ($categories as $c) {
            Category::firstOrCreate([
                'outlet_id' => $outlet->id,
                'slug' => $c['slug'],
            ], array_merge($c, ['outlet_id' => $outlet->id, 'is_active' => true]));
        }

        $catKopi = Category::where('slug', 'kopi')->where('outlet_id', $outlet->id)->first();
        $catNonKopi = Category::where('slug', 'non-kopi')->where('outlet_id', $outlet->id)->first();
        $catMakRingan = Category::where('slug', 'makanan-ringan')->where('outlet_id', $outlet->id)->first();
        $catMakBerat = Category::where('slug', 'makanan-berat')->where('outlet_id', $outlet->id)->first();
        $catDessert = Category::where('slug', 'dessert')->where('outlet_id', $outlet->id)->first();

        // 5. Products
        $products = [
            ['name' => 'Espresso', 'slug' => 'espresso', 'category_id' => $catKopi->id, 'base_price' => 18000, 'cost_price' => 5000],
            ['name' => 'Americano', 'slug' => 'americano', 'category_id' => $catKopi->id, 'base_price' => 22000, 'cost_price' => 5500],
            ['name' => 'Cappuccino', 'slug' => 'cappuccino', 'category_id' => $catKopi->id, 'base_price' => 28000, 'cost_price' => 7000],
            ['name' => 'Cafe Latte', 'slug' => 'cafe-latte', 'category_id' => $catKopi->id, 'base_price' => 28000, 'cost_price' => 7000],
            ['name' => 'Caramel Macchiato', 'slug' => 'caramel-macchiato', 'category_id' => $catKopi->id, 'base_price' => 35000, 'cost_price' => 9000],
            ['name' => 'Matcha Latte', 'slug' => 'matcha-latte', 'category_id' => $catNonKopi->id, 'base_price' => 30000, 'cost_price' => 8000],
            ['name' => 'Coklat Panas', 'slug' => 'coklat-panas', 'category_id' => $catNonKopi->id, 'base_price' => 25000, 'cost_price' => 6000],
            ['name' => 'Lemon Tea', 'slug' => 'lemon-tea', 'category_id' => $catNonKopi->id, 'base_price' => 18000, 'cost_price' => 4000],
            ['name' => 'Kentang Goreng', 'slug' => 'kentang-goreng', 'category_id' => $catMakRingan->id, 'base_price' => 25000, 'cost_price' => 8000],
            ['name' => 'Roti Bakar', 'slug' => 'roti-bakar', 'category_id' => $catMakRingan->id, 'base_price' => 22000, 'cost_price' => 7000],
            ['name' => 'Nasi Goreng', 'slug' => 'nasi-goreng', 'category_id' => $catMakBerat->id, 'base_price' => 35000, 'cost_price' => 12000],
            ['name' => 'Mie Goreng', 'slug' => 'mie-goreng', 'category_id' => $catMakBerat->id, 'base_price' => 30000, 'cost_price' => 10000],
            ['name' => 'Croissant', 'slug' => 'croissant', 'category_id' => $catDessert->id, 'base_price' => 28000, 'cost_price' => 9000],
            ['name' => 'Brownies', 'slug' => 'brownies', 'category_id' => $catDessert->id, 'base_price' => 25000, 'cost_price' => 8000],
        ];
        foreach ($products as $p) {
            Product::firstOrCreate([
                'outlet_id' => $outlet->id,
                'slug' => $p['slug'],
            ], array_merge($p, ['outlet_id' => $outlet->id, 'is_active' => true]));
        }

        // 6. Ingredients
        $ingredients = [
            ['name' => 'Biji Kopi Arabica', 'sku' => 'ING-001', 'unit' => 'Gram', 'cost_per_unit' => 0.15, 'current_stock' => 5000, 'reorder_level' => 1000],
            ['name' => 'Biji Kopi Robusta', 'sku' => 'ING-002', 'unit' => 'Gram', 'cost_per_unit' => 0.10, 'current_stock' => 3000, 'reorder_level' => 800],
            ['name' => 'Susu Full Cream', 'sku' => 'ING-003', 'unit' => 'ml', 'cost_per_unit' => 0.02, 'current_stock' => 10000, 'reorder_level' => 2000],
            ['name' => 'Gula Pasir', 'sku' => 'ING-004', 'unit' => 'Gram', 'cost_per_unit' => 0.015, 'current_stock' => 8000, 'reorder_level' => 2000],
            ['name' => 'Bubuk Matcha', 'sku' => 'ING-005', 'unit' => 'Gram', 'cost_per_unit' => 1.50, 'current_stock' => 500, 'reorder_level' => 200],
            ['name' => 'Coklat Bubuk', 'sku' => 'ING-006', 'unit' => 'Gram', 'cost_per_unit' => 0.30, 'current_stock' => 2000, 'reorder_level' => 500],
            ['name' => 'Sirup Caramel', 'sku' => 'ING-007', 'unit' => 'ml', 'cost_per_unit' => 0.10, 'current_stock' => 3000, 'reorder_level' => 500],
            ['name' => 'Tepung Terigu', 'sku' => 'ING-008', 'unit' => 'Gram', 'cost_per_unit' => 0.01, 'current_stock' => 10000, 'reorder_level' => 3000],
            ['name' => 'Kentang', 'sku' => 'ING-009', 'unit' => 'Gram', 'cost_per_unit' => 0.025, 'current_stock' => 5000, 'reorder_level' => 1500],
            ['name' => 'Minyak Goreng', 'sku' => 'ING-010', 'unit' => 'ml', 'cost_per_unit' => 0.02, 'current_stock' => 8000, 'reorder_level' => 2000],
        ];
        foreach ($ingredients as $ing) {
            Ingredient::firstOrCreate([
                'outlet_id' => $outlet->id,
                'sku' => $ing['sku'],
            ], array_merge($ing, ['outlet_id' => $outlet->id, 'is_active' => true]));
        }

        // 7. Suppliers
        $suppliers = [
            ['name' => 'PT Kopi Nusantara', 'contact_person' => 'Budi Santoso', 'phone' => '081234567001', 'email' => 'budi@kopinusantara.com', 'address' => 'Jl. Kopi No. 12, Bandung'],
            ['name' => 'CV Susu Segar', 'contact_person' => 'Dewi Lestari', 'phone' => '081234567002', 'email' => 'dewi@sususegar.com', 'address' => 'Jl. Peternakan No. 5, Bogor'],
            ['name' => 'UD Bahan Kue Makmur', 'contact_person' => 'Ahmad Yani', 'phone' => '081234567003', 'email' => 'ahmad@bahanmakmur.com', 'address' => 'Jl. Pasar No. 8, Tangerang'],
            ['name' => 'PT Siplah Foods', 'contact_person' => 'Lisa Chen', 'phone' => '081234567004', 'email' => 'lisa@siplahfoods.com', 'address' => 'Ruko Green Lake City, Jakarta Barat'],
        ];
        foreach ($suppliers as $s) {
            Supplier::firstOrCreate([
                'outlet_id' => $outlet->id,
                'name' => $s['name'],
            ], array_merge($s, ['outlet_id' => $outlet->id, 'is_active' => true]));
        }

        // 8. Expense Categories
        $expCats = ['Gaji Karyawan', 'Sewa Tempat', 'Listrik & Air', 'Internet', 'Transportasi', 'Marketing', 'Peralatan', 'Lainnya'];
        foreach ($expCats as $cat) {
            ExpenseCategory::firstOrCreate([
                'outlet_id' => $outlet->id,
                'name' => $cat,
            ], ['outlet_id' => $outlet->id, 'name' => $cat]);
        }

        // 9. Operational Expenses
        $expCategories = ExpenseCategory::where('outlet_id', $outlet->id)->get()->keyBy('name');
        $expensesData = [
            ['category' => 'Sewa Tempat', 'description' => 'Sewa ruko bulan April', 'amount' => 5000000, 'days_ago' => 1],
            ['category' => 'Listrik & Air', 'description' => 'Tagihan listrik Maret', 'amount' => 1200000, 'days_ago' => 3],
            ['category' => 'Internet', 'description' => 'WiFi bulanan April', 'amount' => 500000, 'days_ago' => 2],
            ['category' => 'Gaji Karyawan', 'description' => 'Gaji kasir Rina', 'amount' => 3500000, 'days_ago' => 0],
            ['category' => 'Gaji Karyawan', 'description' => 'Gaji dapur Sari', 'amount' => 3200000, 'days_ago' => 0],
            ['category' => 'Marketing', 'description' => 'Instagram Ads bulan April', 'amount' => 750000, 'days_ago' => 5],
            ['category' => 'Peralatan', 'description' => 'Beli gelas baru 2 lusin', 'amount' => 300000, 'days_ago' => 7],
            ['category' => 'Transportasi', 'description' => 'Bensin ambil bahan', 'amount' => 150000, 'days_ago' => 2],
        ];
        foreach ($expensesData as $e) {
            OperationalExpense::firstOrCreate([
                'outlet_id' => $outlet->id,
                'description' => $e['description'],
            ], [
                'outlet_id' => $outlet->id,
                'expense_category_id' => $expCategories[$e['category']]->id,
                'description' => $e['description'],
                'amount' => $e['amount'],
                'expense_date' => now()->subDays($e['days_ago'])->toDateString(),
                'recorded_by' => $admin->id,
            ]);
        }

        // 10. Sample Orders with payments
        $productModels = Product::where('outlet_id', $outlet->id)->get();
        $cashier = User::where('email', 'rina@cashly.com')->first();
        $tableA1 = Table::where('outlet_id', $outlet->id)->where('number', 'A1')->first();

        for ($i = 0; $i < 15; $i++) {
            $orderDate = now()->subDays(rand(0, 6))->subHours(rand(1, 12));
            $selectedProducts = $productModels->random(rand(1, 4));
            $subtotal = 0;
            $items = [];

            foreach ($selectedProducts as $prod) {
                $qty = rand(1, 3);
                $items[] = [
                    'product_id' => $prod->id,
                    'product_name' => $prod->name,
                    'quantity' => $qty,
                    'unit_price' => $prod->base_price,
                    'subtotal' => $prod->base_price * $qty,
                ];
                $subtotal += $prod->base_price * $qty;
            }

            $taxAmount = round($subtotal * 0.10);
            $serviceCharge = round($subtotal * 0.05);
            $total = $subtotal + $taxAmount + $serviceCharge;

            $order = Order::create([
                'outlet_id' => $outlet->id,
                'order_number' => 'ORD-' . now()->format('Ymd') . '-' . str_pad($i + 1, 4, '0', STR_PAD_LEFT),
                'table_id' => $tableA1?->id,
                'cashier_id' => $cashier?->id ?? $admin->id,
                'order_type' => collect(['dine_in', 'takeaway'])->random(),
                'status' => 'completed',
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'service_charge' => $serviceCharge,
                'total' => $total,
                'payment_status' => 'paid',
                'created_at' => $orderDate,
                'updated_at' => $orderDate,
            ]);

            foreach ($items as $item) {
                OrderItem::create(array_merge($item, ['order_id' => $order->id]));
            }

            Payment::create([
                'order_id' => $order->id,
                'payment_method' => collect(['cash', 'qris', 'transfer'])->random(),
                'amount' => $total,
                'change_amount' => 0,
                'status' => 'success',
            ]);
        }

        $this->command->info('✅ Dummy data seeded successfully!');
    }
}
