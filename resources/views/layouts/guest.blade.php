<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sign In') — ProcureFlow</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans antialiased text-slate-900">
<div class="min-h-full flex flex-col justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="sm:mx-auto sm:w-full sm:max-w-md">
        <div class="flex items-center justify-center gap-2.5">
            <div class="w-9 h-9 rounded bg-[#14213D] text-white flex items-center justify-center font-bold tracking-tight text-sm">PF</div>
            <span class="text-xl font-semibold tracking-tight text-slate-900">ProcureFlow</span>
        </div>
        <p class="mt-2 text-center text-xs uppercase tracking-widest text-slate-500">
            @yield('subtitle', 'Enterprise Procurement Control')
        </p>
    </div>

    <div class="mt-6 sm:mx-auto sm:w-full sm:max-w-md">
        <div class="bg-white border border-slate-200 shadow-xs rounded-md px-6 py-7 sm:px-8">
            <x-flash />
            @yield('content')
        </div>
    </div>
</div>
</body>
</html>
