<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class PortalAuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::guard('client_portal')->check()) {
            return redirect()->route('portal.dashboard');
        }

        return view('portal.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $remember = $request->boolean('remember');

        if (! Auth::guard('client_portal')->attempt([
            'email' => strtolower($credentials['email']),
            'password' => $credentials['password'],
            'is_active' => true,
        ], $remember)) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Invalid client portal email or password.']);
        }

        if (! Auth::guard('web')->check()) {
            $request->session()->regenerate();
        }
        Auth::guard('client_portal')->user()->update(['last_login_at' => now()]);

        return redirect()->intended(route('portal.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('client_portal')->logout();
        if (! Auth::guard('web')->check()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()->route('portal.login');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $portalUser = Auth::guard('client_portal')->user();
        $portalUser->update([
            'password' => Hash::make($validated['password']),
            'must_change_password' => false,
        ]);

        if ($portalUser->client) {
            \App\Services\NotificationService::notifyFirm(
                $portalUser->tenant_id,
                $portalUser->client_id,
                $portalUser->client->manager_id,
                'portal_password_updated',
                "Portal Password Updated: {$portalUser->client->company_name}",
                "{$portalUser->name} updated their Client Portal password.",
                route('app.clients.hub', ['client' => $portalUser->client_id, 'section' => 'overview'])
            );
        }

        return back()->with('success', 'Your password has been updated.');
    }
}
