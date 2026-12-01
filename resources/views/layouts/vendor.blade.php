@php
    $vendor = auth('vendor')->user();
    $unreadCount = $vendor?->unreadNotifications()->count() ?? 0;
@endphp
<!DOCTYPE html>
<html lang="en" class="h-full bg-[#F4F6F6]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Vendor Portal') — ProcureFlow</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans antialiased text-slate-900">
<div class="min-h-full flex">
    <!-- External Vendor Sidebar (distinct deep teal theme) -->
    <aside class="hidden lg:flex lg:w-64 lg:flex-col lg:fixed lg:inset-y-0 bg-[#0F3D3E] text-slate-100 border-r border-teal-950">
        <div class="h-14 flex items-center justify-between px-5 border-b border-teal-900">
            <a href="{{ route('vendor.dashboard') }}" class="flex items-center gap-2.5">
                <span class="w-7 h-7 rounded bg-white text-[#0F3D3E] flex items-center justify-center font-bold text-xs">PF</span>
                <span class="font-semibold tracking-tight text-sm text-white">ProcureFlow</span>
            </a>
            <span class="text-[10px] uppercase tracking-wider px-1.5 py-0.5 rounded bg-teal-900 text-teal-100">Vendor</span>
        </div>

        <div class="px-5 py-3 border-b border-teal-900/80 text-xs">
            <div class="text-teal-300 uppercase tracking-wider text-[10px]">Supplier Account</div>
            <div class="font-medium text-white truncate mt-0.5">{{ $vendor->company_name }}</div>
            <div class="text-teal-200 text-[11px] mt-0.5">{{ $vendor->email }}</div>
        </div>

        <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto text-sm">
            <a href="{{ route('vendor.dashboard') }}" class="flex items-center px-3 py-2 rounded {{ request()->routeIs('vendor.dashboard') ? 'bg-teal-900 text-white font-medium' : 'text-teal-100 hover:bg-teal-900/60' }}">
                Vendor Dashboard
            </a>
            <a href="{{ route('vendor.rfqs.index') }}" class="flex items-center px-3 py-2 rounded {{ request()->routeIs('vendor.rfqs.*') ? 'bg-teal-900 text-white font-medium' : 'text-teal-100 hover:bg-teal-900/60' }}">
                Invited RFQs
            </a>
            <a href="{{ route('vendor.quotes.index') }}" class="flex items-center px-3 py-2 rounded {{ request()->routeIs('vendor.quotes.*') ? 'bg-teal-900 text-white font-medium' : 'text-teal-100 hover:bg-teal-900/60' }}">
                My Quotes
            </a>
            <a href="{{ route('vendor.purchase-orders.index') }}" class="flex items-center px-3 py-2 rounded {{ request()->routeIs('vendor.purchase-orders.*') ? 'bg-teal-900 text-white font-medium' : 'text-teal-100 hover:bg-teal-900/60' }}">
                My Purchase Orders
            </a>
            <a href="{{ route('vendor.invoices.index') }}" class="flex items-center px-3 py-2 rounded {{ request()->routeIs('vendor.invoices.index') ? 'bg-teal-900 text-white font-medium' : 'text-teal-100 hover:bg-teal-900/60' }}">
                My Invoices
            </a>
            <a href="{{ route('vendor.invoices.create') }}" class="flex items-center px-3 py-2 rounded {{ request()->routeIs('vendor.invoices.create') ? 'bg-teal-900 text-white font-medium' : 'text-teal-100 hover:bg-teal-900/60' }}">
                Upload Invoice
            </a>
            <a href="{{ route('vendor.profile') }}" class="flex items-center px-3 py-2 rounded {{ request()->routeIs('vendor.profile') ? 'bg-teal-900 text-white font-medium' : 'text-teal-100 hover:bg-teal-900/60' }}">
                Company Profile &amp; KYC
            </a>
            <a href="{{ route('vendor.tokens.index') }}" class="flex items-center px-3 py-2 rounded {{ request()->routeIs('vendor.tokens.*') ? 'bg-teal-900 text-white font-medium' : 'text-teal-100 hover:bg-teal-900/60' }}">
                API Tokens
            </a>
        </nav>
    </aside>

    <div class="flex-1 lg:pl-64 flex flex-col min-w-0">
        <header class="h-14 bg-white border-b border-slate-200 px-4 sm:px-6 flex items-center justify-between sticky top-0 z-20">
            <h1 class="text-base font-semibold text-slate-900 truncate">@yield('header', 'Vendor Portal')</h1>

            <div class="flex items-center gap-4 text-sm">
                <a href="{{ route('vendor.notifications.index') }}" class="text-slate-600 hover:text-slate-900 font-medium">
                    Notifications
                    @if($unreadCount > 0)
                        <span class="ml-1 inline-flex items-center px-1.5 py-0.5 text-[11px] font-semibold rounded bg-amber-100 text-amber-900 border border-amber-300">{{ $unreadCount }}</span>
                    @endif
                </a>
                <form method="POST" action="{{ route('vendor.logout') }}">
                    @csrf
                    <button type="submit" class="text-slate-600 hover:text-rose-700 font-medium cursor-pointer">Sign out</button>
                </form>
            </div>
        </header>

        <main class="flex-1 p-4 sm:p-6 max-w-7xl w-full mx-auto">
            <x-flash />
            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
