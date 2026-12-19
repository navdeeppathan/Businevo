@php
    $practice = \App\Models\PracticeSetting::current();
    $user = auth()->user();
    $initials = collect(explode(' ', $user->name))->map(fn ($p) => strtoupper(substr($p, 0, 1)))->take(2)->implode('');
    $runningTimer = \App\Models\TimeLog::where('user_id', $user->id)->where('is_running', true)->latest()->first();
    $automationsCount = \App\Models\AutomationRule::where('is_active', true)->count();
    $unreadNotifCount = \App\Models\AppNotification::forFirm()->unread()->count();
    $recentNotifs = \App\Models\AppNotification::forFirm()->latest()->take(15)->get();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Businevo - ' . $practice->practice_name)</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) { window.location.reload(); }
        });
    </script>
</head>
<body class="bg-[#F7F9FC] text-[#64748B] font-app antialiased min-h-screen flex"
      x-data="{
          newMenu: false,
          timerMenu: false,
          notifMenu: false,
          quickTimerForm: false,
          profileMenu: false,
          searchOpen: false,
          searchQ: '',
          searchResults: [],
          searchLoading: false,
          helpOpen: false,
          async doQuickSearch() {
              if (this.searchQ.trim().length < 3) { this.searchResults = []; return; }
              this.searchLoading = true;
              try {
                  const res = await fetch(`{{ route('app.clients.quick-search') }}?q=${encodeURIComponent(this.searchQ)}`);
                  this.searchResults = await res.json();
              } finally {
                  this.searchLoading = false;
              }
          }
      }">

    {{-- Deep Navy Accounting SaaS Sidebar (#172B4D, Active #0F8B8D) --}}
    <aside class="w-[76px] m-2 rounded-[12px] bg-[#172B4D] text-white flex flex-col justify-between items-center py-3 shrink-0 sticky top-2 h-[calc(100vh-16px)] z-40 select-none shadow-md">
        <div class="w-full flex-1 min-h-0 overflow-y-auto flex flex-col items-center [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
            {{-- Top Hex Geometric Logo (Businevo) --}}
            <a href="{{ route('app.home') }}" class="w-10 h-10 shrink-0 flex items-center justify-center rounded-[10px] hover:bg-white/10 transition" title="{{ $practice->practice_name }}">
                <svg class="w-7 h-7 text-[#0F8B8D]" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M16 3.5L26.5 9.5v4.2L17.5 18.8M26.5 17.5v5L16 28.5 5.5 22.5v-13L16 3.5"/>
                    <path d="M12.5 11.5h6.5a2.5 2.5 0 010 5h-6.5v-5zm0 5h7a2.5 2.5 0 010 5h-7v-5z" fill="currentColor" stroke="none"/>
                </svg>
            </a>

            <div class="w-9 h-[1px] bg-white/15 my-2 shrink-0"></div>

            @php
                $isActive = fn (string $pattern) => request()->routeIs($pattern);
                $navClass = fn (string $pattern) => $isActive($pattern)
                    ? 'bg-[#0F8B8D] text-white font-semibold shadow-sm'
                    : 'text-slate-300 hover:bg-white/10 hover:text-white font-medium';
            @endphp

            <a href="{{ route('app.home') }}" class="w-full py-1.5 flex flex-col items-center gap-0.5 text-[10px] transition shrink-0 {{ $navClass('app.home') }}">
                <i class="fa-solid fa-house text-[14px]"></i>
                <span>Home</span>
            </a>

            @if($user->canAccessModule('dashboard'))
            <a href="{{ route('app.dashboard') }}" class="w-full py-1.5 flex flex-col items-center gap-0.5 text-[10px] transition shrink-0 {{ $navClass('app.dashboard') }}">
                <i class="fa-solid fa-table-cells-large text-[14px]"></i>
                <span>Dashboard</span>
            </a>
            @endif

            @if($user->canAccessModule('clients'))
            <a href="{{ route('app.clients.index') }}" class="w-full py-1.5 flex flex-col items-center gap-0.5 text-[10px] transition shrink-0 {{ $navClass('app.clients.*') }}">
                <i class="fa-solid fa-users text-[14px]"></i>
                <span>Clients</span>
            </a>
            @endif

            <a href="{{ route('app.services.index') }}" class="w-full py-1.5 flex flex-col items-center gap-0.5 text-[10px] transition shrink-0 {{ $navClass('app.services.*') }}">
                <i class="fa-solid fa-sliders text-[14px]"></i>
                <span>Services</span>
            </a>

            @if($user->canAccessModule('deals'))
            <a href="{{ route('app.deals.index') }}" class="w-full py-1.5 flex flex-col items-center gap-0.5 text-[10px] transition shrink-0 {{ $navClass('app.deals.*') }}">
                <i class="fa-regular fa-money-bill-1 text-[14px]"></i>
                <span>Deals</span>
            </a>
            @endif

            @if($user->canAccessModule('jobs'))
            <a href="{{ route('app.jobs.index') }}" class="w-full py-1.5 flex flex-col items-center gap-0.5 text-[10px] transition shrink-0 {{ $navClass('app.jobs.*') }}">
                <i class="fa-solid fa-list-check text-[14px]"></i>
                <span>Jobs</span>
            </a>
            @endif

            <a href="{{ route('app.deadlines.index') }}" class="w-full py-1.5 flex flex-col items-center gap-0.5 text-[10px] transition shrink-0 {{ $navClass('app.deadlines.*') }}">
                <i class="fa-regular fa-calendar-check text-[14px]"></i>
                <span>Deadlines</span>
            </a>

            @if($user->canAccessModule('time_logs'))
            <a href="{{ route('app.time-logs.index') }}" class="w-full py-1.5 flex flex-col items-center gap-0.5 text-[10px] transition shrink-0 {{ $navClass('app.time-logs.*') }}">
                <i class="fa-regular fa-clock text-[14px]"></i>
                <span>Time logs</span>
            </a>
            @endif

            <a href="{{ route('app.reports.index') }}" class="w-full py-1.5 flex flex-col items-center gap-0.5 text-[10px] transition shrink-0 {{ $navClass('app.reports.*') }}">
                <i class="fa-solid fa-chart-pie text-[14px]"></i>
                <span>Reports</span>
            </a>

            <a href="{{ route('app.aml.index') }}" class="w-full py-1.5 flex flex-col items-center gap-0.5 text-[10px] transition shrink-0 {{ $navClass('app.aml.*') }}">
                <i class="fa-solid fa-user-shield text-[14px]"></i>
                <span>AML</span>
            </a>
        </div>

        {{-- Bottom Profile & Help --}}
        <div class="w-full flex flex-col items-center space-y-1.5 relative pt-2 shrink-0">
            <div class="w-9 h-[1px] bg-white/15 mb-1"></div>

            <button @click="profileMenu = !profileMenu" class="w-full py-1 flex flex-col items-center gap-0.5 text-[10px] text-slate-300 hover:text-white font-medium transition">
                <span class="w-8 h-8 rounded-full bg-[#0F8B8D] ring-2 ring-white/20 text-white flex items-center justify-center text-[11px] font-semibold">{{ $initials }}</span>
                <span>Profile</span>
            </button>

            <div x-show="profileMenu" @click.outside="profileMenu = false" class="fixed left-[92px] bottom-12 w-56 bg-white text-[#64748B] rounded-[12px] shadow-xl border border-[#E2E8F0] p-2 text-xs z-50" style="display: none;">
                <div class="px-3 py-2 border-b border-[#E2E8F0]">
                    <div class="font-semibold text-[#172B4D]">{{ $user->name }}</div>
                    <div class="text-[#64748B] truncate">{{ $user->email }}</div>
                </div>
                <a href="{{ route('app.company-profile.edit') }}" class="block px-3 py-2 rounded hover:bg-[#F7F9FC] font-semibold text-[#0F8B8D]">Firm Profile</a>
                <a href="{{ route('app.services.index') }}" class="block px-3 py-2 rounded hover:bg-[#F7F9FC] text-[#172B4D]">Service Management</a>
                <a href="{{ route('app.proposals.index') }}" class="block px-3 py-2 rounded hover:bg-[#F7F9FC] text-[#172B4D]">Proposals &amp; LoEs</a>
                <a href="{{ route('app.workflows.index') }}" class="block px-3 py-2 rounded hover:bg-[#F7F9FC] text-[#172B4D]">Workflows</a>
                <a href="{{ route('app.invoicing.index') }}" class="block px-3 py-2 rounded hover:bg-[#F7F9FC] text-[#172B4D]">Invoicing</a>
                <a href="{{ route('app.communications.index') }}" class="block px-3 py-2 rounded hover:bg-[#F7F9FC] text-[#172B4D]">Communications &amp; Rules</a>
                <a href="{{ route('app.portal.index') }}" class="block px-3 py-2 rounded hover:bg-[#F7F9FC] text-[#172B4D]">Client Portal &amp; Forms</a>
                <a href="{{ route('app.settings.index') }}" class="block px-3 py-2 rounded hover:bg-[#F7F9FC] text-[#172B4D]">Practice Settings</a>
                <form method="POST" action="{{ route('logout') }}" class="mt-1 pt-1 border-t border-[#E2E8F0]">
                    @csrf
                    <button type="submit" class="w-full text-left px-3 py-2 rounded text-red-600 hover:bg-red-50 font-semibold">Sign out</button>
                </form>
            </div>

            <button @click="helpOpen = !helpOpen" class="w-full py-1.5 flex flex-col items-center gap-1 text-[10px] text-slate-300 hover:text-white font-medium transition">
                <i class="fa-regular fa-circle-question text-[15px]"></i>
                <span>Help</span>
            </button>
        </div>
    </aside>

    {{-- Main Right Area --}}
    <div class="flex-1 flex flex-col min-w-0 relative">
        {{-- Clean White Top Header --}}
        <header class="bg-white border-b border-[#E2E8F0] px-6 h-14 flex items-center justify-between gap-4 sticky top-0 z-30">
            <div class="flex items-center gap-3 min-w-0">
                @yield('page_header_left')
                @unless(View::hasSection('page_header_left'))
                    <h1 class="text-[15px] font-semibold text-[#163A3A] truncate">@yield('page_title', 'Home')</h1>
                @endunless
            </div>

            {{-- Right Header Controls --}}
            <div class="flex items-center gap-2.5 text-xs relative">
                {{-- Timer Pill --}}
                <button @click="timerMenu = !timerMenu"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border transition font-appMono text-xs {{ $runningTimer ? 'border-[#0F766E] bg-[#CCFBF1] text-[#0F766E]' : 'border-[#E2E8F0] bg-white text-[#163A3A] hover:border-[#14B8A6]' }}">
                    <i class="fa-regular fa-clock"></i>
                    <span>{{ $runningTimer ? 'Running' : '0:00:00' }}</span>
                    <i class="fa-solid fa-chevron-down text-[10px] opacity-60"></i>
                </button>

                {{-- Timer Popover ("Recent activities") --}}
                <div x-show="timerMenu" @click.outside="timerMenu = false"
                     class="absolute right-28 top-11 w-80 bg-white rounded-[12px] shadow-2xl border border-[#E2E8F0] z-50 overflow-hidden" style="display: none;">
                    <div class="px-4 py-3 border-b border-[#E2E8F0] flex items-center justify-between">
                        <span class="font-bold text-sm text-[#163A3A]">Recent activities</span>
                        <div class="flex items-center gap-2.5 text-[#94A3A8]">
                            <a href="{{ url()->current() }}" title="Refresh" class="hover:text-[#0F766E]"><i class="fa-solid fa-rotate text-xs"></i></a>
                            <button @click="timerMenu = false" class="text-base leading-none hover:text-[#163A3A]"><i class="fa-solid fa-xmark"></i></button>
                        </div>
                    </div>

                    <div class="p-5 text-center space-y-2">
                        @if($runningTimer)
                            <div class="p-3 rounded-[8px] bg-[#CCFBF1]/40 border border-[#14B8A6] text-left space-y-2">
                                <div class="text-[11px] font-appMono text-[#0F766E] font-semibold">TIMER RUNNING</div>
                                <div class="font-semibold text-[#163A3A]">{{ $runningTimer->description }}</div>
                                <form method="POST" action="{{ route('app.time-logs.stop', $runningTimer) }}">
                                    @csrf
                                    <button type="submit" class="w-full py-1.5 rounded bg-red-600 hover:bg-red-700 text-white font-semibold">Stop &amp; Save</button>
                                </form>
                            </div>
                        @else
                            <div class="py-3 space-y-1.5">
                                <i class="fa-solid fa-stopwatch text-2xl text-[#94A3A8]"></i>
                                <div class="font-bold text-sm text-[#163A3A]">No recent activity</div>
                                <div class="text-xs text-[#526568]">Start a quick timer or add a time log below.</div>
                            </div>
                        @endif

                        <form x-show="quickTimerForm" method="POST" action="{{ route('app.time-logs.start') }}" class="pt-2 space-y-2 text-left" style="display: none;">
                            @csrf
                            <input type="text" name="description" required placeholder="What are you working on?" class="w-full px-3 py-1.5 rounded border border-[#E2E8F0] text-xs">
                            <button type="submit" class="w-full py-1.5 rounded btn-teal-primary font-semibold text-xs">Begin Timer</button>
                        </form>
                    </div>

                    <div class="px-4 py-3 border-t border-[#E2E8F0] bg-[#F4F8F8] space-y-2.5 text-center">
                        <div class="flex items-center justify-center gap-2">
                            <button type="button" @click="quickTimerForm = !quickTimerForm"
                                    class="px-3.5 py-2 rounded-[8px] btn-teal-primary font-semibold inline-flex items-center gap-1.5">
                                <i class="fa-solid fa-stopwatch"></i> Start quick timer
                            </button>
                            <a href="{{ route('app.time-logs.index') }}"
                               class="px-3.5 py-2 rounded-[8px] btn-teal-outline font-semibold inline-flex items-center gap-1">
                                <i class="fa-solid fa-plus"></i> New time log
                            </a>
                        </div>
                        <a href="{{ route('app.time-logs.index') }}" class="inline-flex items-center gap-1.5 text-xs text-[#0F766E] hover:underline font-medium">
                            <i class="fa-regular fa-eye"></i> View all time logs
                        </a>
                    </div>
                </div>

                {{-- + New Teal Button --}}
                <div class="relative">
                    <button @click="newMenu = !newMenu" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-[6px] btn-teal-primary font-semibold text-xs">
                        <i class="fa-solid fa-plus text-[10px]"></i> New
                    </button>
                    <div x-show="newMenu" @click.outside="newMenu = false" class="absolute right-0 top-10 w-44 bg-white rounded-[12px] shadow-xl border border-[#E2E8F0] p-2 z-50 text-xs space-y-0.5" style="display: none;">
                        <a href="{{ route('app.jobs.index') }}?new=1" class="flex items-center gap-2.5 px-3 py-2 rounded-[8px] hover:bg-[#CCFBF1]/40 text-[#163A3A] font-medium">
                            <i class="fa-solid fa-list-check text-[#0F766E] w-4"></i> New task
                        </a>
                        <a href="{{ route('app.clients.create') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-[8px] hover:bg-[#CCFBF1]/40 text-[#163A3A] font-medium">
                            <i class="fa-solid fa-user-plus text-[#0F766E] w-4"></i> New client
                        </a>
                        <a href="{{ route('app.deals.index') }}?new=1" class="flex items-center gap-2.5 px-3 py-2 rounded-[8px] hover:bg-[#CCFBF1]/40 text-[#163A3A] font-medium">
                            <i class="fa-regular fa-money-bill-1 text-[#0F766E] w-4"></i> New deal
                        </a>
                    </div>
                </div>

                {{-- Megaphone & Bell --}}
                <a href="{{ route('app.communications.index') }}" class="px-2 py-1 text-[#526568] hover:text-[#0F766E] inline-flex items-center gap-1.5 transition" title="Announcements">
                    <i class="fa-solid fa-bullhorn"></i>
                    <span class="px-1.5 py-0.5 rounded-full bg-[#CCFBF1] text-[#0F766E] text-[10px] font-semibold">0</span>
                    <i class="fa-solid fa-chevron-down text-[9px] opacity-60"></i>
                </a>
                {{-- Notifications Bell Dropdown --}}
                <div class="relative">
                    <button type="button" @click="notifMenu = !notifMenu"
                            class="px-2 py-1 text-[#526568] hover:text-[#0F766E] inline-flex items-center gap-1.5 transition" title="Notifications">
                        <i class="fa-regular fa-bell"></i>
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-semibold {{ $unreadNotifCount > 0 ? 'bg-[#0F766E] text-white' : 'bg-[#CCFBF1] text-[#0F766E]' }}">{{ $unreadNotifCount }}</span>
                        <i class="fa-solid fa-chevron-down text-[9px] opacity-60"></i>
                    </button>

                    <div x-show="notifMenu" @click.outside="notifMenu = false"
                         class="absolute right-0 top-10 w-80 sm:w-96 bg-white rounded-[12px] shadow-2xl border border-[#E2E8F0] z-50 overflow-hidden" style="display: none;">
                        <div class="px-4 py-3 border-b border-[#E2E8F0] flex items-center justify-between bg-[#F4F8F8]">
                            <span class="font-bold text-sm text-[#163A3A]">Notifications @if($unreadNotifCount > 0)<span class="ml-1 text-xs font-semibold text-[#0F766E]">({{ $unreadNotifCount }} new)</span>@endif</span>
                            @if($unreadNotifCount > 0)
                                <form method="POST" action="{{ route('app.notifications.read') }}">
                                    @csrf
                                    <button type="submit" class="text-[11px] font-semibold text-[#0F766E] hover:underline">Mark all read</button>
                                </form>
                            @endif
                        </div>
                        <div class="max-h-80 overflow-y-auto divide-y divide-[#E2E8F0]">
                            @forelse($recentNotifs as $notif)
                                <a href="{{ route('app.notifications.open', $notif) }}"
                                   class="block px-4 py-3 hover:bg-[#F4F8F8] transition {{ is_null($notif->read_at) ? 'bg-[#CCFBF1]/20' : '' }}">
                                    <div class="flex items-start gap-2.5">
                                        <span class="mt-1 w-2 h-2 rounded-full shrink-0 {{ is_null($notif->read_at) ? 'bg-[#0F766E]' : 'bg-transparent' }}"></span>
                                        <div class="min-w-0 flex-1">
                                            <div class="text-xs font-semibold text-[#163A3A] truncate">{{ $notif->title }}</div>
                                            @if($notif->body)
                                                <div class="text-[11px] text-[#526568] line-clamp-2 mt-0.5">{{ $notif->body }}</div>
                                            @endif
                                            <div class="text-[10px] text-[#94A3A8] mt-1">{{ $notif->created_at->diffForHumans() }}</div>
                                        </div>
                                    </div>
                                </a>
                            @empty
                                <div class="p-6 text-center text-xs text-[#94A3A8]">No notifications yet.</div>
                            @endforelse
                        </div>
                    </div>
                </div>

                {{-- Search Icon --}}
                <button @click="searchOpen = true; $nextTick(() => $refs.globalSearchInput?.focus())" class="p-1.5 text-[#526568] hover:text-[#0F766E] transition" title="Search active clients & prospects">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </button>
            </div>
        </header>

        {{-- Centered "SEARCH ACTIVE CLIENTS & PROSPECTS" Modal --}}
        <div x-show="searchOpen" class="fixed inset-0 z-50 bg-[#073B3A]/45 flex items-center justify-center p-4" style="display: none;">
            <div @click.outside="searchOpen = false" class="bg-white rounded-[16px] shadow-2xl border border-[#E2E8F0] w-full max-w-xl p-6 space-y-3 text-xs">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-[#526568]">SEARCH ACTIVE CLIENTS &amp; PROSPECTS</span>
                    <button type="button" @click="searchOpen = false" class="text-[#94A3A8] hover:text-[#163A3A] text-lg leading-none"><i class="fa-solid fa-xmark"></i></button>
                </div>

                <div class="relative">
                    <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-[#0F766E] text-sm"></i>
                    <input x-ref="globalSearchInput" type="text" x-model="searchQ" @input.debounce.250ms="doQuickSearch()"
                           placeholder="Type a name, email, phone number or reference"
                           class="w-full pl-10 pr-4 py-3 rounded-[10px] border-2 border-[#0F766E] text-sm text-[#163A3A] focus:outline-none">
                </div>

                <p class="text-[11px] text-[#526568] leading-relaxed">
                    <strong>3 characters minimum.</strong> <strong>Search by:</strong> client name, email, mobile, telephone, UTR, NINO, VAT number, PAYE Reference or PAYE Accounts Office Reference.
                </p>

                <div x-show="searchLoading" class="text-center py-3 text-[#94A3A8]">Searching...</div>

                <div x-show="!searchLoading && searchResults.length > 0" class="divide-y divide-[#E2E8F0] border border-[#E2E8F0] rounded-[10px] overflow-hidden max-h-60 overflow-y-auto">
                    <template x-for="c in searchResults" :key="c.id">
                        <a :href="'/app/clients/' + c.id" class="block px-4 py-2.5 hover:bg-[#CCFBF1]/35 transition">
                            <div class="flex items-center justify-between">
                                <span class="font-semibold text-[#163A3A]" x-text="c.company_name"></span>
                                <span class="px-2 py-0.5 rounded bg-[#CCFBF1] text-[#0F766E] font-appMono text-[10px] capitalize" x-text="c.status"></span>
                            </div>
                            <div class="text-[11px] text-[#526568]" x-text="(c.contact_name || '') + (c.contact_email ? ' · ' + c.contact_email : '')"></div>
                        </a>
                    </template>
                </div>

                <div x-show="!searchLoading && searchQ.trim().length >= 3 && searchResults.length === 0" class="text-center py-4 text-[#94A3A8]">
                    No matching active clients or prospects found.
                </div>
            </div>
        </div>

        <main class="flex-1 @yield('main_padding', 'p-6')">
            @if(session('success'))
                <div class="mb-4 p-3 rounded-[10px] bg-[#CCFBF1]/60 border border-[#14B8A6] text-[#073B3A] text-xs font-medium flex items-center gap-2">
                    <i class="fa-solid fa-circle-check text-[#0F766E]"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif
            @if($errors->any())
                <div class="mb-4 p-3 rounded-[10px] bg-red-50 border border-red-200 text-red-700 text-xs">
                    <ul class="list-disc pl-4 space-y-0.5">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
                </div>
            @endif

            @yield('content')
        </main>

        {{-- Floating Vertical "Need help?" Tab --}}
        <button @click="helpOpen = !helpOpen"
                class="fixed right-0 bottom-14 z-40 bg-[#0F766E] hover:bg-[#0D9488] text-white text-xs font-semibold px-2.5 py-3.5 rounded-l-[8px] shadow-lg transition"
                style="writing-mode: vertical-rl; transform: rotate(180deg);">
            Need help?
        </button>

        {{-- Help Drawer Modal --}}
        <div x-show="helpOpen" @click.outside="helpOpen = false" class="fixed right-4 bottom-16 w-80 bg-white rounded-[16px] shadow-2xl border border-[#E2E8F0] p-5 z-50 text-xs space-y-3" style="display: none;">
            <div class="flex items-center justify-between">
                <span class="font-bold text-[#163A3A] text-sm">Businevo Support &amp; Shortcuts</span>
                <button @click="helpOpen = false" class="text-[#94A3A8] hover:text-[#163A3A] text-base"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <p class="text-[#526568]">Quick access to every workspace module:</p>
            <div class="grid grid-cols-2 gap-2 font-medium">
                <a href="{{ route('app.proposals.index') }}" class="p-2 rounded bg-[#F4F8F8] hover:bg-[#CCFBF1]/50 text-[#163A3A]">Proposals &amp; LoEs</a>
                <a href="{{ route('app.workflows.index') }}" class="p-2 rounded bg-[#F4F8F8] hover:bg-[#CCFBF1]/50 text-[#163A3A]">Workflows</a>
                <a href="{{ route('app.invoicing.index') }}" class="p-2 rounded bg-[#F4F8F8] hover:bg-[#CCFBF1]/50 text-[#163A3A]">Invoicing</a>
                <a href="{{ route('app.portal.index') }}" class="p-2 rounded bg-[#F4F8F8] hover:bg-[#CCFBF1]/50 text-[#163A3A]">Client Portal</a>
                <a href="{{ route('app.settings.index') }}" class="p-2 rounded bg-[#F4F8F8] hover:bg-[#CCFBF1]/50 text-[#163A3A]">Settings &amp; Modules</a>
                <a href="{{ route('home') }}" class="p-2 rounded bg-[#F4F8F8] hover:bg-[#CCFBF1]/50 text-[#163A3A]">Public Site</a>
            </div>
        </div>
    </div>
</body>
</html>
