<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Cashly') }} - Admin Dashboard</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800,900&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // Dark mode init — runs before paint to prevent flash
        if (localStorage.getItem('cashly-theme') === 'dark' || (!localStorage.getItem('cashly-theme') && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>
</head>
<body class="h-full font-sans antialiased bg-slate-50 dark:bg-[#0f172a] text-slate-900 dark:text-slate-200 flex overflow-hidden">
    
    <!-- SIDEBAR -->
    <aside id="sidebar" class="w-64 flex-shrink-0 bg-white dark:bg-[#1e293b] border-r border-slate-200 dark:border-[#334155] flex flex-col h-screen hidden md:flex z-20">
        <!-- Logo -->
        <div class="h-16 flex items-center px-6 border-b border-slate-200 dark:border-[#334155]">
            <div class="flex items-center gap-2">
                <div class="bg-rose-500 rounded-lg p-1.5">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                </div>
                <span class="text-xl font-black tracking-tight text-slate-900 dark:text-white">Cashly<span class="text-rose-500">.</span></span>
            </div>
        </div>

        <div class="flex-1 overflow-y-auto overflow-x-hidden p-4 space-y-1 scrollbar-hide">
            <!-- POS Button -->
            <a href="{{ route('pos.index') }}" class="flex items-center gap-3 bg-gradient-to-r from-rose-600 to-pink-600 text-white px-4 py-3 rounded-xl font-bold transition mb-4 shadow-lg shadow-rose-500/20 hover:shadow-rose-500/30">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                Masuk Kasir
            </a>

            @php
                $navItems = [
                    ['section' => 'Menu Utama', 'items' => [
                        ['route' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z'],
                        ['route' => 'transactions.index', 'label' => 'Transaksi', 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01'],
                    ]],
                    ['section' => 'Produk & Menu', 'items' => [
                        ['route' => 'products.index', 'label' => 'Produk', 'icon' => 'M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z'],
                        ['route' => 'categories.index', 'label' => 'Kategori', 'icon' => 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10'],
                    ]],
                    ['section' => 'Inventaris', 'items' => [
                        ['route' => 'ingredients.index', 'label' => 'Bahan Baku', 'icon' => 'M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4'],
                        ['route' => 'suppliers.index', 'label' => 'Supplier', 'icon' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4'],
                    ]],
                    ['section' => 'Keuangan', 'items' => [
                        ['route' => 'expenses.index', 'label' => 'Pengeluaran', 'icon' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
                    ]],
                    ['section' => 'CRM & Pelanggan', 'items' => [
                        ['route' => 'members.index', 'label' => 'Data Member', 'icon' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z'],
                        ['route' => 'members.regions', 'label' => 'Wilayah Member', 'icon' => 'M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
                    ]],
                    ['section' => 'Pengaturan', 'items' => [
                        ['route' => 'tables.index', 'label' => 'Meja & QR Code', 'icon' => 'M4 6h16M4 10h16M4 14h16M4 18h16'],
                        ['route' => 'outlets.index', 'label' => 'Outlet', 'icon' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4'],
                        ['route' => 'users.index', 'label' => 'Manajemen User', 'icon' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z'],
                    ]],
                ];
            @endphp

            @foreach($navItems as $section)
                @foreach($section['items'] as $item)
                    @php $isActive = request()->routeIs($item['route'] . '*') || request()->routeIs($item['route']); @endphp
                    <a href="{{ route($item['route']) }}" class="flex items-center gap-3 px-4 py-2.5 rounded-lg transition text-sm font-medium {{ $isActive ? 'bg-rose-500/10 text-rose-600 dark:text-rose-400' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-700/50' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $item['icon'] }}"></path></svg>
                        {{ $item['label'] }}
                    </a>
                @endforeach
            @endforeach
        </div>

        <!-- Bottom: User + Logout -->
        <div class="p-4 border-t border-slate-200 dark:border-[#334155]">
            @auth
            <form method="POST" action="{{ route('logout') }}" class="hover:bg-slate-100 dark:hover:bg-slate-800 p-2.5 rounded-xl transition cursor-pointer" onclick="event.preventDefault(); this.closest('form').submit();">
                @csrf
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full bg-gradient-to-br from-rose-500 to-pink-600 text-white flex items-center justify-center font-bold text-sm">
                        {{ substr(auth()->user()->name, 0, 1) }}
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-bold text-slate-900 dark:text-white truncate">{{ auth()->user()->name }}</p>
                        <p class="text-[10px] text-slate-500 dark:text-slate-400">
                            {{ ucfirst(str_replace('-', ' ', auth()->user()->roles->first()?->name ?? 'User')) }} · Logout
                        </p>
                    </div>
                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                </div>
            </form>
            @endauth
        </div>
    </aside>

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden relative">
        <!-- Header -->
        <header class="h-16 flex items-center justify-between px-6 border-b border-slate-200 dark:border-[#334155] bg-white dark:bg-[#0f172a] shrink-0 z-30">
            <div class="flex items-center gap-4">
                <!-- Mobile menu toggle -->
                <button onclick="document.getElementById('sidebar').classList.toggle('hidden')" class="text-slate-400 hover:text-slate-900 dark:hover:text-white p-2 bg-slate-100 dark:bg-[#1e293b] rounded-lg border border-slate-200 dark:border-[#334155] transition md:hidden">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
                </button>
                <!-- Breadcrumb -->
                <div class="hidden md:flex items-center gap-2 text-sm">
                    <span class="text-slate-400">Cashly</span>
                    <svg class="w-3 h-3 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                    <span class="text-slate-900 dark:text-white font-medium">
                        @if(request()->routeIs('dashboard')) Dashboard
                        @elseif(request()->routeIs('transactions.*')) Transaksi
                        @elseif(request()->routeIs('products.*')) Produk
                        @elseif(request()->routeIs('categories.*')) Kategori
                        @elseif(request()->routeIs('ingredients.*')) Bahan Baku
                        @elseif(request()->routeIs('suppliers.*')) Supplier
                        @elseif(request()->routeIs('tables.*')) Meja & QR
                        @elseif(request()->routeIs('outlets.*')) Outlet
                        @elseif(request()->routeIs('users.*')) User
                        @elseif(request()->routeIs('expenses.*')) Pengeluaran
                        @else {{ config('app.name') }}
                        @endif
                    </span>
                </div>
            </div>
            
            <!-- Right: theme toggle + user -->
            <div class="flex items-center gap-3">
                <!-- Dark/Light Mode Toggle -->
                <button onclick="toggleTheme()" id="themeToggle" class="relative p-2 rounded-lg border border-slate-200 dark:border-[#334155] bg-slate-100 dark:bg-[#1e293b] text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition" title="Toggle Dark/Light Mode">
                    <!-- Sun icon (shown in dark mode) -->
                    <svg class="w-5 h-5 hidden dark:block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                    <!-- Moon icon (shown in light mode) -->
                    <svg class="w-5 h-5 block dark:hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path></svg>
                </button>

                <div class="h-6 w-px bg-slate-200 dark:bg-slate-700"></div>
                
                @auth
                <div class="flex items-center gap-2 pl-2 pr-3 py-1.5 rounded-full hover:bg-slate-100 dark:hover:bg-[#1e293b] transition cursor-pointer">
                    <div class="w-7 h-7 bg-gradient-to-br from-rose-500 to-pink-600 rounded-full flex items-center justify-center text-xs font-bold text-white shadow-sm">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </div>
                    <span class="text-sm font-medium text-slate-700 dark:text-slate-200 hidden sm:block">{{ auth()->user()->name }}</span>
                </div>
                @endauth
            </div>
        </header>
        
        <main class="flex-1 overflow-y-auto w-full @if(!request()->routeIs('pos.index')) p-6 @endif">
            {{ $slot }}
        </main>
    </div>

    <script>
    function toggleTheme() {
        const html = document.documentElement;
        if (html.classList.contains('dark')) {
            html.classList.remove('dark');
            localStorage.setItem('cashly-theme', 'light');
        } else {
            html.classList.add('dark');
            localStorage.setItem('cashly-theme', 'dark');
        }
    }
    </script>
</body>
</html>
