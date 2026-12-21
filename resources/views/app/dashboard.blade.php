@extends('layouts.app')

@section('page_title', 'Dashboard')
@section('main_padding', 'p-0')

@section('content')
<div class="p-6 space-y-5 text-xs">

    {{-- Top Greeting + Period Selector --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-[#163A3A]">Dashboard</h1>
            <p class="text-[#526568] mt-0.5">Welcome back, {{ $user->name }}! Here&rsquo;s what&rsquo;s happening with {{ $practice->practice_name }} today.</p>
        </div>
        <div class="flex items-center gap-2">
            <div class="inline-flex rounded-[8px] border border-[#E2E8F0] bg-white overflow-hidden shadow-sm">
                <a href="{{ route('app.dashboard', ['months' => 3]) }}" class="px-3 py-1.5 font-semibold {{ $months === 3 ? 'bg-[#073B3A] text-white' : 'text-[#526568] hover:bg-[#F4F8F8]' }}">3 Months</a>
                <a href="{{ route('app.dashboard', ['months' => 6]) }}" class="px-3 py-1.5 border-l border-[#E2E8F0] font-semibold {{ $months === 6 ? 'bg-[#073B3A] text-white' : 'text-[#526568] hover:bg-[#F4F8F8]' }}">6 Months</a>
                <a href="{{ route('app.dashboard', ['months' => 12]) }}" class="px-3 py-1.5 border-l border-[#E2E8F0] font-semibold {{ $months === 12 ? 'bg-[#073B3A] text-white' : 'text-[#526568] hover:bg-[#F4F8F8]' }}">1 Year</a>
            </div>
        </div>
    </div>

    {{-- Row 1: 4 Soft-Tinted KPI Cards (Exact Gradient + Watermark Design) --}}
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
        {{-- Card 1: Mint Green --}}
        <a href="{{ route('app.clients.index') }}"
           style="background: linear-gradient(135deg, #E8FBF3 0%, #F5FEFA 100%); border-color: #C7F2DF;"
           class="relative overflow-hidden rounded-[14px] border p-5 shadow-sm hover:shadow-md transition">
            <div class="flex items-start gap-3.5 relative z-10">
                <span style="background: #B9F2D9; color: #047857;" class="w-11 h-11 rounded-[12px] flex items-center justify-center text-lg shrink-0">
                    <i class="fa-solid fa-briefcase"></i>
                </span>
                <div>
                    <div class="text-xs font-medium text-[#374151]">Total Clients</div>
                    <div class="text-2xl font-bold text-[#111827] leading-tight mt-0.5">{{ $kpis['total_clients'] }}</div>
                    <div class="mt-2 text-[11px] font-semibold text-[#059669]">
                        <i class="fa-solid fa-arrow-up text-[9px] mr-0.5"></i> +{{ $kpis['clients_this_month'] }} this month
                    </div>
                </div>
            </div>
            <i class="fa-solid fa-users absolute -bottom-1 right-3 text-4xl pointer-events-none" style="color: #A7EBD0; opacity: 0.65;"></i>
        </a>

        {{-- Card 2: Soft Sky Blue --}}
        <a href="{{ route('app.invoicing.index') }}"
           style="background: linear-gradient(135deg, #EDF4FF 0%, #F7FAFF 100%); border-color: #D6E6FF;"
           class="relative overflow-hidden rounded-[14px] border p-5 shadow-sm hover:shadow-md transition">
            <div class="flex items-start gap-3.5 relative z-10">
                <span style="background: #DCE9FE; color: #1D4ED8;" class="w-11 h-11 rounded-[12px] flex items-center justify-center text-lg shrink-0">
                    <i class="fa-solid fa-sterling-sign"></i>
                </span>
                <div>
                    <div class="text-xs font-medium text-[#374151]">Total Receipts</div>
                    <div class="text-2xl font-bold text-[#111827] leading-tight mt-0.5">&pound;{{ number_format($kpis['paid_invoices'], 0) }}</div>
                    <div class="mt-2 text-[11px] font-semibold {{ $kpis['receipt_delta_pct'] >= 0 ? 'text-[#059669]' : 'text-amber-700' }}">
                        <i class="fa-solid {{ $kpis['receipt_delta_pct'] >= 0 ? 'fa-arrow-up' : 'fa-arrow-down' }} text-[9px] mr-0.5"></i>
                        {{ $kpis['receipt_delta_pct'] >= 0 ? '+' : '' }}{{ $kpis['receipt_delta_pct'] }}% vs last month
                    </div>
                </div>
            </div>
            <svg class="absolute bottom-0 right-0 w-24 h-12 pointer-events-none" viewBox="0 0 100 45" fill="none">
                <path d="M5 38 Q 25 22, 42 30 T 72 20 T 98 8" stroke="#60A5FA" stroke-width="2.5" fill="none" stroke-linecap="round"/>
                <path d="M5 38 Q 25 22, 42 30 T 72 20 T 98 8 L 98 45 L 5 45 Z" fill="#93C5FD" fill-opacity="0.22"/>
            </svg>
        </a>

        {{-- Card 3: Warm Amber / Peach --}}
        <a href="{{ route('app.invoicing.index') }}"
           style="background: linear-gradient(135deg, #FFF3E2 0%, #FFF9F0 100%); border-color: #FDE0B8;"
           class="relative overflow-hidden rounded-[14px] border p-5 shadow-sm hover:shadow-md transition">
            <div class="flex items-start gap-3.5 relative z-10">
                <span style="background: #FDE4B8; color: #B45309;" class="w-11 h-11 rounded-[12px] flex items-center justify-center text-lg shrink-0">
                    <i class="fa-regular fa-file-lines"></i>
                </span>
                <div>
                    <div class="text-xs font-medium text-[#374151]">Pending Invoices</div>
                    <div class="text-2xl font-bold text-[#111827] leading-tight mt-0.5">&pound;{{ number_format($kpis['outstanding_invoices'], 0) }}</div>
                    <div class="mt-2 text-[11px] font-semibold {{ $kpis['overdue_invoices_count'] > 0 ? 'text-red-600' : 'text-[#92400E]' }}">
                        <i class="fa-solid fa-triangle-exclamation text-[9px] mr-0.5"></i> {{ $kpis['overdue_invoices_count'] }} overdue
                    </div>
                </div>
            </div>
            <i class="fa-solid fa-file-invoice absolute -bottom-1 right-3 text-4xl pointer-events-none" style="color: #FDBA74; opacity: 0.55;"></i>
        </a>

        {{-- Card 4: Soft Lavender / Purple --}}
        <a href="{{ route('app.time-logs.index') }}"
           style="background: linear-gradient(135deg, #F3EFFF 0%, #FAF8FF 100%); border-color: #E2D9FE;"
           class="relative overflow-hidden rounded-[14px] border p-5 shadow-sm hover:shadow-md transition">
            <div class="flex items-start gap-3.5 relative z-10">
                <span style="background: #E5DCFE; color: #6D28D9;" class="w-11 h-11 rounded-[12px] flex items-center justify-center text-lg shrink-0">
                    <i class="fa-solid fa-wallet"></i>
                </span>
                <div>
                    <div class="text-xs font-medium text-[#374151]">Unbilled Time (T&amp;M)</div>
                    <div class="text-2xl font-bold text-[#111827] leading-tight mt-0.5">&pound;{{ number_format($kpis['unbilled_amount'], 0) }}</div>
                    <div class="mt-2 text-[11px] font-semibold text-[#059669]">
                        <i class="fa-solid fa-arrow-up text-[9px] mr-0.5"></i> {{ $kpis['unbilled_hours'] }} hrs ready to bill
                    </div>
                </div>
            </div>
            <i class="fa-solid fa-wallet absolute -bottom-1 right-3 text-4xl pointer-events-none" style="color: #C4B5FD; opacity: 0.55;"></i>
        </a>
    </div>

    {{-- Row 2: Cash Flow Overview + Dark Teal Health Card + Quick Actions 2x2 --}}
    <div class="grid lg:grid-cols-12 gap-4 items-stretch">
        {{-- Cash Flow Overview --}}
        <div class="lg:col-span-6 bg-white rounded-[14px] border border-[#E2E8F0] p-5 shadow-sm flex flex-col justify-between">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-[#163A3A] flex items-center gap-2">
                        <i class="fa-solid fa-chart-column text-[#059669]"></i> Cash Flow Overview
                    </h2>
                    <p class="text-[11px] text-[#526568] mt-0.5">Your practice cash flow for the last {{ $months }} months</p>
                </div>
                <div class="flex flex-col items-end gap-2">
                    <div class="inline-flex rounded-full border border-[#E2E8F0] bg-[#F8FAFC] p-0.5 text-[11px]">
                        <a href="{{ route('app.dashboard', ['months' => 6]) }}"
                           style="{{ $months === 6 ? 'background:#064E4A;color:#FFFFFF;' : 'color:#526568;' }}"
                           class="px-3 py-1 rounded-full font-semibold transition">6 Months</a>
                        <a href="{{ route('app.dashboard', ['months' => 3]) }}"
                           style="{{ $months === 3 ? 'background:#064E4A;color:#FFFFFF;' : 'color:#526568;' }}"
                           class="px-3 py-1 rounded-full font-semibold transition">3 Months</a>
                        <a href="{{ route('app.dashboard', ['months' => 12]) }}"
                           style="{{ $months === 12 ? 'background:#064E4A;color:#FFFFFF;' : 'color:#526568;' }}"
                           class="px-3 py-1 rounded-full font-semibold transition">1 Year</a>
                    </div>
                    <div class="flex items-center gap-3 text-[11px]">
                        <span class="inline-flex items-center gap-1.5 text-[#526568]"><span class="w-2.5 h-2.5 rounded-full" style="background:#059669;"></span> Receipts</span>
                        <span class="inline-flex items-center gap-1.5 text-[#526568]"><span class="w-2.5 h-2.5 rounded-full" style="background:#3B82F6;"></span> Outstanding</span>
                    </div>
                </div>
            </div>

            <div class="mt-4 flex gap-3 items-stretch">
                {{-- Y-Axis Labels --}}
                <div class="flex flex-col justify-between text-right text-[10px] font-appMono text-[#94A3A8] pb-6 shrink-0">
                    <span>&pound;{{ number_format($maxCashflow, 0) }}</span>
                    <span>&pound;{{ number_format($maxCashflow * 0.66, 0) }}</span>
                    <span>&pound;{{ number_format($maxCashflow * 0.33, 0) }}</span>
                    <span>&pound;0</span>
                </div>

                {{-- Chart Bars with Subtle Gridlines --}}
                <div class="flex-1 relative">
                    <div class="absolute inset-0 bottom-6 flex flex-col justify-between pointer-events-none">
                        <div class="border-b border-[#F1F5F9]"></div>
                        <div class="border-b border-[#F1F5F9]"></div>
                        <div class="border-b border-[#F1F5F9]"></div>
                        <div class="border-b border-[#E2E8F0]"></div>
                    </div>
                    <div class="relative z-10 grid gap-2 items-end h-44 pb-6" style="grid-template-columns: repeat({{ $cashflowMonths->count() }}, minmax(0, 1fr));">
                        @foreach($cashflowMonths as $cm)
                            @php
                                $cH = $cm['collected'] > 0 ? max(10, (int) round(($cm['collected'] / $maxCashflow) * 100)) : 3;
                                $pH = $cm['pending'] > 0 ? max(10, (int) round(($cm['pending'] / $maxCashflow) * 100)) : 3;
                            @endphp
                            <div class="flex flex-col items-center justify-end h-full relative">
                                <div class="flex items-end justify-center gap-1.5 w-full h-full">
                                    <div class="w-4 sm:w-5 rounded-t-[5px] transition-all" style="height: {{ $cH }}%; background: linear-gradient(180deg, #10B981 0%, #059669 100%);" title="Receipts: £{{ number_format($cm['collected'], 2) }}"></div>
                                    <div class="w-4 sm:w-5 rounded-t-[5px] transition-all" style="height: {{ $pH }}%; background: linear-gradient(180deg, #60A5FA 0%, #3B82F6 100%);" title="Outstanding: £{{ number_format($cm['pending'], 2) }}"></div>
                                </div>
                                <span class="absolute -bottom-5 text-[11px] font-medium text-[#526568]">{{ $cm['label'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- Dark Teal Status Card --}}
        <div style="background: linear-gradient(145deg, #064E4A 0%, #033330 100%);"
             class="lg:col-span-3 relative overflow-hidden rounded-[14px] text-white p-6 shadow-md flex flex-col items-center justify-center text-center space-y-3">
            <span style="border: 3px solid #2DD4BF; background: rgba(45, 212, 191, 0.14); box-shadow: 0 0 18px rgba(45, 212, 191, 0.35);"
                  class="w-14 h-14 rounded-full flex items-center justify-center text-2xl relative z-10">
                <i class="fa-solid {{ $kpis['health_score'] >= 75 ? 'fa-check text-[#CCFBF1]' : 'fa-exclamation text-amber-300' }}"></i>
            </span>
            <h2 style="color: #FFFFFF;" class="text-lg font-bold tracking-tight relative z-10">{{ $kpis['health_score'] >= 75 ? "You're on Track!" : 'Attention Needed' }}</h2>
            <p class="text-xs text-[#CCFBF1]/90 leading-relaxed max-w-[210px] relative z-10">
                @if($kpis['receipt_delta_pct'] > 0)
                    Receipts are {{ $kpis['receipt_delta_pct'] }}% higher than last month.
                @else
                    Practice Health Score is {{ $kpis['health_score'] }}/100.
                @endif
            </p>
            <a href="{{ route('app.reports.index') }}"
               style="border: 1px solid rgba(45, 212, 191, 0.55); background: rgba(255, 255, 255, 0.06);"
               class="relative z-10 mt-1 px-5 py-2 rounded-full hover:bg-white/15 text-white font-semibold inline-flex items-center gap-1.5 transition">
                View Reports <i class="fa-solid fa-arrow-right text-[10px]"></i>
            </a>
            <svg class="absolute bottom-0 right-1 w-28 h-24 pointer-events-none" viewBox="0 0 110 90" fill="none">
                <rect x="28" y="64" width="12" height="26" rx="3" fill="#2DD4BF" fill-opacity="0.18"/>
                <rect x="46" y="50" width="12" height="40" rx="3" fill="#2DD4BF" fill-opacity="0.22"/>
                <rect x="64" y="38" width="12" height="52" rx="3" fill="#2DD4BF" fill-opacity="0.26"/>
                <rect x="82" y="24" width="12" height="66" rx="3" fill="#2DD4BF" fill-opacity="0.30"/>
                <path d="M26 50 L54 34 L86 12 M76 11 L87 11 L86 22" stroke="#2DD4BF" stroke-opacity="0.35" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>

        {{-- Quick Actions 2x2 Grid --}}
        <div class="lg:col-span-3 bg-white rounded-[14px] border border-[#E2E8F0] p-5 shadow-sm flex flex-col justify-between space-y-3">
            <h2 class="text-sm font-bold text-[#163A3A] flex items-center gap-1.5">
                <i class="fa-solid fa-bolt text-[#0F766E]"></i> Quick Actions
            </h2>
            <div class="grid grid-cols-2 gap-2.5 flex-1">
                <a href="{{ route('app.invoicing.index') }}" class="rounded-[10px] bg-[#F0FDFA] border border-[#CCFBF1] hover:border-[#0F766E] p-3 flex flex-col items-center justify-center text-center gap-1.5 transition">
                    <i class="fa-solid fa-file-invoice-dollar text-lg text-[#0F766E]"></i>
                    <span class="font-semibold text-[#163A3A]">Create Invoice</span>
                </a>
                <a href="{{ route('app.clients.create') }}" class="rounded-[10px] bg-sky-50/70 border border-sky-100 hover:border-[#0F766E] p-3 flex flex-col items-center justify-center text-center gap-1.5 transition">
                    <i class="fa-solid fa-user-plus text-lg text-sky-700"></i>
                    <span class="font-semibold text-[#163A3A]">Add Client</span>
                </a>
                <a href="{{ route('app.jobs.index') }}" class="rounded-[10px] bg-indigo-50/70 border border-indigo-100 hover:border-[#0F766E] p-3 flex flex-col items-center justify-center text-center gap-1.5 transition">
                    <i class="fa-solid fa-list-check text-lg text-indigo-700"></i>
                    <span class="font-semibold text-[#163A3A]">Manage Jobs</span>
                </a>
                <a href="{{ route('app.reports.index') }}" class="rounded-[10px] bg-amber-50/70 border border-amber-100 hover:border-[#0F766E] p-3 flex flex-col items-center justify-center text-center gap-1.5 transition">
                    <i class="fa-solid fa-chart-pie text-lg text-amber-700"></i>
                    <span class="font-semibold text-[#163A3A]">View Reports</span>
                </a>
            </div>
        </div>
    </div>

    {{-- Row 3: Pending Approvals & Actions | Upcoming Deadlines | Recent Activity --}}
    <div class="grid lg:grid-cols-3 gap-4">
        {{-- Card 1: Pending Approvals & Actions --}}
        <div class="bg-white rounded-[14px] border border-[#E2E8F0] p-5 shadow-sm space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-bold text-[#163A3A] flex items-center gap-2">
                    <i class="fa-regular fa-clock text-[#163A3A]"></i> Pending Approvals &amp; Actions
                </h3>
                <a href="{{ route('app.jobs.index') }}" class="text-[11px] font-semibold text-[#0F766E] hover:underline inline-flex items-center gap-1">View All <i class="fa-solid fa-arrow-right text-[10px]"></i></a>
            </div>
            <div class="divide-y divide-[#F1F5F9]">
                @forelse($pendingActions as $pa)
                    @php $isOver = $pa['badge'] === 'Overdue'; @endphp
                    <a href="{{ $pa['url'] }}" class="py-2.5 flex items-center justify-between gap-2.5 hover:bg-[#F4F8F8]/60 rounded px-1 transition">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span style="background: {{ $isOver ? '#DBEAFE' : '#FEF3C7' }}; color: {{ $isOver ? '#2563EB' : '#D97706' }};"
                                  class="w-8 h-8 rounded-[8px] flex items-center justify-center text-xs shrink-0">
                                <i class="fa-regular fa-file-lines"></i>
                            </span>
                            <div class="min-w-0">
                                <div class="font-semibold text-[#163A3A] truncate">{{ $pa['title'] }}</div>
                                <div class="text-[11px] text-[#526568] truncate">{{ $pa['sub'] }}</div>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <span style="background: {{ $isOver ? '#FEE2E2' : '#FEF3C7' }}; color: {{ $isOver ? '#DC2626' : '#B45309' }};"
                                  class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold">{{ $pa['badge'] }}</span>
                            <i class="fa-solid fa-chevron-right text-[10px] text-[#94A3A8]"></i>
                        </div>
                    </a>
                @empty
                    <p class="py-6 text-center text-[#94A3A8]">No pending approvals or overdue tasks.</p>
                @endforelse
            </div>
        </div>

        {{-- Card 2: Upcoming Deadlines (Vertical Timeline) --}}
        <div class="bg-white rounded-[14px] border border-[#E2E8F0] p-5 shadow-sm space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-bold text-[#163A3A] flex items-center gap-2">
                    <i class="fa-regular fa-calendar-check text-[#163A3A]"></i> Upcoming Deadlines
                </h3>
                <a href="{{ route('app.jobs.calendar') }}" class="text-[11px] font-semibold text-[#0F766E] hover:underline inline-flex items-center gap-1">View Calendar <i class="fa-solid fa-arrow-right text-[10px]"></i></a>
            </div>
            @if($upcomingDeadlines->count() > 0)
                <div class="relative space-y-2.5">
                    @foreach($upcomingDeadlines as $idx => $ud)
                        @php
                            $isOver = $ud['badge'] === 'Overdue';
                            $dotColor = $isOver ? '#EF4444' : ($idx === 0 ? '#10B981' : '#3B82F6');
                            $pillBg = $isOver ? '#FEE2E2' : '#E0F2FE';
                            $pillText = $isOver ? '#DC2626' : '#0284C7';
                        @endphp
                        <a href="{{ $ud['url'] }}" class="flex items-center justify-between gap-3 hover:bg-[#F4F8F8]/60 rounded px-1 py-1.5 transition">
                            <div class="flex items-center gap-3 min-w-0">
                                <span style="border: 3px solid {{ $dotColor }}; background: #FFFFFF;"
                                      class="w-3.5 h-3.5 rounded-full shrink-0"></span>
                                <div class="min-w-0">
                                    <div class="text-[11px] text-[#526568] truncate">{{ $ud['date_label'] }}</div>
                                    <div class="font-semibold text-[#163A3A] truncate">{{ $ud['title'] }}</div>
                                </div>
                            </div>
                            <span style="background: {{ $pillBg }}; color: {{ $pillText }};"
                                  class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold shrink-0">{{ $ud['badge'] }}</span>
                        </a>
                    @endforeach
                </div>
            @else
                <p class="py-6 text-center text-[#94A3A8]">No upcoming deadlines scheduled.</p>
            @endif
        </div>

        {{-- Card 3: Recent Activity --}}
        <div class="bg-white rounded-[14px] border border-[#E2E8F0] p-5 shadow-sm space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-bold text-[#163A3A] flex items-center gap-2">
                    <i class="fa-solid fa-wave-square text-[#163A3A]"></i> Recent Activity
                </h3>
                <a href="{{ route('app.communications.index') }}" class="text-[11px] font-semibold text-[#0F766E] hover:underline inline-flex items-center gap-1">View All <i class="fa-solid fa-arrow-right text-[10px]"></i></a>
            </div>
            <div class="divide-y divide-[#F1F5F9]">
                @forelse($recentActivity as $idx => $act)
                    @php
                        $actStyle = match ($idx % 3) {
                            0 => ['bg' => '#10B981', 'fg' => '#FFFFFF', 'icon' => 'fa-check'],
                            1 => ['bg' => '#DBEAFE', 'fg' => '#2563EB', 'icon' => 'fa-user'],
                            default => ['bg' => '#F59E0B', 'fg' => '#FFFFFF', 'icon' => 'fa-file-lines'],
                        };
                    @endphp
                    <a href="{{ route('app.notifications.open', $act) }}" class="py-2.5 flex items-start gap-2.5 hover:bg-[#F4F8F8]/60 rounded px-1 transition">
                        <span style="background: {{ $actStyle['bg'] }}; color: {{ $actStyle['fg'] }};"
                              class="mt-0.5 w-7 h-7 rounded-full flex items-center justify-center text-[11px] shrink-0">
                            <i class="fa-solid {{ $actStyle['icon'] }}"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="font-semibold text-[#163A3A] truncate">{{ $act->title }}</div>
                            <div class="text-[11px] text-[#526568] truncate">{{ $act->body ? \Illuminate\Support\Str::limit($act->body, 32) . ' · ' : '' }}{{ $act->created_at->diffForHumans() }}</div>
                        </div>
                    </a>
                @empty
                    <p class="py-6 text-center text-[#94A3A8]">No recent activity recorded yet.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Bottom Smart Tip Banner --}}
    <div style="background: linear-gradient(90deg, #E6FBF3 0%, #D9F9EE 100%); border-color: #B7F0DC;"
         class="rounded-[14px] border px-5 py-3.5 flex flex-wrap items-center justify-between gap-3 shadow-sm">
        <div class="flex items-center gap-3 text-[#163A3A]">
            <span style="background: #FEF3C7; color: #B45309;" class="w-8 h-8 rounded-full flex items-center justify-center shrink-0 text-sm">
                <i class="fa-regular fa-lightbulb"></i>
            </span>
            <span><strong>Smart Tip:</strong> {{ $smartTip['text'] }}</span>
        </div>
        <a href="{{ $smartTip['url'] }}"
           style="background: linear-gradient(90deg, #0D9488 0%, #059669 100%); color: #FFFFFF;"
           class="px-5 py-2 rounded-full font-semibold inline-flex items-center gap-1.5 shadow-sm hover:opacity-95 transition">
            {{ $smartTip['cta'] }} <i class="fa-solid fa-arrow-right text-[10px]"></i>
        </a>
    </div>
</div>
@endsection
