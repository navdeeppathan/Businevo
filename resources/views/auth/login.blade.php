<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Businevo - {{ $practice->practice_name }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-app min-h-screen flex flex-col justify-between p-4 sm:p-8"
      style="background: linear-gradient({{ $practice->gradient_deg }}deg, {{ $practice->gradient_from ?: '#073B3A' }}, {{ $practice->gradient_to ?: '#0F766E' }});"
      x-data="{ showPass: false, email: '{{ old('email') }}', password: '' }">

    <div class="max-w-[960px] w-full mx-auto my-auto">
        <div class="bg-white rounded-[20px] overflow-hidden shadow-2xl border border-[#E2E8F0] grid md:grid-cols-2 min-h-[560px]">
            {{-- Left Practice Hero Panel --}}
            <aside class="bg-[#073B3A] text-white p-8 sm:p-10 flex flex-col justify-between relative overflow-hidden">
                <div class="space-y-4 relative z-10">
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-2 text-xs font-appMono text-[#CCFBF1]/80 hover:text-white">
                        <i class="fa-solid fa-arrow-left"></i> Back to main website
                    </a>
                    <div class="pt-6">
                        <div class="text-xs font-appMono uppercase tracking-wider text-[#14B8A6]">Practice Workspace</div>
                        <h2 class="text-3xl font-bold mt-2 tracking-tight text-white">{{ $practice->practice_name }}</h2>
                        <p class="text-sm text-[#CCFBF1]/80 mt-2">{{ $practice->business_type }} &middot; Unified Practice Management</p>
                    </div>
                </div>

                <div class="space-y-3 relative z-10 pt-8 border-t border-white/15 text-xs text-[#CCFBF1]/80">
                    @if($practice->trialDaysRemaining() > 0)
                        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white/10 text-white font-appMono">
                            <span class="w-2 h-2 rounded-full bg-[#14B8A6]"></span>
                            {{ $practice->trialDaysRemaining() }} days left on 28-day free trial
                        </div>
                    @endif
                    <div class="bg-white/10 rounded-[12px] p-3.5 space-y-1.5">
                        <div class="font-semibold text-white">Local Demo Account</div>
                        <div class="font-appMono">Email: admin@bisnoiapp.test</div>
                        <div class="font-appMono">Password: password</div>
                        <button type="button" @click="email = 'admin@bisnoiapp.test'; password = 'password';"
                                class="mt-1 px-2.5 py-1 rounded bg-[#14B8A6] hover:bg-[#0D9488] text-[#073B3A] hover:text-white font-semibold text-[11px] transition">
                            Auto-fill demo credentials
                        </button>
                    </div>
                </div>
            </aside>

            {{-- Right Login Card --}}
            <main class="p-8 sm:p-10 flex flex-col justify-between bg-white">
                <div class="space-y-6 my-auto">
                    <div>
                        @if($emoji)
                            <div class="text-3xl mb-2">{{ $emoji }}</div>
                        @endif
                        <h1 class="text-2xl font-bold text-[#163A3A]">Welcome to your Practice Login</h1>
                        <p class="text-sm text-[#526568] mt-1">Sign in with your practice email and password.</p>
                    </div>

                    @if($errors->any())
                        <div class="p-3 rounded-[8px] bg-red-50 border border-red-200 text-red-700 text-xs font-medium">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login.submit') }}" class="space-y-4">
                        @csrf
                        <div>
                            <label for="login-email" class="block text-xs font-semibold text-[#163A3A] mb-1.5">Email</label>
                            <input id="login-email" type="email" name="email" x-model="email" required autofocus autocomplete="email" placeholder="you@example.com"
                                   class="w-full px-3.5 py-2.5 rounded-[8px] border border-[#E2E8F0] text-sm">
                        </div>

                        <div>
                            <label for="login-password" class="block text-xs font-semibold text-[#163A3A] mb-1.5">Password</label>
                            <div class="relative">
                                <input id="login-password" :type="showPass ? 'text' : 'password'" name="password" x-model="password" required autocomplete="current-password" placeholder="Password"
                                       class="w-full px-3.5 py-2.5 pr-16 rounded-[8px] border border-[#E2E8F0] text-sm">
                                <button type="button" @click="showPass = !showPass"
                                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-xs font-medium text-[#526568] hover:text-[#0F766E]"
                                        x-text="showPass ? 'Hide' : 'Show'"></button>
                            </div>
                        </div>

                        <div class="flex items-center justify-between text-xs">
                            <label class="inline-flex items-center gap-2 text-[#526568]">
                                <input type="checkbox" name="remember" class="rounded border-[#E2E8F0]">
                                Keep me signed in
                            </label>
                            <a href="{{ route('trial.landing') }}" class="text-[#0F766E] hover:underline font-medium">Start 28-day trial</a>
                        </div>

                        <button type="submit" class="w-full py-2.5 rounded-[8px] btn-teal-primary font-semibold text-sm">
                            Sign in
                        </button>
                    </form>
                </div>

                <footer class="pt-6 border-t border-[#E2E8F0] flex items-center justify-between text-[11px] text-[#94A3A8]">
                    <span class="font-appMono uppercase tracking-wider font-semibold text-[#526568]">POWERED BY BUSINEVO</span>
                    <span class="font-appMono">Laravel 10 &middot; bisnoiapp</span>
                </footer>
            </main>
        </div>
    </div>
</body>
</html>
