@extends('layouts.guest')

@section('title', 'Reset Password')
@section('subtitle', 'Set New Password')

@section('content')
<form method="POST" action="{{ route('password.update') }}" class="space-y-4">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <input type="hidden" name="broker" value="{{ $broker }}">

    <div>
        <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required
               class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
    </div>

    <div>
        <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-600">New Password</label>
        <input id="password" name="password" type="password" required
               class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
    </div>

    <div>
        <label for="password_confirmation" class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Confirm Password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" required
               class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
    </div>

    <button type="submit" class="w-full py-2.5 px-4 bg-[#14213D] hover:bg-slate-800 text-white text-sm font-medium rounded cursor-pointer">
        Reset Password
    </button>
</form>
@endsection
