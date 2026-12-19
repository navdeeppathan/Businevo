<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', ($client->company_name ?? 'Client') . ' — Client Portal')</title>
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
<body class="bg-[#F7F9FC] text-[#64748B] font-app antialiased min-h-screen flex" x-data="{ mobileNav: false, notifMenu: false, passwordModal: {{ ($portalUser->must_change_password ?? false) ? 'true' : 'false' }} }">

    {{-- Client Portal Sidebar (#172B4D) --}}
    <aside class="hidden md:flex w-60 m-2 rounded-[12px] bg-[#172B4D] text-white flex-col justify-between py-4 px-3 shrink-0 sticky top-2 h-[calc(100vh-16px)] shadow-md">
        <div class="space-y-4">
            <div class="px-2.5 flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-[8px] bg-[#0F8B8D] flex items-center justify-center font-bold text-white text-sm">
                    {{ strtoupper(substr($tenant->name ?? 'B', 0, 1)) }}
                </div>
                <div class="min-w-0">
                    <div class="font-bold text-sm text-white truncate">{{ $tenant->name ?? 'Businevo' }}</div>
                    <div class="text-[10px] text-teal-300 font-mono uppercase">Client Portal</div>
                </div>
            </div>

            <div class="h-[1px] bg-white/10"></div>

            @php
                $navItem = fn (string $route) => request()->routeIs($route)
                    ? 'bg-[#0F8B8D] text-white font-semibold'
                    : 'text-slate-300 hover:bg-white/10 hover:text-white font-medium';
            @endphp

            <nav class="space-y-1 text-xs">
                <a href="{{ route('portal.dashboard') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-[8px] transition-colors {{ $navItem('portal.dashboard') }}">
                    <i class="fa-solid fa-house w-4 text-center"></i> <span>Overview</span>
                </a>
                <a href="{{ route('portal.services') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-[8px] transition-colors {{ $navItem('portal.services') }}">
                    <i class="fa-solid fa-briefcase w-4 text-center"></i> <span>My Services</span>
                </a>
                <a href="{{ route('portal.documents') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-[8px] transition-colors {{ $navItem('portal.documents') }}">
                    <i class="fa-regular fa-folder-open w-4 text-center"></i> <span>Documents</span>
                </a>
                <a href="{{ route('portal.agreements') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-[8px] transition-colors {{ $navItem('portal.agreements') }}">
                    <i class="fa-solid fa-file-signature w-4 text-center"></i> <span>Agreements &amp; E-Sign</span>
                </a>
                <a href="{{ route('portal.deadlines') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-[8px] transition-colors {{ $navItem('portal.deadlines') }}">
                    <i class="fa-regular fa-calendar-check w-4 text-center"></i> <span>Deadlines</span>
                </a>
                <a href="{{ route('portal.invoices') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-[8px] transition-colors {{ $navItem('portal.invoices') }}">
                    <i class="fa-solid fa-file-invoice-dollar w-4 text-center"></i> <span>Invoices</span>
                </a>
                <a href="{{ route('portal.messages') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-[8px] transition-colors {{ $navItem('portal.messages') }}">
                    <i class="fa-regular fa-comments w-4 text-center"></i> <span>Messages</span>
                </a>
                <a href="{{ route('portal.forms') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-[8px] transition-colors {{ $navItem('portal.forms') }}">
                    <i class="fa-regular fa-rectangle-list w-4 text-center"></i> <span>Forms</span>
                </a>
                <a href="{{ route('portal.profile') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-[8px] transition-colors {{ $navItem('portal.profile') }}">
                    <i class="fa-regular fa-building w-4 text-center"></i> <span>Company Profile</span>
                </a>
            </nav>
        </div>

        <div class="pt-3 border-t border-white/10 space-y-2 text-xs">
            <button type="button" @click="passwordModal = true" class="w-full text-left flex items-center gap-2.5 px-3 py-2 rounded-[8px] text-slate-300 hover:bg-white/10 hover:text-white">
                <i class="fa-solid fa-key w-4 text-center"></i> <span>Change Password</span>
            </button>
            <form method="POST" action="{{ route('portal.logout') }}">
                @csrf
                <button type="submit" class="w-full text-left flex items-center gap-2.5 px-3 py-2 rounded-[8px] text-red-300 hover:bg-red-500/20">
                    <i class="fa-solid fa-right-from-bracket w-4 text-center"></i> <span>Sign Out</span>
                </button>
            </form>
        </div>
    </aside>

    {{-- Main Right Area --}}
    <div class="flex-1 flex flex-col min-w-0">
        <header class="bg-white border-b border-[#E2E8F0] px-6 h-14 flex items-center justify-between gap-4 sticky top-0 z-30">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" @click="mobileNav = !mobileNav" class="md:hidden text-[#172B4D]"><i class="fa-solid fa-bars"></i></button>
                <span class="font-bold text-[#172B4D] truncate">{{ $client->company_name }}</span>
                <span class="hidden sm:inline text-xs text-[#64748B]">&middot; {{ $client->business_type }}</span>
            </div>
            @php
                $portalNotifs = \App\Models\AppNotification::withoutGlobalScope('tenant')->forClient($client->id)->latest()->take(15)->get();
                $portalUnreadCount = \App\Models\AppNotification::withoutGlobalScope('tenant')->forClient($client->id)->unread()->count();
            @endphp
            <div class="flex items-center gap-3 text-xs relative">
                {{-- Client Portal Notifications Bell --}}
                <div class="relative">
                    <button type="button" @click="notifMenu = !notifMenu"
                            class="px-2.5 py-1.5 rounded-[8px] border border-[#E2E8F0] hover:border-[#0F8B8D] text-[#172B4D] inline-flex items-center gap-1.5 transition" title="Notifications">
                        <i class="fa-regular fa-bell"></i>
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-semibold {{ $portalUnreadCount > 0 ? 'bg-[#0F8B8D] text-white' : 'bg-[#F7F9FC] text-[#64748B]' }}">{{ $portalUnreadCount }}</span>
                    </button>

                    <div x-show="notifMenu" @click.outside="notifMenu = false"
                         class="absolute right-0 top-10 w-80 sm:w-96 bg-white rounded-[12px] shadow-2xl border border-[#E2E8F0] z-50 overflow-hidden" style="display: none;">
                        <div class="px-4 py-3 border-b border-[#E2E8F0] flex items-center justify-between bg-[#F7F9FC]">
                            <span class="font-bold text-sm text-[#172B4D]">Notifications @if($portalUnreadCount > 0)<span class="ml-1 text-xs font-semibold text-[#0F8B8D]">({{ $portalUnreadCount }} new)</span>@endif</span>
                            @if($portalUnreadCount > 0)
                                <form method="POST" action="{{ route('portal.notifications.read') }}">
                                    @csrf
                                    <button type="submit" class="text-[11px] font-semibold text-[#0F8B8D] hover:underline">Mark all read</button>
                                </form>
                            @endif
                        </div>
                        <div class="max-h-80 overflow-y-auto divide-y divide-[#E2E8F0]">
                            @forelse($portalNotifs as $notif)
                                <a href="{{ route('portal.notifications.open', $notif) }}"
                                   class="block px-4 py-3 hover:bg-[#F7F9FC] transition {{ is_null($notif->read_at) ? 'bg-[#0F8B8D]/5' : '' }}">
                                    <div class="flex items-start gap-2.5">
                                        <span class="mt-1 w-2 h-2 rounded-full shrink-0 {{ is_null($notif->read_at) ? 'bg-[#0F8B8D]' : 'bg-transparent' }}"></span>
                                        <div class="min-w-0 flex-1">
                                            <div class="text-xs font-semibold text-[#172B4D] truncate">{{ $notif->title }}</div>
                                            @if($notif->body)
                                                <div class="text-[11px] text-[#64748B] line-clamp-2 mt-0.5">{{ $notif->body }}</div>
                                            @endif
                                            <div class="text-[10px] text-[#94A3A8] mt-1">{{ $notif->created_at->diffForHumans() }}</div>
                                        </div>
                                    </div>
                                </a>
                            @empty
                                <div class="p-6 text-center text-xs text-[#64748B]">No notifications yet.</div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <span class="hidden sm:inline text-[#64748B]">Signed in as <strong class="text-[#172B4D]">{{ $portalUser->name }}</strong></span>
                <button type="button" @click="passwordModal = true" class="px-2.5 py-1 rounded border border-[#E2E8F0] text-[#172B4D] hover:border-[#0F8B8D]">Security</button>
            </div>
        </header>

        {{-- Mobile Nav Drawer --}}
        <div x-show="mobileNav" class="md:hidden bg-[#172B4D] text-white px-4 py-3 space-y-1 text-xs" style="display: none;">
            <a href="{{ route('portal.dashboard') }}" class="block py-1.5">Overview</a>
            <a href="{{ route('portal.services') }}" class="block py-1.5">My Services</a>
            <a href="{{ route('portal.documents') }}" class="block py-1.5">Documents</a>
            <a href="{{ route('portal.agreements') }}" class="block py-1.5">Agreements &amp; E-Sign</a>
            <a href="{{ route('portal.deadlines') }}" class="block py-1.5">Deadlines</a>
            <a href="{{ route('portal.invoices') }}" class="block py-1.5">Invoices</a>
            <a href="{{ route('portal.messages') }}" class="block py-1.5">Messages</a>
            <a href="{{ route('portal.forms') }}" class="block py-1.5">Forms</a>
            <a href="{{ route('portal.profile') }}" class="block py-1.5">Company Profile</a>
        </div>

        <main class="p-6 flex-1 space-y-5">
            @if(session('success'))
                <div class="p-3.5 rounded-[10px] bg-[#0F8B8D]/10 border border-[#0F8B8D]/30 text-[#172B4D] text-xs font-medium flex items-center gap-2">
                    <i class="fa-solid fa-circle-check text-[#0F8B8D]"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="p-3.5 rounded-[10px] bg-red-50 border border-red-200 text-red-700 text-xs">
                    <ul class="list-disc pl-4 space-y-0.5">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if($portalUser->must_change_password)
                <div class="p-4 rounded-[10px] bg-amber-50 border border-amber-300 text-amber-900 text-xs flex flex-wrap items-center justify-between gap-3">
                    <span><i class="fa-solid fa-shield-exclamation mr-1.5"></i> For your security, please update your temporary password.</span>
                    <button type="button" @click="passwordModal = true" class="px-3 py-1.5 rounded-[6px] bg-[#172B4D] text-white font-semibold">Set New Password</button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    {{-- Change Password Modal --}}
    <div x-show="passwordModal" class="fixed inset-0 z-50 bg-[#172B4D]/50 flex items-center justify-center p-4" style="display: none;">
        <div @click.outside="if (!{{ $portalUser->must_change_password ? 'true' : 'false' }}) passwordModal = false" class="bg-white rounded-[16px] border border-[#E2E8F0] shadow-2xl w-full max-w-md p-6 space-y-4 text-xs">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-[#172B4D]">{{ $portalUser->must_change_password ? 'Set Your New Portal Password' : 'Change Portal Password' }}</h2>
                @if(! $portalUser->must_change_password)
                    <button type="button" @click="passwordModal = false" class="text-[#64748B] hover:text-[#172B4D] text-lg">&times;</button>
                @endif
            </div>
            <form method="POST" action="{{ route('portal.password.update') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">New Password (min 8 chars)</label>
                    <input type="password" name="password" required minlength="8" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">
                </div>
                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Confirm New Password</label>
                    <input type="password" name="password_confirmation" required minlength="8" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">
                </div>
                <button type="submit" class="w-full py-2.5 rounded-[8px] bg-[#0F8B8D] hover:bg-[#0c7476] text-white font-semibold">Update Password</button>
            </form>
        </div>
    </div>
</body>
</html>
