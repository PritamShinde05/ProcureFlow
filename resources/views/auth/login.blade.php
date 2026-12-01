@extends('layouts.guest')

@section('title', 'Organization Sign In')
@section('subtitle', 'Internal Organization Portal')

@section('content')
<form method="POST" action="{{ route('login.submit') }}" class="space-y-4">
    @csrf
    <div>
        <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Work Email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
               class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm focus:border-[#14213D] focus:outline-none">
    </div>

    <div>
        <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Password</label>
        <input id="password" name="password" type="password" required
               class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm focus:border-[#14213D] focus:outline-none">
    </div>

    <div class="flex items-center justify-between text-xs">
        <label class="flex items-center gap-2 text-slate-600">
            <input type="checkbox" name="remember" class="rounded border-slate-300"> Remember me
        </label>
        <a href="{{ route('password.request') }}" class="text-slate-700 hover:underline font-medium">Forgot password?</a>
    </div>

    <button type="submit" class="w-full py-2.5 px-4 bg-[#14213D] hover:bg-slate-800 text-white text-sm font-medium rounded cursor-pointer">
        Sign in to Organization Portal
    </button>
</form>

<div class="mt-6 pt-4 border-t border-slate-200 text-center text-xs text-slate-600">
    External supplier?
    <a href="{{ route('vendor.login') }}" class="font-semibold text-[#0F3D3E] hover:underline">Go to Vendor Portal Login &rarr;</a>
</div>
@endsection
