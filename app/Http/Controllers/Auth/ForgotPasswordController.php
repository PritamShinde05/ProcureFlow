<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class ForgotPasswordController extends Controller
{
    public function showLinkRequestForm(Request $request): View
    {
        $broker = $request->query('guard') === 'vendor' ? 'vendors' : 'users';

        return view('auth.forgot-password', compact('broker'));
    }

    public function sendResetLinkEmail(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'broker' => ['required', 'in:users,vendors'],
        ]);

        Password::broker($data['broker'])->sendResetLink(['email' => $data['email']]);

        return back()->with('status', 'If that email address exists in our system, a password reset link has been sent (check mail log / Mailpit locally).');
    }
}
