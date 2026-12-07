@php
    $groups = \App\Support\BusinevoCatalog::featureGroups();
    $integrations = \App\Support\BusinevoCatalog::integrationsList();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Businevo | Practice Management Software for Accountants & Bookkeepers')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Azeret+Mono:wght@400;500;600&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F4F8F8] text-[#526568] font-sans antialiased text-[17px] leading-[1.7]" x-data="{ mobileMenu: false, openDropdown: null }">

    {{-- Sticky Blurred Header --}}
    <header class="eghead sticky top-0 z-50 border-b border-[#E2E8F0]">
        <div class="max-w-[1360px] mx-auto px-6 h-[76px] flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 shrink-0">
                <span class="w-9 h-9 rounded-[8px] bg-[#073B3A] flex items-center justify-center text-white font-mono font-bold text-sm">
                    <span class="text-[#14B8A6]">B</span>.
                </span>
                <span class="font-semibold text-[#163A3A] text-[19px] tracking-tight">
                    Businevo
                </span>
            </a>

            {{-- Desktop Nav --}}
            <nav class="hidden lg:flex items-center gap-6 text-[15px] font-medium text-[#163A3A]">
                <div class="relative" @mouseenter="openDropdown = 'features'" @mouseleave="openDropdown = null">
                    <a href="{{ route('features.index') }}" class="py-2 hover:text-eg-g7 inline-flex items-center gap-1">
                        Features
                        <svg class="w-3.5 h-3.5 opacity-60" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </a>
                    <div x-show="openDropdown === 'features'" x-transition class="absolute left-0 top-full pt-2 w-[780px]" style="display: none;">
                        <div class="bg-white rounded-[16px] border border-eg-border shadow-eg-xl p-6 grid grid-cols-4 gap-5">
                            @foreach($groups as $group)
                                <div>
                                    <h6 class="font-mono text-[11px] uppercase tracking-wider text-eg-g7 font-semibold mb-2.5">{{ $group['label'] }}</h6>
                                    <ul class="space-y-1.5 text-[13px]">
                                        @foreach($group['items'] as $item)
                                            <li>
                                                <a href="{{ route('features.show', $item['slug']) }}" class="text-eg-ink hover:text-eg-g7 flex items-center justify-between gap-1">
                                                    <span>{{ $item['name'] }}</span>
                                                    @if(!empty($item['badge']))
                                                        <span class="px-1.5 py-0.5 text-[10px] font-mono bg-eg-tint text-eg-g7 rounded">{{ $item['badge'] }}</span>
                                                    @endif
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="relative" @mouseenter="openDropdown = 'integrations'" @mouseleave="openDropdown = null">
                    <a href="{{ route('integrations') }}" class="py-2 hover:text-eg-g7 inline-flex items-center gap-1">
                        Integrations
                        <svg class="w-3.5 h-3.5 opacity-60" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </a>
                    <div x-show="openDropdown === 'integrations'" x-transition class="absolute left-0 top-full pt-2 w-[420px]" style="display: none;">
                        <div class="bg-white rounded-[16px] border border-eg-border shadow-eg-xl p-5 grid grid-cols-2 gap-2.5 text-[13px]">
                            @foreach($integrations as $int)
                                <a href="{{ route('integrations') }}#{{ $int['key'] }}" class="p-2 rounded-[8px] hover:bg-eg-tint">
                                    <div class="font-semibold text-eg-navy">{{ $int['name'] }}</div>
                                    <div class="text-[11px] text-eg-muted">{{ $int['category'] }}</div>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>

                <a href="{{ route('pricing') }}" class="py-2 hover:text-eg-g7">Pricing</a>

                <div class="relative" @mouseenter="openDropdown = 'tools'" @mouseleave="openDropdown = null">
                    <a href="{{ route('tools.index') }}" class="py-2 hover:text-eg-g7 inline-flex items-center gap-1">
                        Free Tools
                        <svg class="w-3.5 h-3.5 opacity-60" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </a>
                    <div x-show="openDropdown === 'tools'" x-transition class="absolute left-0 top-full pt-2 w-[310px]" style="display: none;">
                        <div class="bg-white rounded-[16px] border border-eg-border shadow-eg-xl p-4 space-y-2 text-[13px]">
                            <a href="{{ route('tools.deadlines') }}" class="block p-2.5 rounded-[8px] hover:bg-eg-tint">
                                <div class="font-semibold text-eg-navy">Company Filing Deadlines</div>
                                <div class="text-[11px] text-eg-muted">Accounts, CT600 &amp; CS01 calculator + .ics</div>
                            </a>
                            <a href="{{ route('tools.mtd') }}" class="block p-2.5 rounded-[8px] hover:bg-eg-tint">
                                <div class="font-semibold text-eg-navy">MTD for Income Tax Checker</div>
                                <div class="text-[11px] text-eg-muted">Single or bulk cohort checker + CSV export</div>
                            </a>
                            <a href="{{ route('tools.loe') }}" class="block p-2.5 rounded-[8px] hover:bg-eg-tint">
                                <div class="font-semibold text-eg-navy">Engagement Letter Builder</div>
                                <div class="text-[11px] text-eg-muted">4-step sample fee &amp; LoE generator</div>
                            </a>
                            <a href="{{ route('claude') }}" class="block p-2.5 rounded-[8px] hover:bg-eg-tint">
                                <div class="font-semibold text-eg-navy">AI for Accountants (Claude)</div>
                                <div class="text-[11px] text-eg-muted">5-step toolkit &amp; 7 practice prompts</div>
                            </a>
                        </div>
                    </div>
                </div>

                <a href="{{ route('watch-demo') }}" class="py-2 hover:text-eg-g7">Watch demo</a>
                <a href="{{ route('contact') }}" class="py-2 hover:text-eg-g7">Contact</a>
            </nav>

            {{-- Right CTAs --}}
            <div class="flex items-center gap-3">
                @auth
                    <a href="{{ route('app.dashboard') }}" class="btn-eg-sm btn-eg-primary inline-flex items-center gap-1.5">
                        <span>Open Workspace</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </a>
                @else
                    <a href="{{ route('login') }}" class="hidden lg:inline-flex btn-eg-sm btn-eg-outline">Login</a>
                    <a href="{{ route('trial.landing') }}" class="btn-eg-sm btn-eg-primary">Start free trial</a>
                @endauth
                <button @click="mobileMenu = !mobileMenu" class="lg:hidden w-10 h-10 rounded-[8px] border border-[#E2E8F0] flex items-center justify-center text-[#163A3A]" :aria-label="mobileMenu ? 'Close menu' : 'Open menu'">
                    <i class="fa-solid" :class="mobileMenu ? 'fa-xmark' : 'fa-bars'"></i>
                </button>
            </div>
        </div>

        {{-- Mobile Drawer --}}
        <div x-show="mobileMenu" x-transition class="lg:hidden bg-white border-t border-[#E2E8F0] px-6 py-5 space-y-3 text-[15px]" style="display: none;">
            <a href="{{ route('features.index') }}" class="block py-1.5 font-medium text-[#163A3A] hover:text-[#0F766E]">Features</a>
            <a href="{{ route('integrations') }}" class="block py-1.5 font-medium text-[#163A3A] hover:text-[#0F766E]">Integrations</a>
            <a href="{{ route('pricing') }}" class="block py-1.5 font-medium text-[#163A3A] hover:text-[#0F766E]">Pricing</a>
            <a href="{{ route('tools.index') }}" class="block py-1.5 font-medium text-[#163A3A] hover:text-[#0F766E]">Free Tools</a>
            <a href="{{ route('claude') }}" class="block py-1.5 font-medium text-[#163A3A] hover:text-[#0F766E]">AI for Accountants</a>
            <a href="{{ route('watch-demo') }}" class="block py-1.5 font-medium text-[#163A3A] hover:text-[#0F766E]">Watch demo</a>
            <a href="{{ route('contact') }}" class="block py-1.5 font-medium text-[#163A3A] hover:text-[#0F766E]">Contact us</a>
            <div class="pt-3 border-t border-[#E2E8F0] flex gap-3">
                <a href="{{ route('login') }}" class="btn-eg-sm btn-eg-outline flex-1">Login</a>
                <a href="{{ route('trial.landing') }}" class="btn-eg-sm btn-eg-primary flex-1">Free 28-day trial</a>
            </div>
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    {{-- Footer --}}
    <footer class="bg-[#073B3A] text-white mt-24">
        <div class="max-w-[1360px] mx-auto px-6 py-16 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-10 text-sm">
            <div class="lg:col-span-2 space-y-4">
                <div class="flex items-center gap-2.5">
                    <span class="w-9 h-9 rounded-[8px] bg-[#0F766E] border border-[#14B8A6]/40 flex items-center justify-center text-white font-mono font-bold text-sm">
                        <span class="text-[#CCFBF1]">B</span>.
                    </span>
                    <span class="font-semibold text-xl">Businevo</span>
                </div>
                <p class="text-white/75 max-w-md leading-relaxed">
                    Practice management software for UK accountants and bookkeepers. Proposals, engagement letters, AML checks, onboarding, tasks, and deadlines in one calm place.
                </p>
                <div class="flex flex-wrap gap-2 pt-2">
                    <span class="px-3 py-1 rounded-full bg-white/10 font-mono text-xs text-[#CCFBF1]">UK Hosted</span>
                    <span class="px-3 py-1 rounded-full bg-white/10 font-mono text-xs text-[#CCFBF1]">Cyber Essentials</span>
                    <span class="px-3 py-1 rounded-full bg-white/10 font-mono text-xs text-[#CCFBF1]">Unlimited Users</span>
                </div>
            </div>

            <div>
                <h6 class="font-mono text-xs uppercase tracking-wider text-[#14B8A6] mb-3">Quick Links</h6>
                <ul class="space-y-2 text-white/80">
                    <li><a href="{{ route('pricing') }}" class="hover:text-white">Pricing</a></li>
                    <li><a href="{{ route('features.index') }}" class="hover:text-white">All 31 Features</a></li>
                    <li><a href="{{ route('integrations') }}" class="hover:text-white">Integrations</a></li>
                    <li><a href="{{ route('tools.index') }}" class="hover:text-white">Free Tools</a></li>
                    <li><a href="{{ route('claude') }}" class="hover:text-white">AI for Accountants</a></li>
                    <li><a href="{{ route('watch-demo') }}" class="hover:text-white">Watch the demo</a></li>
                </ul>
            </div>

            <div>
                <h6 class="font-mono text-xs uppercase tracking-wider text-eg-green mb-3">Free Calculators</h6>
                <ul class="space-y-2 text-white/80">
                    <li><a href="{{ route('tools.deadlines') }}" class="hover:text-white">Company Deadlines</a></li>
                    <li><a href="{{ route('tools.mtd') }}" class="hover:text-white">MTD Income Tax Checker</a></li>
                    <li><a href="{{ route('tools.loe') }}" class="hover:text-white">Engagement Letter Builder</a></li>
                </ul>
            </div>

            <div>
                <h6 class="font-mono text-xs uppercase tracking-wider text-eg-green mb-3">Get Started</h6>
                <ul class="space-y-2 text-white/80">
                    <li><a href="{{ route('trial.landing') }}" class="hover:text-white">Free 28-day trial</a></li>
                    <li><a href="{{ route('login') }}" class="hover:text-white">Practice Login</a></li>
                    <li><a href="{{ route('contact') }}" class="hover:text-white">Contact us</a></li>
                </ul>
            </div>
        </div>

        <div class="border-t border-white/10">
            <div class="max-w-[1360px] mx-auto px-6 py-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-white/60">
                <span>&copy; {{ date('Y') }} Businevo &mdash; Practice Management Platform</span>
                <span>Every feature included, from &pound;9 +VAT a month &middot; Unlimited users</span>
            </div>
        </div>
    </footer>
</body>
</html>
