@php
    $user = auth('web')->user();
    $role = $user?->role;
    $unreadCount = $user?->unreadNotifications()->count() ?? 0;
@endphp
<!DOCTYPE html>
<html lang="en" class="h-full bg-[#F4F5F7]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Workspace') — ProcureFlow</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans antialiased text-slate-900" x-data="{ mobileNav: false }">
<div class="min-h-full flex">
    <!-- Internal Organization Sidebar -->
    <aside class="hidden lg:flex lg:w-64 lg:flex-col lg:fixed lg:inset-y-0 bg-[#14213D] text-slate-100 border-r border-slate-800">
        <div class="h-14 flex items-center justify-between px-5 border-b border-slate-800">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
                <span class="w-7 h-7 rounded bg-amber-400 text-[#14213D] flex items-center justify-center font-bold text-xs">PF</span>
                <span class="font-semibold tracking-tight text-sm text-white">ProcureFlow</span>
            </a>
            <span class="text-[10px] uppercase tracking-wider px-1.5 py-0.5 rounded bg-slate-800 text-slate-300">Internal</span>
        </div>

        <div class="px-5 py-3 border-b border-slate-800/80 text-xs">
            <div class="text-slate-400 uppercase tracking-wider text-[10px]">Organization</div>
            <div class="font-medium text-white truncate mt-0.5">{{ $user->organization->name }}</div>
            <div class="text-slate-400 text-[11px] mt-0.5">TZ: {{ $user->organization->timezone }}</div>
        </div>

        <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto text-sm">
            <a href="{{ route('dashboard') }}" class="flex items-center px-3 py-2 rounded {{ request()->routeIs('dashboard') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                Dashboard
            </a>

            @if($role === \App\Enums\UserRole::ORG_ADMIN)
                <div class="pt-3 pb-1 px-3 text-[10px] uppercase tracking-wider text-slate-400">Administration</div>
                <a href="{{ route('admin.departments.index') }}" class="flex items-center px-3 py-2 rounded {{ request()->routeIs('admin.departments.*') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">Departments &amp; Budgets</a>
                <a href="{{ route('admin.users.index') }}" class="flex items-center px-3 py-2 rounded {{ request()->routeIs('admin.users.*') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">Users &amp; Roles</a>
                <a href="{{ route('admin.vendors.index') }}" class="flex items-center px-3 py-2 rounded {{ request()->routeIs('admin.vendors.*') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">Vendors &amp; KYC</a>
                <a href="{{ route('admin.settings.edit') }}" class="flex items-center px-3 py-2 rounded {{ request()->routeIs('admin.settings.*') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">Organization Settings</a>
                <a href="{{ route('admin.audit-logs.index') }}" class="flex items-center px-3 py-2 rounded {{ request()->routeIs('admin.audit-logs.*') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">Audit Log</a>
                <a href="{{ route('admin.failed-jobs.index') }}" class="flex items-center px-3 py-2 rounded {{ request()->routeIs('admin.failed-jobs.*') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">Failed Queue Jobs</a>
            @endif

            @if($role === \App\Enums\UserRole::EMPLOYEE)
                <div class="pt-3 pb-1 px-3 text-[10px] uppercase tracking-wider text-slate-400">Requisitions &amp; Delivery</div>
                <a href="{{ route('requisitions.index') }}" class="flex items-center px-3 py-2 rounded {{ request()->routeIs('requisitions.index', 'requisitions.show', 'requisitions.edit') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">My Requisitions</a>
                <a href="{{ route('requisitions.create') }}" class="flex items-center px-3 py-2 rounded {{ request()->routeIs('requisitions.create') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">New Requisition</a>
                <a href="{{ route('grns.awaiting') }}" class="flex items-center px-3 py-2 rounded {{ request()->routeIs('grns.*') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">Awaiting Delivery (GRN)</a>
                <a href="{{ route('purchase-orders.index') }}" class="flex items-center px-3 py-2 rounded {{ request()->routeIs('purchase-orders.*') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">My Purchase Orders</a>
            @endif

            @if(in_array($role, [\App\Enums\UserRole::DEPARTMENT_APPROVER, \App\Enums\UserRole::FINANCE_CONTROLLER], true))
                <div class="pt-3 pb-1 px-3 text-[10px] uppercase tracking-wider text-slate-400">Approvals &amp; Finance</div>
                <a href="{{ route('approvals.index') }}" class="flex items-center px-3 py-2 rounded {{ request()->routeIs('approvals.index', 'approvals.show') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">Approvals Inbox</a>
                <a href="{{ route('approvals.budgets') }}" class="flex items-center px-3 py-2 rounded {{ request()->routeIs('approvals.budgets') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">Department Budgets</a>
                <a href="{{ route('requisitions.index') }}" class="flex items-center px-3 py-2 rounded {{ request()->routeIs('requisitions.*') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">Requisitions</a>
                <a href="{{ route('purchase-orders.index') }}" class="flex items-center px-3 py-2 rounded {{ request()->routeIs('purchase-orders.*') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">Purchase Orders</a>
            @endif

            @if($role === \App\Enums\UserRole::FINANCE_CONTROLLER)
                <a href="{{ route('invoices.discrepancies') }}" class="flex items-center px-3 py-2 rounded {{ request()->routeIs('invoices.discrepancies') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">Discrepancy Queue</a>
                <a href="{{ route('invoices.index') }}" class="flex items-center px-3 py-2 rounded {{ request()->routeIs('invoices.index', 'invoices.show') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">All Vendor Invoices</a>
                <a href="{{ route('rfqs.index') }}" class="flex items-center px-3 py-2 rounded {{ request()->routeIs('rfqs.*') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">RFQs (Read-only)</a>
                <a href="{{ route('admin.audit-logs.index') }}" class="flex items-center px-3 py-2 rounded {{ request()->routeIs('admin.audit-logs.*') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">Audit Log</a>
            @endif

            @if($role === \App\Enums\UserRole::PROCUREMENT_OFFICER)
                <div class="pt-3 pb-1 px-3 text-[10px] uppercase tracking-wider text-slate-400">Sourcing &amp; Awards</div>
                <a href="{{ route('procurement.approved-prs') }}" class="flex items-center px-3 py-2 rounded {{ request()->routeIs('procurement.approved-prs') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">Approved PRs</a>
                <a href="{{ route('rfqs.index') }}" class="flex items-center px-3 py-2 rounded {{ request()->routeIs('rfqs.*') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">RFQs &amp; Sealed Bids</a>
                <a href="{{ route('purchase-orders.index') }}" class="flex items-center px-3 py-2 rounded {{ request()->routeIs('purchase-orders.*') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">Purchase Orders</a>
                <a href="{{ route('procurement.vendors') }}" class="flex items-center px-3 py-2 rounded {{ request()->routeIs('procurement.vendors') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">Verified Vendors</a>
                <a href="{{ route('invoices.index') }}" class="flex items-center px-3 py-2 rounded {{ request()->routeIs('invoices.*') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">Vendor Invoices</a>
            @endif

            @if($role === \App\Enums\UserRole::ORG_ADMIN)
                <div class="pt-3 pb-1 px-3 text-[10px] uppercase tracking-wider text-slate-400">Oversight (Read-Only)</div>
                <a href="{{ route('requisitions.index') }}" class="flex items-center px-3 py-2 rounded {{ request()->routeIs('requisitions.*') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">Requisitions</a>
                <a href="{{ route('rfqs.index') }}" class="flex items-center px-3 py-2 rounded {{ request()->routeIs('rfqs.*') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">RFQs</a>
                <a href="{{ route('purchase-orders.index') }}" class="flex items-center px-3 py-2 rounded {{ request()->routeIs('purchase-orders.*') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">Purchase Orders</a>
                <a href="{{ route('invoices.index') }}" class="flex items-center px-3 py-2 rounded {{ request()->routeIs('invoices.*') ? 'bg-slate-800 text-white font-medium' : 'text-slate-300 hover:bg-slate-800/60' }}">Vendor Invoices</a>
            @endif
        </nav>

        <div class="p-4 border-t border-slate-800 text-xs">
            <div class="font-medium text-white truncate">{{ $user->name }}</div>
            <div class="mt-1">
                <span class="inline-block px-2 py-0.5 text-[11px] rounded border {{ $role->badgeClasses() }}">{{ $role->label() }}</span>
            </div>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="flex-1 lg:pl-64 flex flex-col min-w-0">
        <header class="h-14 bg-white border-b border-slate-200 px-4 sm:px-6 flex items-center justify-between sticky top-0 z-20">
            <div class="flex items-center gap-3">
                <button type="button" @click="mobileNav = !mobileNav" class="lg:hidden p-1.5 rounded border border-slate-300 text-slate-600">
                    Menu
                </button>
                <h1 class="text-base font-semibold text-slate-900 truncate">@yield('header', 'ProcureFlow')</h1>
            </div>

            <div class="flex items-center gap-4 text-sm">
                <a href="{{ route('notifications.index') }}" class="relative text-slate-600 hover:text-slate-900 font-medium">
                    Notifications
                    @if($unreadCount > 0)
                        <span class="ml-1 inline-flex items-center justify-center px-1.5 py-0.5 text-[11px] font-semibold rounded bg-amber-100 text-amber-900 border border-amber-300">{{ $unreadCount }}</span>
                    @endif
                </a>
                <a href="{{ route('profile.edit') }}" class="text-slate-600 hover:text-slate-900 font-medium">Profile</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-slate-600 hover:text-rose-700 font-medium cursor-pointer">Sign out</button>
                </form>
            </div>
        </header>

        <!-- Mobile Nav Drawer -->
        <div x-show="mobileNav" x-cloak class="lg:hidden bg-[#14213D] text-white px-4 py-3 space-y-1 text-sm">
            <a href="{{ route('dashboard') }}" class="block py-1.5">Dashboard</a>
            @if($role === \App\Enums\UserRole::EMPLOYEE)
                <a href="{{ route('requisitions.index') }}" class="block py-1.5">My Requisitions</a>
                <a href="{{ route('requisitions.create') }}" class="block py-1.5">New Requisition</a>
                <a href="{{ route('grns.awaiting') }}" class="block py-1.5">Awaiting Delivery</a>
            @endif
            @if(in_array($role, [\App\Enums\UserRole::DEPARTMENT_APPROVER, \App\Enums\UserRole::FINANCE_CONTROLLER], true))
                <a href="{{ route('approvals.index') }}" class="block py-1.5">Approvals Inbox</a>
                <a href="{{ route('approvals.budgets') }}" class="block py-1.5">Department Budgets</a>
            @endif
            @if($role === \App\Enums\UserRole::FINANCE_CONTROLLER)
                <a href="{{ route('invoices.discrepancies') }}" class="block py-1.5">Discrepancy Queue</a>
            @endif
            @if($role === \App\Enums\UserRole::PROCUREMENT_OFFICER)
                <a href="{{ route('procurement.approved-prs') }}" class="block py-1.5">Approved PRs</a>
                <a href="{{ route('rfqs.index') }}" class="block py-1.5">RFQs</a>
                <a href="{{ route('purchase-orders.index') }}" class="block py-1.5">Purchase Orders</a>
            @endif
            @if($role === \App\Enums\UserRole::ORG_ADMIN)
                <a href="{{ route('admin.departments.index') }}" class="block py-1.5">Departments</a>
                <a href="{{ route('admin.users.index') }}" class="block py-1.5">Users</a>
                <a href="{{ route('admin.vendors.index') }}" class="block py-1.5">Vendors &amp; KYC</a>
                <a href="{{ route('admin.audit-logs.index') }}" class="block py-1.5">Audit Log</a>
            @endif
        </div>

        <main class="flex-1 p-4 sm:p-6 max-w-7xl w-full mx-auto">
            <x-flash />
            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
