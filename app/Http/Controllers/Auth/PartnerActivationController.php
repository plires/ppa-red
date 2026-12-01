<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * First password setup for a partner invited by an admin. Reached only through
 * the signed link in the welcome email (see SendPartnerWelcomeEmail).
 */
class PartnerActivationController extends Controller
{
    public function show(Request $request, User $user): Response
    {
        return Inertia::render('Auth/ActivateAccount', [
            'email' => $user->email,
            'expired' => ! $user->hasValidWelcomeLink(),
            // The form posts back to the same signed URL so the signature is re-checked.
            'action' => $request->fullUrl(),
        ]);
    }

    public function store(Request $request, User $user): RedirectResponse
    {
        if (! $user->hasValidWelcomeLink()) {
            throw ValidationException::withMessages([
                'password' => 'Este enlace ya no es válido. Pedile al administrador que te reenvíe el correo de bienvenida.',
            ]);
        }

        $request->validate([
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user->forceFill([
            'password' => Hash::make($request->password),
            'remember_token' => Str::random(60),
            'email_verified_at' => now(),
            'activated_at' => now(),
            'welcome_expires_at' => null,
        ])->save();

        return redirect()->route('login')
            ->with('status', 'Tu cuenta quedó activada. Ya podés iniciar sesión.');
    }
}
