@extends('layouts.guest')

@section('title', 'Vendor Portal Sign In')
@section('subtitle', 'External Supplier & Bidding Portal')

@section('content')
<form method="POST" action="{{ route('vendor.login.submit') }}" class="space-y-4">
    @csrf
    <div>
        <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Vendor Email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
               class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm focus:border-[#0F3D3E] focus:outline-none">
    </div>

    <div>
        <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Password</label>
        <input id="password" name="password" type="password" required
               class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm focus:border-[#0F3D3E] focus:outline-none">
    </div>

    <div class="flex items-center justify-between text-xs">
        <label class="flex items-center gap-2 text-slate-600">
            <input type="checkbox" name="remember" class="rounded border-slate-300"> Remember me
        </label>
        <a href="{{ route('password.request', ['guard' => 'vendor']) }}" class="text-slate-700 hover:underline font-medium">Forgot password?</a>
    </div>

    <button type="submit" class="w-full py-2.5 px-4 bg-[#0F3D3E] hover:bg-teal-900 text-white text-sm font-medium rounded cursor-pointer">
        Sign in to Vendor Portal
    </button>
</form>

<div class="mt-6 pt-4 border-t border-slate-200 text-center text-xs text-slate-600">
    Organization employee or approver?
    <a href="{{ route('login') }}" class="font-semibold text-[#14213D] hover:underline">Go to Organization Login &rarr;</a>
</div>
@endsection
