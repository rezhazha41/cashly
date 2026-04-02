<?php

use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::get('/', function () {
    return redirect('/login');
});

Route::middleware('guest')->group(function () {
    Volt::route('/login', 'auth.login')->name('login');
});

// Guest QR Menu Route (no auth needed)
Volt::route('/menu/{outlet_id}/{table_id?}', 'guest.menu')->name('guest.menu');

Route::middleware(['auth'])->group(function () {
    // Setup wizard (no outlet check needed)
    Volt::route('/setup', 'setup.index')->name('setup.index');

    Route::post('/logout', function () {
        Illuminate\Support\Facades\Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();
        return redirect('/login');
    })->name('logout');
});

// All admin routes that require outlet to be set up
Route::middleware(['auth', \App\Http\Middleware\EnsureOutletSetup::class])->group(function () {
    Volt::route('/dashboard', 'dashboard')->name('dashboard');
    Volt::route('/outlets', 'outlets.index')->name('outlets.index');
    Volt::route('/pos', 'pos.index')->name('pos.index');
    Volt::route('/tables', 'tables.index')->name('tables.index');
    Volt::route('/categories', 'categories.index')->name('categories.index');
    Volt::route('/products', 'products.index')->name('products.index');
    Volt::route('/products/{product_id}/recipe', 'products.recipe')->name('products.recipe');
    Volt::route('/ingredients', 'ingredients.index')->name('ingredients.index');
    Volt::route('/transactions', 'transactions.index')->name('transactions.index');
    Volt::route('/users', 'users.index')->name('users.index');
    Volt::route('/suppliers', 'suppliers.index')->name('suppliers.index');
    Volt::route('/expenses', 'expenses.index')->name('expenses.index');
    Volt::route('/members', 'members.index')->name('members.index');
    Volt::route('/members/regions', 'members.regions')->name('members.regions');
    
    // Receipt Print Route
    Route::get('/receipt/{order_id}', function ($order_id) {
        $order = \App\Models\Order::with(['items', 'outlet', 'payments'])->findOrFail($order_id);
        return view('receipt', compact('order'));
    })->name('receipt.print');
});
