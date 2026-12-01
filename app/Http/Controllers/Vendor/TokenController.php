<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TokenController extends Controller
{
    public function index(Request $request): View
    {
        $vendor = $request->user('vendor');
        $tokens = $vendor->tokens()->latest()->get();

        return view('vendor.tokens.index', compact('tokens'));
    }

    public function store(Request $request): RedirectResponse
    {
        $vendor = $request->user('vendor');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'abilities' => ['required', 'array', 'min:1'],
            'abilities.*' => ['in:rfqs:read,quotes:write,orders:read,invoices:write'],
        ]);

        $token = $vendor->createToken($data['name'], $data['abilities']);

        return back()->with('new_token', $token->plainTextToken)
            ->with('success', 'API token generated. Copy it now — it will not be shown again.');
    }

    public function destroy(Request $request, int $tokenId): RedirectResponse
    {
        $request->user('vendor')->tokens()->where('id', $tokenId)->delete();

        return back()->with('success', 'API token revoked.');
    }
}
