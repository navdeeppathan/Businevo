@extends('layouts.marketing')

@section('title', 'Businevo | Practice Management Software for Accountants & Bookkeepers')

@section('content')
    {{-- 1. Hero Section --}}
    <section class="bg-gradient-to-b from-white to-eg-tint pt-14 pb-20 border-b border-eg-border">
        <div class="max-w-[1360px] mx-auto px-6 grid lg:grid-cols-12 gap-12 items-center">
            <div class="lg:col-span-6 space-y-6">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white border border-eg-border shadow-eg-sm">
                    <span class="w-2 h-2 rounded-full bg-eg-green"></span>
                    <span class="font-mono text-xs text-eg-navy">ICB LUCA Award Winner &middot; 2,400+ UK Firms</span>
                </div>
                <h1 class="text-eg-navy font-medium leading-[1.05] tracking-[-0.025em] text-[42px] sm:text-[54px] lg:text-[64px]">
                    Practice management software for accountants &amp; bookkeepers
                </h1>
                <p class="text-eg-muted text-[18px] max-w-xl">
                    Proposals, engagement letters, AML checks, onboarding, tasks and deadlines in one calm place, built by accountants.
                </p>
                <div class="flex flex-wrap items-center gap-4 pt-2">
                    <a href="{{ route('trial.landing') }}" class="btn-eg btn-eg-primary shadow-eg-md">Free 28-day trial</a>
                    <a href="{{ route('watch-demo') }}" class="btn-eg btn-eg-outline">Watch the demo</a>
                </div>
                <p class="text-sm text-eg-muted font-mono">
                    No card details required. Every feature included, from &pound;9 +VAT a month.
                </p>
            </div>

            {{-- Hero Live Jobs Kanban Mockup --}}
            <div class="lg:col-span-6">
                <div class="bg-eg-cool rounded-[24px] p-5 border border-eg-border shadow-eg-xl">
                    <div class="flex items-center justify-between mb-4">
                        <div class="flex items-center gap-2">
                            <span class="w-3 h-3 rounded-full bg-eg-red"></span>
                            <span class="w-3 h-3 rounded-full bg-eg-yellow"></span>
                            <span class="w-3 h-3 rounded-full bg-eg-green"></span>
                            <span class="ml-2 font-mono text-xs text-eg-navy font-semibold">Jobs &middot; This Week</span>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-white text-xs font-mono text-eg-g7 border border-eg-border">Live Kanban</span>
                    </div>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div class="bg-white/80 rounded-[16px] p-3.5 border border-eg-border space-y-3">
                            <div class="flex items-center justify-between text-xs font-mono text-eg-navy font-semibold">
                                <span>Sent to client</span>
                                <span class="px-2 py-0.5 rounded bg-eg-cool">2</span>
                            </div>
                            <div class="bg-white p-3 rounded-[10px] border border-eg-border shadow-eg-sm">
                                <div class="font-semibold text-sm text-eg-navy">Crossroads Logistics</div>
                                <div class="text-xs text-eg-muted mt-0.5">Letter of engagement</div>
                                <div class="mt-2 flex items-center justify-between text-[11px] font-mono">
                                    <span class="px-2 py-0.5 rounded bg-eg-tint text-eg-g7">Awaiting e-sign</span>
                                    <span class="text-eg-muted">2d left</span>
                                </div>
                            </div>
                            <div class="bg-white p-3 rounded-[10px] border border-eg-border shadow-eg-sm">
                                <div class="font-semibold text-sm text-eg-navy">Sterling &amp; Son</div>
                                <div class="text-xs text-eg-muted mt-0.5">Bookkeeping month end</div>
                                <div class="mt-2 flex items-center justify-between text-[11px] font-mono">
                                    <span class="px-2 py-0.5 rounded bg-eg-cool text-eg-navy">Nov 2026</span>
                                    <span class="text-eg-muted">6d left</span>
                                </div>
                            </div>
                        </div>

                        <div class="bg-white/80 rounded-[16px] p-3.5 border border-eg-border space-y-3">
                            <div class="flex items-center justify-between text-xs font-mono text-eg-navy font-semibold">
                                <span>Ready to file</span>
                                <span class="px-2 py-0.5 rounded bg-eg-tint text-eg-g7">2</span>
                            </div>
                            <div class="bg-white p-3 rounded-[10px] border border-eg-border shadow-eg-sm">
                                <div class="font-semibold text-sm text-eg-navy">Titan Fitness Gyms</div>
                                <div class="text-xs text-eg-muted mt-0.5">Corporation tax (CT600)</div>
                                <div class="mt-2 flex items-center justify-between text-[11px] font-mono">
                                    <span class="px-2 py-0.5 rounded bg-eg-tint text-eg-g7">Reviewed</span>
                                    <span class="text-eg-muted">YE Mar</span>
                                </div>
                            </div>
                            <div class="bg-white p-3 rounded-[10px] border border-eg-border shadow-eg-sm">
                                <div class="font-semibold text-sm text-eg-navy">Coffee and Cake Ltd</div>
                                <div class="text-xs text-eg-muted mt-0.5">Self assessment</div>
                                <div class="mt-2 flex items-center justify-between text-[11px] font-mono">
                                    <span class="px-2 py-0.5 rounded bg-yellow-50 text-amber-700">High priority</span>
                                    <span class="text-eg-muted">4/6 steps</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. New AML Feature Banner --}}
    <section class="max-w-[1360px] mx-auto px-6 -mt-8 relative z-10">
        <div class="bg-eg-navy text-white rounded-[20px] p-6 sm:p-8 shadow-eg-lg flex flex-col lg:flex-row items-start lg:items-center justify-between gap-6">
            <div class="space-y-2">
                <span class="inline-block px-2.5 py-0.5 rounded bg-eg-green text-eg-navy font-mono text-xs font-semibold uppercase">New Built-In Module</span>
                <h2 class="text-2xl sm:text-3xl font-medium">AML checks and risk assessments, built into Businevo</h2>
                <p class="text-white/75 text-sm">Client risk assessments &middot; Ownership charts &middot; AML ID checks (£2) &middot; Biometric ID checks (£4.50)</p>
            </div>
            <a href="{{ route('features.show', 'aml') }}" class="btn-eg bg-white text-eg-navy hover:bg-eg-tint shrink-0">Explore AML &rarr;</a>
        </div>
    </section>

    {{-- 3. Interactive 4-Tab Tour ("A tour of Businevo") --}}
    <section class="max-w-[1360px] mx-auto px-6 py-24" x-data="{ tab: 'win' }">
        <div class="text-center max-w-2xl mx-auto mb-12 space-y-3">
            <div class="eyebrow">A tour of Businevo</div>
            <h2 class="text-eg-navy text-3xl sm:text-5xl font-medium leading-[1.08]">From first enquiry to filed return</h2>
            <p class="text-eg-muted">Everything happens inside one single workspace — no switching tabs or spreadsheets.</p>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-8">
            <button @click="tab = 'win'" :class="tab === 'win' ? 'bg-eg-navy text-white border-eg-navy shadow-eg-md' : 'bg-white text-eg-navy border-eg-border hover:bg-eg-cool'" class="p-4 rounded-[12px] border text-left transition">
                <div class="font-semibold text-base">Win work</div>
                <div class="text-xs opacity-75 font-mono">Forms, pipeline, proposals</div>
            </button>
            <button @click="tab = 'onboard'" :class="tab === 'onboard' ? 'bg-eg-navy text-white border-eg-navy shadow-eg-md' : 'bg-white text-eg-navy border-eg-border hover:bg-eg-cool'" class="p-4 rounded-[12px] border text-left transition">
                <div class="font-semibold text-base">Onboard</div>
                <div class="text-xs opacity-75 font-mono">Letters, eSignature, portal</div>
            </button>
            <button @click="tab = 'deliver'" :class="tab === 'deliver' ? 'bg-eg-navy text-white border-eg-navy shadow-eg-md' : 'bg-white text-eg-navy border-eg-border hover:bg-eg-cool'" class="p-4 rounded-[12px] border text-left transition">
                <div class="font-semibold text-base">Deliver</div>
                <div class="text-xs opacity-75 font-mono">Tasks, deadlines, Kanban</div>
            </button>
            <button @click="tab = 'comms'" :class="tab === 'comms' ? 'bg-eg-navy text-white border-eg-navy shadow-eg-md' : 'bg-white text-eg-navy border-eg-border hover:bg-eg-cool'" class="p-4 rounded-[12px] border text-left transition">
                <div class="font-semibold text-base">Keep in touch</div>
                <div class="text-xs opacity-75 font-mono">Email, bulk messages, portal</div>
            </button>
        </div>

        <div class="bg-eg-cool rounded-[24px] p-6 sm:p-10 border border-eg-border">
            <div x-show="tab === 'win'" class="grid lg:grid-cols-12 gap-8 items-center">
                <div class="lg:col-span-5 space-y-4">
                    <span class="eyebrow">Deals &amp; Proposals</span>
                    <h3 class="text-2xl font-semibold text-eg-navy">Price accurately and win more retainers</h3>
                    <p class="text-eg-muted text-base">Track every prospect through New, Proposal sent, and Signed columns with automated fee pricing and one-off catch-up fees.</p>
                    <a href="{{ route('features.show', 'pipeline') }}" class="btn-eg-sm btn-eg-primary">Explore Pipeline &rarr;</a>
                </div>
                <div class="lg:col-span-7 grid sm:grid-cols-3 gap-3">
                    <div class="bg-white rounded-[12px] p-4 border border-eg-border">
                        <div class="font-mono text-xs text-eg-muted mb-2">NEW</div>
                        <div class="font-semibold text-sm text-eg-navy">Carter Bakery</div>
                        <div class="text-xs font-mono text-eg-g7 mt-1">&pound;1,380/yr</div>
                    </div>
                    <div class="bg-white rounded-[12px] p-4 border border-eg-border">
                        <div class="font-mono text-xs text-eg-muted mb-2">PROPOSAL SENT</div>
                        <div class="font-semibold text-sm text-eg-navy">Crestview Consulting</div>
                        <div class="text-xs font-mono text-eg-g7 mt-1">&pound;2,640/yr</div>
                    </div>
                    <div class="bg-white rounded-[12px] p-4 border border-eg-border">
                        <div class="font-mono text-xs text-eg-g7 mb-2">SIGNED</div>
                        <div class="font-semibold text-sm text-eg-navy">Titan Fitness Gyms</div>
                        <div class="text-xs font-mono text-eg-g7 mt-1">&pound;4,200/yr</div>
                    </div>
                </div>
            </div>

            <div x-show="tab === 'onboard'" class="grid lg:grid-cols-12 gap-8 items-center" style="display: none;">
                <div class="lg:col-span-5 space-y-4">
                    <span class="eyebrow">Letters &amp; Portal</span>
                    <h3 class="text-2xl font-semibold text-eg-navy">Onboard clients in minutes, not weeks</h3>
                    <p class="text-eg-muted text-base">Generate Letters of Engagement directly from proposals with built-in e-signatures, AML checks, and encrypted portal document exchange.</p>
                    <a href="{{ route('features.show', 'letter-of-engagement') }}" class="btn-eg-sm btn-eg-primary">Explore Letters &rarr;</a>
                </div>
                <div class="lg:col-span-7 bg-white rounded-[16px] p-6 border border-eg-border shadow-eg-md space-y-3">
                    <div class="flex items-center justify-between border-b border-eg-border pb-3">
                        <div>
                            <div class="font-semibold text-eg-navy">Crestview Consulting Ltd</div>
                            <div class="text-xs text-eg-muted">Accounts, VAT &amp; Payroll &middot; Annual fee &pound;2,640</div>
                        </div>
                        <span class="px-3 py-1 rounded-full bg-eg-tint text-eg-g7 font-mono text-xs font-semibold">New client onboarded</span>
                    </div>
                    <div class="text-sm text-eg-ink font-mono">Signed Tuesday 09:14 &middot; IP Audit Logged &middot; AML Passed</div>
                </div>
            </div>

            <div x-show="tab === 'deliver'" class="grid lg:grid-cols-12 gap-8 items-center" style="display: none;">
                <div class="lg:col-span-5 space-y-4">
                    <span class="eyebrow">Workflows &amp; Kanban</span>
                    <h3 class="text-2xl font-semibold text-eg-navy">Every statutory deadline under control</h3>
                    <p class="text-eg-muted text-base">Break recurring jobs into phases and checklists, track time budgets, and see bottlenecks across Help needed, In progress, Waiting on client, and Ready to file.</p>
                    <a href="{{ route('features.show', 'task-management') }}" class="btn-eg-sm btn-eg-primary">Explore Task Management &rarr;</a>
                </div>
                <div class="lg:col-span-7 grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-xs">
                    @foreach(['Help needed', 'In progress', 'Waiting on client', 'Ready to file'] as $col)
                        <div class="bg-white rounded-[10px] p-3 border border-eg-border">
                            <div class="font-mono text-[11px] font-semibold text-eg-navy mb-2">{{ $col }}</div>
                            <div class="p-2 rounded bg-eg-tint text-eg-ink">Active client jobs tracked live</div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div x-show="tab === 'comms'" class="grid lg:grid-cols-12 gap-8 items-center" style="display: none;">
                <div class="lg:col-span-5 space-y-4">
                    <span class="eyebrow">Messages &amp; Automations</span>
                    <h3 class="text-2xl font-semibold text-eg-navy">Keep clients informed automatically</h3>
                    <p class="text-eg-muted text-base">Sync Microsoft 365 or Gmail, send scheduled bulk cohort reminders, trigger 30-day Self Assessment chasers, and @tag colleagues internally.</p>
                    <a href="{{ route('features.show', 'automated-email') }}" class="btn-eg-sm btn-eg-primary">Explore Automated Email &rarr;</a>
                </div>
                <div class="lg:col-span-7 bg-white rounded-[16px] p-5 border border-eg-border space-y-2.5 text-sm">
                    <div class="flex justify-between p-2.5 rounded bg-eg-tint"><span>Records request opened by Emma Thornton</span><span class="font-mono text-xs text-eg-g7">Opened</span></div>
                    <div class="flex justify-between p-2.5 rounded bg-eg-cool"><span>Scheduled 42-client VAT quarter bulk message</span><span class="font-mono text-xs text-eg-navy">Scheduled</span></div>
                    <div class="flex justify-between p-2.5 rounded bg-eg-tint"><span>Automated Self Assessment 30-day reminder</span><span class="font-mono text-xs text-eg-g7">Active</span></div>
                </div>
            </div>
        </div>
    </section>

    {{-- 4. By the Numbers --}}
    <section class="bg-eg-tint border-y border-eg-border py-16">
        <div class="max-w-[1360px] mx-auto px-6 grid grid-cols-2 lg:grid-cols-4 gap-8 text-center">
            <div>
                <div class="text-4xl font-semibold text-eg-navy">8,000+</div>
                <div class="text-sm text-eg-muted mt-1">Users across UK practices</div>
            </div>
            <div>
                <div class="text-4xl font-semibold text-eg-navy">100k+</div>
                <div class="text-sm text-eg-muted mt-1">Engagement letters generated</div>
            </div>
            <div>
                <div class="text-4xl font-semibold text-eg-navy">1.2m+</div>
                <div class="text-sm text-eg-muted mt-1">Client communications sent</div>
            </div>
            <div>
                <div class="text-4xl font-semibold text-eg-g6">40 hrs</div>
                <div class="text-sm text-eg-muted mt-1">Saved a month, on average</div>
            </div>
        </div>
    </section>

    {{-- 5. Monday–Friday Practice Workflow --}}
    <section class="max-w-[1360px] mx-auto px-6 py-24">
        <div class="max-w-2xl mb-12 space-y-2">
            <div class="eyebrow">Your week with Businevo</div>
            <h2 class="text-eg-navy text-3xl sm:text-4xl font-medium">Built for the real rhythm of an accounting practice</h2>
        </div>
        <div class="grid sm:grid-cols-2 lg:grid-cols-5 gap-4">
            @foreach([
                ['Mon', 'Pipeline & Triage', 'Review Monday dashboard priorities, new Deal enquiries, and overdue tasks.'],
                ['Tue', 'Onboard & AML', 'Send Proposal + LoE, run Companies House ownership & biometric ID checks.'],
                ['Wed', 'Bulk Reminders', 'Filter VAT quarter end clients and send personalised bulk records chasers.'],
                ['Thu', 'Review & File', 'Work through Ready to file checklists and log billable time budgets.'],
                ['Fri', 'Portal & Invoices', 'Share final accounts to the Client Portal for e-signing and collect Direct Debit.'],
            ] as $day)
                <div class="bg-white rounded-[16px] p-5 border border-eg-border shadow-eg-sm">
                    <span class="font-mono text-xs px-2.5 py-1 rounded bg-eg-tint text-eg-g7 font-semibold">{{ $day[0] }}</span>
                    <h3 class="text-lg font-semibold text-eg-navy mt-3">{{ $day[1] }}</h3>
                    <p class="text-sm text-eg-muted mt-2">{{ $day[2] }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- 6. 11-Question FAQ Accordion --}}
    <section class="bg-eg-cool py-20 border-t border-eg-border">
        <div class="max-w-4xl mx-auto px-6" x-data="{ openFaq: 0 }">
            <div class="text-center mb-10">
                <div class="eyebrow">Questions</div>
                <h2 class="text-eg-navy text-3xl sm:text-4xl font-medium mt-2">Frequently asked questions</h2>
            </div>
            @php
                $faqs = [
                    ['What is Businevo?', 'Businevo is an all-in-one practice management platform built by accountants for accountants and bookkeepers — combining proposals, engagement letters, AML checks, client portal, workflows, tasks, and automated communications.'],
                    ['How does pricing work?', 'You pay strictly by active client count with unlimited team members and every feature included from £9 +VAT/month.'],
                    ['Is there a 28-day free trial?', 'Yes — sign up in under 2 minutes with no card details required. Your unified workspace activates immediately for 28 days.'],
                    ['Are unlimited users really included?', 'Yes. Add every partner, manager, administrator, and bookkeeper without per-seat charges.'],
                    ['Does it include AML checks?', 'Client risk assessments and Companies House monitoring are included. ID checks cost 4 credits (£2) and biometric checks cost 9 credits (£4.50).'],
                    ['Which accounting apps integrate?', 'Xero, QuickBooks, FreeAgent, TaxCalc, HMRC (64-8), Companies House, Xenon Connect, RQ, Xama, Armalytix, Adfin, and Crezco.'],
                ];
            @endphp
            <div class="space-y-3">
                @foreach($faqs as $idx => $faq)
                    <div class="bg-white rounded-[12px] border border-eg-border overflow-hidden">
                        <button @click="openFaq = openFaq === {{ $idx }} ? null : {{ $idx }}" class="w-full px-6 py-4 text-left font-semibold text-eg-navy flex items-center justify-between">
                            <span>{{ $faq[0] }}</span>
                            <span class="font-mono text-eg-g6" x-text="openFaq === {{ $idx }} ? '−' : '+'"></span>
                        </button>
                        <div x-show="openFaq === {{ $idx }}" class="px-6 pb-5 text-sm text-eg-muted">
                            {{ $faq[1] }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endsection
