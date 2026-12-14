<?php

namespace App\Http\Controllers;

use App\Models\PracticeSetting;
use App\Models\User;
use App\Services\TenantProvisioner;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('app.dashboard');
        }

        $practice = PracticeSetting::current();
        $emojis = $practice->emojis ?: ['👋', '🙌', '💪'];
        $emoji = $practice->use_emojis ? $emojis[array_rand($emojis)] : '';

        return view('auth.login', [
            'practice' => $practice,
            'emoji' => $emoji,
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'These practice credentials do not match our records.']);
        }

        $request->session()->regenerate();
        Auth::user()->update(['last_login_at' => now()]);

        return redirect()->intended(route('app.home'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        if (! Auth::guard('client_portal')->check()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()->route('login');
    }

    public function trialLanding(): View
    {
        return view('auth.trial-landing');
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request, TenantProvisioner $provisioner): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $provisioner->provision($validated);

        Auth::login($user);
        $request->session()->regenerate();
        TenantContext::clear();

        return redirect()->route('app.company-profile.edit')
            ->with('success', 'Your 28-day free trial is active! Please complete your accounting firm profile to continue.');
    }

    public function loginScreenDetails(): JsonResponse
    {
        $practice = PracticeSetting::current();

        return response()->json([
            'returned' => [
                'companyDetails' => [
                    'Name' => $practice->practice_name,
                    'Logo' => $practice->logo_path,
                    'LogoDark' => null,
                    'LogoDarkOption' => 'none',
                ],
                'loginScreenSettings' => [
                    'useEmojis' => $practice->use_emojis,
                    'emojis' => $practice->emojis ?? ['👋', '🙌', '💪'],
                    'backgroundGradientCol' => [$practice->gradient_from, $practice->gradient_to],
                    'backgroundGradientDeg' => $practice->gradient_deg,
                    'practiceIdentityStyle' => 'LOGO',
                ],
            ],
        ]);
    }

    public function diag(): JsonResponse
    {
        return response()->json(['returned' => ['version' => '1.0.0-laravel10']]);
    }
}
