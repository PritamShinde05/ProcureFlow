@extends('layouts.vendor')

@section('title', 'API Tokens')
@section('header', 'Vendor REST API Tokens (Sanctum)')

@section('content')
@if(session('new_token'))
    <div class="mb-6 p-4 rounded-md bg-emerald-50 border border-emerald-300 text-sm">
        <div class="font-semibold text-emerald-900">New Bearer Token Created (copy now — shown once):</div>
        <code class="mt-2 block p-2.5 rounded bg-white border border-emerald-200 font-mono text-xs break-all text-slate-900">{{ session('new_token') }}</code>
    </div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white border border-slate-200 rounded-md p-6 h-fit">
        <h2 class="text-sm font-semibold text-slate-900 mb-4">Create Personal Access Token</h2>
        <form method="POST" action="{{ route('vendor.tokens.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Token Name</label>
                <input type="text" name="name" required placeholder="e.g. ERP Integration" class="mt-1 block w-full rounded border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Token Abilities</label>
                <div class="space-y-1.5 text-xs">
                    @foreach(['rfqs:read' => 'Read invited RFQs & own quotes', 'quotes:write' => 'Submit / update sealed quotes', 'orders:read' => 'Read awarded Purchase Orders', 'invoices:write' => 'Submit & inspect invoices'] as $ab => $desc)
                        <label class="flex items-center gap-2">
                            <input type="checkbox" name="abilities[]" value="{{ $ab }}" checked class="rounded border-slate-300">
                            <span class="font-mono font-medium">{{ $ab }}</span> — <span class="text-slate-500">{{ $desc }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <button type="submit" class="w-full py-2 px-4 bg-[#0F3D3E] text-white text-sm font-medium rounded cursor-pointer">Generate Token</button>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white border border-slate-200 rounded-md overflow-x-auto">
        <div class="px-5 py-3.5 border-b border-slate-200 text-sm font-semibold">Active API Tokens</div>
        <table class="min-w-full divide-y divide-slate-200 text-xs">
            <thead class="bg-slate-50 uppercase tracking-wider text-slate-600">
                <tr>
                    <th class="px-4 py-3 text-left">Name</th>
                    <th class="px-4 py-3 text-left">Abilities</th>
                    <th class="px-4 py-3 text-left">Last Used</th>
                    <th class="px-4 py-3 text-right">Revoke</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($tokens as $token)
                    <tr>
                        <td class="px-4 py-3 font-medium text-slate-900">{{ $token->name }}</td>
                        <td class="px-4 py-3 font-mono text-[11px] text-slate-600">{{ implode(', ', $token->abilities ?? []) }}</td>
                        <td class="px-4 py-3 text-slate-500">{{ $token->last_used_at?->diffForHumans() ?? 'Never' }}</td>
                        <td class="px-4 py-3 text-right">
                            <form method="POST" action="{{ route('vendor.tokens.destroy', $token->id) }}" onsubmit="return confirm('Revoke this API token?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-rose-700 font-medium hover:underline cursor-pointer">Revoke</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">No API tokens created yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
