<?php

namespace App\Http\Controllers;

use App\Models\PracticeSetting;
use App\Models\User;
use App\Support\BusinevoCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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
        $request->session()->invalidate();
        $request->session()->regenerateToken();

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

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'business_type' => ['required', 'string', 'in:Limited Company,Sole Trader,Partnership,Limited Liability Partnership'],
            'business_name' => ['required', 'string', 'max:150'],
            'is_vat_registered' => ['nullable', 'boolean'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'plan_clients_limit' => ['nullable', 'integer', 'min:5', 'max:30000'],
        ]);

        $user = DB::transaction(function () use ($validated, $request) {
            $practice = PracticeSetting::current();
            $practice->update([
                'practice_name' => $validated['business_name'],
                'business_type' => $validated['business_type'],
                'vat_registered' => $request->boolean('is_vat_registered'),
                'trial_starts_at' => now(),
                'trial_ends_at' => now()->addDays(28),
                'plan_status' => 'trial',
                'plan_clients_limit' => $validated['plan_clients_limit'] ?? 250,
                'module_defaults' => $practice->module_defaults ?? array_fill_keys(array_keys(BusinevoCatalog::MODULES), true),
            ]);

            return User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'password' => Hash::make($validated['password']),
                'role' => 'owner',
                'job_title' => 'Managing Partner',
                'avatar_color' => '#0F766E',
                'is_active' => true,
                'last_login_at' => now(),
            ]);
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('app.dashboard')->with('success', 'Your 28-day free trial is active! Welcome to your practice workspace.');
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
