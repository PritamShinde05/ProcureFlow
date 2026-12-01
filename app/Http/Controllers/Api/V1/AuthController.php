<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Vendor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function storeToken(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:80'],
            'abilities' => ['nullable', 'array'],
            'abilities.*' => ['in:rfqs:read,quotes:write,orders:read,invoices:write'],
        ]);

        $throttleKey = 'api-login|'.Str::transliterate(Str::lower($data['email']).'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            return response()->json(['message' => 'Too many authentication attempts.'], 429);
        }

        $vendor = Vendor::where('email', $data['email'])->first();

        if (! $vendor || ! $vendor->is_active || ! Hash::check($data['password'], $vendor->password)) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'email' => ['The provided vendor credentials are incorrect.'],
            ]);
        }

        RateLimiter::clear($throttleKey);

        $abilities = $data['abilities'] ?? ['rfqs:read', 'quotes:write', 'orders:read', 'invoices:write'];
        $token = $vendor->createToken($data['device_name'] ?? 'api-client', $abilities);

        return response()->json([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'abilities' => $abilities,
            'vendor' => [
                'id' => $vendor->id,
                'company_name' => $vendor->company_name,
                'email' => $vendor->email,
            ],
        ]);
    }

    public function revokeToken(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Token revoked.']);
    }
}
