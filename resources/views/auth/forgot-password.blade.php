@extends('layouts.guest')

@section('title', 'Forgot Password')
@section('subtitle', 'Account Recovery')

@section('content')
<form method="POST" action="{{ route('password.email') }}" class="space-y-4">
    @csrf
    <input type="hidden" name="broker" value="{{ $broker }}">

    <div>
        <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Account Email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
               class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
    </div>

    <button type="submit" class="w-full py-2.5 px-4 bg-[#14213D] hover:bg-slate-800 text-white text-sm font-medium rounded cursor-pointer">
        Send Password Reset Link
    </button>
</form>

<div class="mt-4 text-center text-xs">
    <a href="{{ $broker === 'vendors' ? route('vendor.login') : route('login') }}" class="text-slate-600 hover:underline">&larr; Back to login</a>
</div>
@endsection
