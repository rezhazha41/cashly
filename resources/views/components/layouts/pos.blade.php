<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Cashly') }} - POS Kasir</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800,900&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans antialiased bg-[#0f172a] text-white overflow-hidden">
    
    <div class="flex h-screen">
        <!-- POS Sidebar (always dark) -->
        <aside class="w-16 flex-shrink-0 bg-[#1e293b] border-r border-[#334155] flex flex-col h-full hidden md:flex">
            <!-- Logo -->
            <div class="h-16 flex items-center justify-center border-b border-[#334155]">
                <div class="bg-rose-500 rounded-lg p-1.5">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                </div>
            </div>

            <!-- Quick links -->
            <div class="flex-1 flex flex-col items-center py-4 space-y-2">
                <a href="{{ route('pos.index') }}" class="w-10 h-10 bg-rose-500/20 text-rose-400 rounded-xl flex items-center justify-center transition hover:bg-rose-500/30" title="POS Kasir">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                </a>
                <a href="{{ route('transactions.index') }}" class="w-10 h-10 text-slate-400 hover:text-white hover:bg-slate-700/50 rounded-xl flex items-center justify-center transition" title="Transaksi">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                </a>
                <a href="{{ route('tables.index') }}" class="w-10 h-10 text-slate-400 hover:text-white hover:bg-slate-700/50 rounded-xl flex items-center justify-center transition" title="Meja">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"></path></svg>
                </a>
            </div>

            <!-- Back to Admin -->
            <div class="p-3 border-t border-[#334155]">
                <a href="{{ route('dashboard') }}" class="w-10 h-10 text-slate-400 hover:text-white hover:bg-slate-700/50 rounded-xl flex items-center justify-center transition" title="Kembali ke Admin">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 17l-5-5m0 0l5-5m-5 5h12"></path></svg>
                </a>
            </div>
        </aside>

        <!-- Main POS Area -->
        <main class="flex-1 flex flex-col overflow-hidden">
            {{ $slot }}
        </main>
    </div>

</body>
</html>
