@extends('layouts.app')

@section('page_title', $client->company_name . ' — Client Hub')
@section('main_padding', 'p-0')

@section('page_header_left')
    <div class="flex items-center gap-2.5 text-[15px] min-w-0">
        <a href="{{ route('app.clients.index') }}" class="text-[#526568] hover:text-[#0F766E] transition-colors" title="Back to all clients">
            <i class="fa-solid fa-arrow-left"></i>
        </a>
        <span class="font-bold text-[#163A3A] truncate">{{ $client->company_name }}</span>
        <span class="text-[#94A3A8] text-xs hidden sm:inline">&middot; {{ $client->business_type }}</span>
        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold capitalize
            {{ $client->status === 'active' ? 'bg-[#CCFBF1] text-[#0F766E]' : ($client->status === 'prospect' ? 'bg-[#CCFBF1]/50 text-[#0F766E] border border-[#14B8A6]/40' : 'bg-[#F4F8F8] text-[#526568] border border-[#E2E8F0]') }}">
            {{ $client->status }}
        </span>
    </div>
@endsection

@php
    $clientEngagements = $client->engagements;
    $clientServices = $clientEngagements->isNotEmpty()
        ? $clientEngagements->map(fn ($e) => [
            'name' => $e->service_name,
            'period' => $e->billing_frequency ?: 'annually',
            'fee' => (float) $e->agreed_fee,
        ])
        : collect($client->services_pricing ?? [])->filter(fn ($s) => ($s['state'] ?? 'off') !== 'off');

    $annualServices = $clientServices->filter(fn ($s) => ($s['period'] ?? 'annually') === 'annually');
    $quarterlyServices = $clientServices->filter(fn ($s) => ($s['period'] ?? '') === 'quarterly');
    $monthlyServices = $clientServices->filter(fn ($s) => ($s['period'] ?? '') === 'monthly');
    $oneTimeServices = $clientServices->filter(fn ($s) => in_array($s['period'] ?? '', ['one_time', 'custom'], true));

    $annualFeesSum = $annualServices->sum(fn ($s) => (float) ($s['fee'] ?? 0));
    $quarterlyFeesSum = $quarterlyServices->sum(fn ($s) => (float) ($s['fee'] ?? 0));
    $monthlyFeesSum = $monthlyServices->sum(fn ($s) => (float) ($s['fee'] ?? 0));
    $computedAnnualTotal = $annualFeesSum + ($quarterlyFeesSum * 4) + ($monthlyFeesSum * 12);
    $totalAnnualDisplay = $computedAnnualTotal > 0 ? $computedAnnualTotal : (float) $client->total_annual_fee;

    $clientCatchups = $oneTimeServices->isNotEmpty()
        ? $oneTimeServices->map(fn ($s) => ['label' => $s['name'], 'amount' => $s['fee']])
        : collect($client->catchup_fees ?? []);
    $catchupSum = $clientCatchups->sum(fn ($c) => (float) ($c['amount'] ?? 0));
    $clientIndividuals = collect($client->related_individuals ?? []);
    $clientBusinesses = collect($client->related_businesses ?? []);
    $clientAddresses = collect($client->addresses ?? []);
    $clientExternal = collect($client->external_systems ?? []);
    $clientTerms = $client->custom_fields['terms'] ?? [];
    $allChecklists = $client->jobs->flatMap->checklists;
    $clearanceLetters = $client->engagementLetters->whereIn('type', ['professional_clearance', 'disengagement']);

    $sidebarGroups = [
        [
            'label' => 'Info',
            'items' => [
                ['key' => 'overview', 'label' => 'Client info', 'icon' => 'fa-solid fa-circle-info'],
                ['key' => 'tax-references', 'label' => 'Tax References', 'icon' => 'fa-solid fa-landmark'],
                ['key' => 'taxcalc', 'label' => 'Get TaxCalc', 'icon' => 'fa-solid fa-calculator'],
            ],
        ],
        [
            'label' => 'AML',
            'items' => [
                ['key' => 'aml', 'label' => 'AML', 'icon' => 'fa-solid fa-shield-halved', 'badge' => 'NEW'],
            ],
        ],
        [
            'label' => 'Work',
            'items' => [
                ['key' => 'engagements', 'label' => 'Service Engagements', 'icon' => 'fa-solid fa-briefcase'],
                ['key' => 'jobs', 'label' => 'Jobs', 'icon' => 'fa-regular fa-calendar-check'],
                ['key' => 'checklists', 'label' => 'Tailored checklists', 'icon' => 'fa-solid fa-list-check'],
                ['key' => 'time-tracking', 'label' => 'Time tracking', 'icon' => 'fa-regular fa-clock'],
            ],
        ],
        [
            'label' => 'CRM',
            'items' => [
                ['key' => 'communication', 'label' => 'Communication', 'icon' => 'fa-regular fa-comments'],
                ['key' => 'deals', 'label' => 'Deals', 'icon' => 'fa-regular fa-credit-card'],
                ['key' => 'memos', 'label' => 'Memos', 'icon' => 'fa-regular fa-note-sticky'],
                ['key' => 'reminders', 'label' => 'Service auto reminders', 'icon' => 'fa-regular fa-bell'],
            ],
        ],
        [
            'label' => 'Documents',
            'items' => [
                ['key' => 'files', 'label' => 'Files', 'icon' => 'fa-regular fa-folder'],
                ['key' => 'signing-requests', 'label' => 'Signing requests', 'icon' => 'fa-solid fa-file-signature'],
                ['key' => 'form-requests', 'label' => 'Form requests', 'icon' => 'fa-regular fa-rectangle-list'],
                ['key' => 'prospect-form', 'label' => 'Prospect form', 'icon' => 'fa-regular fa-file-lines'],
                ['key' => 'proposals', 'label' => 'Proposal, LoE & LoD', 'icon' => 'fa-solid fa-file-contract'],
                ['key' => 'clearance-letters', 'label' => 'Professional Clearance Letters', 'icon' => 'fa-regular fa-file-circle-check'],
            ],
        ],
    ];
@endphp

@section('content')
<div x-data="{
    section: '{{ $activeSection ?? 'overview' }}',
    editingOverview: false,
    openAnnual: false,
    openQuarterly: false,
    openMonthly: false,
    openCatchup: false,
    openRelated: false,
    openExternal: false,
    openCustomPricing: false,
    openTerms: false,
    openInactiveServices: false
}" class="flex flex-col lg:flex-row min-h-[calc(100vh-3.5rem)] bg-[#F4F8F8]">

    {{-- Left Client Hub Sub-Sidebar --}}
    <aside class="w-full lg:w-60 shrink-0 bg-white border-b lg:border-b-0 lg:border-r border-[#E2E8F0] lg:sticky lg:top-14 lg:max-h-[calc(100vh-3.5rem)] lg:overflow-y-auto px-3 py-4 space-y-5">
        @foreach($sidebarGroups as $group)
            <div>
                <div class="px-2.5 mb-1.5 text-[11px] font-semibold text-[#163A3A] tracking-tight">{{ $group['label'] }}</div>
                <div class="space-y-0.5">
                    @foreach($group['items'] as $item)
                        <button type="button"
                                @click="section = '{{ $item['key'] }}'; history.replaceState(null, '', '{{ route('app.clients.hub', ['client' => $client->id, 'section' => $item['key']]) }}')"
                                :class="section === '{{ $item['key'] }}' ? 'bg-[#CCFBF1]/70 text-[#0F766E] font-semibold' : 'text-[#526568] hover:bg-[#F4F8F8] hover:text-[#163A3A]'"
                                class="w-full text-left px-2.5 py-2 rounded-[8px] text-[12px] flex items-center justify-between gap-2 transition-colors">
                            <span class="flex items-center gap-2.5 min-w-0">
                                <i class="{{ $item['icon'] }} w-4 text-center text-[12px]" :class="section === '{{ $item['key'] }}' ? 'text-[#0F766E]' : 'text-[#94A3A8]'"></i>
                                <span class="truncate leading-tight">{{ $item['label'] }}</span>
                            </span>
                            @if(!empty($item['badge']))
                                <span class="px-1.5 py-0.5 rounded-full bg-red-600 text-white text-[9px] font-bold tracking-wider shrink-0">{{ $item['badge'] }}</span>
                            @endif
                        </button>
                    @endforeach
                </div>
            </div>
        @endforeach
    </aside>

    {{-- Right Client Hub Main Workspace --}}
    <div class="flex-1 min-w-0 flex flex-col justify-between">
        <div class="p-4 sm:p-6 space-y-5">

            {{-- SECTION: Client info (Clean Overview Summary + Single-Page Edit) --}}
            <div x-show="section === 'overview'" class="space-y-5">
                {{-- 3-Column Overview Summary --}}
                <div x-show="!editingOverview" class="grid xl:grid-cols-12 gap-4 items-start text-xs">
                    {{-- Left Column: General info Table Card --}}
                    <div class="xl:col-span-5 bg-white rounded-[12px] border border-[#E2E8F0] p-5 shadow-sm">
                        <div class="flex items-center justify-between mb-3">
                            <h3 class="text-[15px] font-bold text-[#163A3A]">General info</h3>
                            <div class="flex items-center gap-3">
                                @if($client->company_number)
                                    <form method="POST" action="{{ route('app.clients.refresh-ch', $client) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="text-[11px] font-semibold text-[#0F8B8D] hover:underline inline-flex items-center gap-1" title="Sync latest data from UK Companies House">
                                            <i class="fa-solid fa-rotate"></i> Refresh CH
                                        </button>
                                    </form>
                                @endif
                                <button type="button" @click="editingOverview = true" class="text-[11px] font-semibold text-[#0F766E] hover:text-[#0D9488] inline-flex items-center gap-1">
                                    <i class="fa-regular fa-pen-to-square"></i> Edit
                                </button>
                            </div>
                        </div>

                        <dl class="divide-y divide-[#E2E8F0] text-[12px]">
                            <div class="py-2.5 grid grid-cols-12 gap-2">
                                <dt class="col-span-5 text-[#526568] font-medium">ID</dt>
                                <dd class="col-span-7 font-appMono text-[#163A3A]">{{ $client->id }}</dd>
                            </div>
                            <div class="py-2.5 grid grid-cols-12 gap-2">
                                <dt class="col-span-5 text-[#526568] font-medium">Type</dt>
                                <dd class="col-span-7 text-[#163A3A]">{{ $client->business_type }}</dd>
                            </div>
                            <div class="py-2.5 grid grid-cols-12 gap-2">
                                <dt class="col-span-5 text-[#526568] font-medium">Subtype</dt>
                                <dd class="col-span-7 text-[#163A3A]">{{ $client->client_subtype ?: 'Limited by Shares' }}</dd>
                            </div>
                            <div class="py-2.5 grid grid-cols-12 gap-2">
                                <dt class="col-span-5 text-[#526568] font-medium">Status</dt>
                                <dd class="col-span-7 text-[#163A3A] capitalize">{{ $client->status }}</dd>
                            </div>
                            <div class="py-2.5 grid grid-cols-12 gap-2">
                                <dt class="col-span-5 text-[#526568] font-medium">Client name</dt>
                                <dd class="col-span-7 font-semibold text-[#163A3A]">{{ $client->company_name }}</dd>
                            </div>
                            <div class="py-2.5 grid grid-cols-12 gap-2">
                                <dt class="col-span-5 text-[#526568] font-medium">Company number</dt>
                                <dd class="col-span-7 text-[#163A3A]">
                                    @if($client->company_number)
                                        <span class="font-appMono">{{ $client->company_number }}</span> -
                                        <a href="https://find-and-update.company-information.service.gov.uk/company/{{ $client->company_number }}" target="_blank"
                                           class="text-[#0F766E] hover:text-[#0D9488] hover:underline font-medium inline-flex items-center gap-1">
                                            visit Companies House <i class="fa-solid fa-chevron-right text-[9px]"></i>
                                        </a>
                                    @else
                                        <span class="text-[#94A3A8]">&mdash;</span>
                                    @endif
                                </dd>
                            </div>
                            <div class="py-2.5 grid grid-cols-12 gap-2">
                                <dt class="col-span-5 text-[#526568] font-medium">
                                    Companies House authentication code
                                    <i class="fa-solid fa-circle-info text-[#94A3A8] ml-0.5" title="6-character Companies House WebFiling authentication code"></i>
                                </dt>
                                <dd class="col-span-7 font-appMono text-[#163A3A]">{{ $client->auth_code ?: '' }}</dd>
                            </div>
                            <div class="py-2.5 grid grid-cols-12 gap-2 items-center">
                                <dt class="col-span-5 text-[#526568] font-medium">E-reminder</dt>
                                <dd class="col-span-7">
                                    @if($client->e_reminders)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-[#CCFBF1] text-[#0F766E] text-[10px] font-semibold">
                                            <i class="fa-solid fa-circle-check"></i> subscribed
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-red-600 text-white text-[10px] font-semibold">
                                            <i class="fa-solid fa-circle-xmark"></i> not subscribed
                                        </span>
                                    @endif
                                </dd>
                            </div>
                            <div class="py-2.5 grid grid-cols-12 gap-2">
                                <dt class="col-span-5 text-[#526568] font-medium">Date of incorporation</dt>
                                <dd class="col-span-7 font-appMono text-[#163A3A]">{{ $client->incorporation_date?->format('d/m/Y') ?? '—' }}</dd>
                            </div>
                            <div class="py-2.5 grid grid-cols-12 gap-2">
                                <dt class="col-span-5 text-[#526568] font-medium">Engage date</dt>
                                <dd class="col-span-7 font-appMono text-[#163A3A]">{{ $client->engage_date?->format('d/m/Y') ?? $client->created_at?->format('d/m/Y') }}</dd>
                            </div>
                            <div class="py-2.5 grid grid-cols-12 gap-2">
                                <dt class="col-span-5 text-[#526568] font-medium">Nature of business (SIC codes)</dt>
                                <dd class="col-span-7 text-[#163A3A] space-y-1">
                                    @forelse($client->sic_codes ?? [] as $sic)
                                        <div>{{ $sic }}</div>
                                    @empty
                                        <span class="text-[#94A3A8]">&mdash;</span>
                                    @endforelse
                                </dd>
                            </div>
                        </dl>
                    </div>

                    {{-- Middle Column: Total Annual Fees + Fees Breakdown + Catch-up + Related --}}
                    <div class="xl:col-span-4 space-y-4">
                        <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-5 shadow-sm">
                            <div class="text-[11px] font-appMono uppercase tracking-wider text-[#526568] flex items-center gap-1.5">
                                TOTAL ANNUAL FEES:
                                <i class="fa-solid fa-circle-info text-[#94A3A8]" title="Annual + 4x Quarterly + 12x Monthly recurring fees"></i>
                            </div>
                            <div class="text-2xl font-bold text-[#163A3A] mt-1 font-appMono">&pound;{{ number_format($totalAnnualDisplay, 0) }}</div>
                        </div>

                        <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-5 shadow-sm space-y-3">
                            <div class="flex items-center justify-between">
                                <h3 class="text-[15px] font-bold text-[#163A3A]">Fees</h3>
                                <button type="button" @click="section = 'engagements'" class="text-[11px] font-semibold text-[#0F766E] hover:underline">Manage</button>
                            </div>

                            <div class="grid sm:grid-cols-2 gap-3">
                                {{-- Annual fees tile --}}
                                <div class="rounded-[10px] border border-[#E2E8F0] p-3.5 bg-white">
                                    <button type="button" @click="openAnnual = !openAnnual" class="w-full text-left flex items-center gap-1.5 font-semibold text-[#163A3A]">
                                        <i class="fa-solid text-[10px] text-[#526568]" :class="openAnnual ? 'fa-chevron-down' : 'fa-chevron-right'"></i>
                                        <span>Annual fees</span>
                                    </button>
                                    <div class="mt-2.5 flex items-center justify-between text-[12px]">
                                        <span class="text-[#526568]">Total</span>
                                        <span class="font-bold text-[#163A3A] font-appMono">&pound;{{ number_format($annualFeesSum, 0) }}</span>
                                    </div>
                                    <div x-show="openAnnual" class="mt-2 pt-2 border-t border-[#E2E8F0] space-y-1 text-[11px] text-[#526568]" style="display: none;">
                                        @forelse($annualServices as $svc)
                                            <div class="flex justify-between"><span>{{ $svc['name'] ?? '' }}</span><span>&pound;{{ number_format((float)($svc['fee'] ?? 0), 0) }}</span></div>
                                        @empty
                                            <div class="text-[#94A3A8]">No annual services</div>
                                        @endforelse
                                    </div>
                                </div>

                                {{-- Quarterly fees tile --}}
                                <div class="rounded-[10px] border border-[#E2E8F0] p-3.5 bg-white">
                                    <button type="button" @click="openQuarterly = !openQuarterly" class="w-full text-left flex items-center gap-1.5 font-semibold text-[#163A3A]">
                                        <i class="fa-solid text-[10px] text-[#526568]" :class="openQuarterly ? 'fa-chevron-down' : 'fa-chevron-right'"></i>
                                        <span>Quarterly fees</span>
                                    </button>
                                    <div class="mt-2.5 flex items-center justify-between text-[12px]">
                                        <span class="text-[#526568]">Total</span>
                                        <span class="font-bold text-[#163A3A] font-appMono">&pound;{{ number_format($quarterlyFeesSum, 0) }}</span>
                                    </div>
                                    <div x-show="openQuarterly" class="mt-2 pt-2 border-t border-[#E2E8F0] space-y-1 text-[11px] text-[#526568]" style="display: none;">
                                        @forelse($quarterlyServices as $svc)
                                            <div class="flex justify-between"><span>{{ $svc['name'] ?? '' }}</span><span>&pound;{{ number_format((float)($svc['fee'] ?? 0), 0) }}</span></div>
                                        @empty
                                            <div class="text-[#94A3A8]">No quarterly services</div>
                                        @endforelse
                                    </div>
                                </div>

                                {{-- Monthly fees tile --}}
                                <div class="rounded-[10px] border border-[#E2E8F0] p-3.5 bg-white">
                                    <button type="button" @click="openMonthly = !openMonthly" class="w-full text-left flex items-center gap-1.5 font-semibold text-[#163A3A]">
                                        <i class="fa-solid text-[10px] text-[#526568]" :class="openMonthly ? 'fa-chevron-down' : 'fa-chevron-right'"></i>
                                        <span>Monthly fees</span>
                                    </button>
                                    <div class="mt-2.5 flex items-center justify-between text-[12px]">
                                        <span class="text-[#526568]">Total</span>
                                        <span class="font-bold text-[#163A3A] font-appMono">&pound;{{ number_format($monthlyFeesSum, 0) }}</span>
                                    </div>
                                    <div x-show="openMonthly" class="mt-2 pt-2 border-t border-[#E2E8F0] space-y-1 text-[11px] text-[#526568]" style="display: none;">
                                        @forelse($monthlyServices as $svc)
                                            <div class="flex justify-between"><span>{{ $svc['name'] ?? '' }}</span><span>&pound;{{ number_format((float)($svc['fee'] ?? 0), 0) }}</span></div>
                                        @empty
                                            <div class="text-[#94A3A8]">No monthly services</div>
                                        @endforelse
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- One-off & Catch-up fees accordion --}}
                        <div class="bg-white rounded-[12px] border border-[#E2E8F0] shadow-sm">
                            <button type="button" @click="openCatchup = !openCatchup" class="w-full px-5 py-4 flex items-center justify-between text-[14px] font-bold text-[#163A3A]">
                                <span>One-off &amp; Catch-up fees</span>
                                <span class="flex items-center gap-2">
                                    @if($catchupSum > 0)
                                        <span class="font-appMono text-xs text-[#0F8B8D]">&pound;{{ number_format($catchupSum, 0) }}</span>
                                    @endif
                                    <i class="fa-solid text-xs text-[#526568]" :class="openCatchup ? 'fa-chevron-down' : 'fa-chevron-right'"></i>
                                </span>
                            </button>
                            <div x-show="openCatchup" class="px-5 pb-4 border-t border-[#E2E8F0] pt-3 space-y-1.5 text-[12px] text-[#526568]" style="display: none;">
                                @forelse($clientCatchups as $cu)
                                    <div class="flex justify-between"><span>{{ $cu['label'] ?? ($cu['service'] ?? 'Catch-up') }}</span><span class="font-appMono">&pound;{{ number_format((float)($cu['amount'] ?? 0), 2) }}</span></div>
                                @empty
                                    <div class="text-[#94A3A8]">No one-off or catch-up fees recorded.</div>
                                @endforelse
                            </div>
                        </div>

                        {{-- Related individuals & contacts accordion --}}
                        <div class="bg-white rounded-[12px] border border-[#E2E8F0] shadow-sm">
                            <button type="button" @click="openRelated = !openRelated" class="w-full px-5 py-4 flex items-center justify-between text-[14px] font-bold text-[#163A3A]">
                                <span>Related individuals &amp; contacts</span>
                                <i class="fa-solid text-xs text-[#526568]" :class="openRelated ? 'fa-chevron-down' : 'fa-chevron-right'"></i>
                            </button>
                            <div x-show="openRelated" class="px-5 pb-4 border-t border-[#E2E8F0] pt-3 space-y-2 text-[12px] text-[#526568]" style="display: none;">
                                <div class="p-2.5 rounded bg-[#F4F8F8] border border-[#E2E8F0]">
                                    <div class="font-semibold text-[#163A3A]">{{ $client->contact_name }} <span class="text-[10px] text-[#0F766E] font-appMono">(Primary)</span></div>
                                    <div class="text-[11px]">{{ $client->contact_email ?: 'No email' }} &middot; {{ $client->contact_phone ?: 'No phone' }}</div>
                                </div>
                                @foreach($clientIndividuals as $ind)
                                    <div class="p-2.5 rounded bg-[#F4F8F8] border border-[#E2E8F0]">
                                        <div class="font-semibold text-[#163A3A]">{{ $ind['name'] ?? '' }}</div>
                                        <div class="text-[11px]">{{ $ind['role'] ?? 'Contact' }} &middot; {{ $ind['email'] ?? '' }}</div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    {{-- Right Column: External IDs, Custom fields for pricing, Terms --}}
                    <div class="xl:col-span-3 space-y-4">
                        <div class="bg-white rounded-[12px] border border-[#E2E8F0] shadow-sm">
                            <button type="button" @click="openExternal = !openExternal" class="w-full px-5 py-4 flex items-center justify-between text-[14px] font-bold text-[#163A3A]">
                                <span>External IDs</span>
                                <i class="fa-solid text-xs text-[#526568]" :class="openExternal ? 'fa-chevron-down' : 'fa-chevron-right'"></i>
                            </button>
                            <div x-show="openExternal" class="px-5 pb-4 border-t border-[#E2E8F0] pt-3 space-y-1.5 text-[12px] text-[#526568]" style="display: none;">
                                @forelse($clientExternal as $ext)
                                    <div class="flex justify-between"><span>{{ $ext['system'] ?? 'System' }}</span><span class="font-appMono text-[#163A3A]">{{ $ext['external_id'] ?? '' }}</span></div>
                                @empty
                                    <div class="text-[#94A3A8]">No external IDs linked yet.</div>
                                @endforelse
                            </div>
                        </div>

                        <div class="bg-white rounded-[12px] border border-[#E2E8F0] shadow-sm">
                            <button type="button" @click="openCustomPricing = !openCustomPricing" class="w-full px-5 py-4 flex items-center justify-between text-[14px] font-bold text-[#163A3A]">
                                <span>Custom fields for pricing</span>
                                <i class="fa-solid text-xs text-[#526568]" :class="openCustomPricing ? 'fa-chevron-down' : 'fa-chevron-right'"></i>
                            </button>
                            <div x-show="openCustomPricing" class="px-5 pb-4 border-t border-[#E2E8F0] pt-3 space-y-1.5 text-[12px] text-[#526568]" style="display: none;">
                                @forelse($customFields as $cf)
                                    <div class="flex justify-between"><span>{{ $cf->name }}</span><span class="font-appMono text-[#163A3A]">{{ $client->custom_fields[$cf->field_key] ?? '—' }}</span></div>
                                @empty
                                    <div class="text-[#94A3A8]">No custom pricing fields defined.</div>
                                @endforelse
                            </div>
                        </div>

                        <div class="bg-white rounded-[12px] border border-[#E2E8F0] shadow-sm">
                            <button type="button" @click="openTerms = !openTerms" class="w-full px-5 py-4 flex items-center justify-between text-[14px] font-bold text-[#163A3A]">
                                <span>Terms</span>
                                <i class="fa-solid text-xs text-[#526568]" :class="openTerms ? 'fa-chevron-down' : 'fa-chevron-right'"></i>
                            </button>
                            <div x-show="openTerms" class="px-5 pb-4 border-t border-[#E2E8F0] pt-3 space-y-1.5 text-[12px] text-[#526568]" style="display: none;">
                                <div class="flex justify-between"><span>Director</span><span class="text-[#163A3A]">{{ $clientTerms['director'] ?? ($client->manager?->name ?? 'Default') }}</span></div>
                                <div class="flex justify-between"><span>Manager</span><span class="text-[#163A3A]">{{ $clientTerms['manager'] ?? ($client->manager?->name ?? 'Default') }}</span></div>
                                <div class="flex justify-between"><span>Payment due</span><span class="text-[#163A3A]">{{ $clientTerms['paymentDueDays'] ?? '7 days' }}</span></div>
                                <div class="flex justify-between"><span>Terms accepted</span><span class="text-[#0F766E] font-semibold">{{ $client->terms_accepted ? 'Yes' : 'Pending' }}</span></div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Single-Page Edit View --}}
                <div x-show="editingOverview" class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-5 text-xs" style="display: none;">
                    <div class="flex items-center justify-between border-b border-[#E2E8F0] pb-3">
                        <div>
                            <h3 class="text-base font-bold text-[#163A3A]">Edit Client Details</h3>
                            <p class="text-[#526568]">Update client details for {{ $client->company_name }}.</p>
                        </div>
                        <button type="button" @click="editingOverview = false" class="px-3.5 py-1.5 rounded-[8px] border border-[#E2E8F0] text-[#526568] hover:text-[#0F766E] font-semibold">
                            Back to Overview
                        </button>
                    </div>

                    <form method="POST" action="{{ route('app.clients.update', $client) }}" class="space-y-4">
                        @csrf @method('PUT')
                        <div class="grid sm:grid-cols-3 gap-4">
                            <div>
                                <label class="block font-semibold text-[#163A3A] mb-1">Company Name</label>
                                <input type="text" name="company_name" value="{{ $client->company_name }}" required class="w-full px-3 py-2 rounded border border-[#E2E8F0]">
                            </div>
                            <div>
                                <label class="block font-semibold text-[#163A3A] mb-1">Business Type</label>
                                <input type="text" name="business_type" value="{{ $client->business_type }}" required class="w-full px-3 py-2 rounded border border-[#E2E8F0]">
                            </div>
                            <div>
                                <label class="block font-semibold text-[#163A3A] mb-1">Client Subtype</label>
                                <input type="text" name="client_subtype" value="{{ $client->client_subtype }}" class="w-full px-3 py-2 rounded border border-[#E2E8F0]">
                            </div>
                            <div>
                                <label class="block font-semibold text-[#163A3A] mb-1">Status</label>
                                <select name="status" class="w-full px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                                    @foreach(['prospect', 'onboarding', 'active', 'archived', 'disengaged'] as $st)
                                        <option value="{{ $st }}" @selected($client->status === $st)>{{ ucfirst($st) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block font-semibold text-[#163A3A] mb-1">Company Number</label>
                                <input type="text" name="company_number" value="{{ $client->company_number }}" class="w-full px-3 py-2 rounded border border-[#E2E8F0]">
                            </div>
                            <div>
                                <label class="block font-semibold text-[#163A3A] mb-1">CH Auth Code</label>
                                <input type="text" name="auth_code" value="{{ $client->auth_code }}" class="w-full px-3 py-2 rounded border border-[#E2E8F0]">
                            </div>
                            <div>
                                <label class="block font-semibold text-[#163A3A] mb-1">Primary Contact Name</label>
                                <input type="text" name="contact_name" value="{{ $client->contact_name }}" required class="w-full px-3 py-2 rounded border border-[#E2E8F0]">
                            </div>
                            <div>
                                <label class="block font-semibold text-[#163A3A] mb-1">Contact Email</label>
                                <input type="email" name="contact_email" value="{{ $client->contact_email }}" class="w-full px-3 py-2 rounded border border-[#E2E8F0]">
                            </div>
                            <div>
                                <label class="block font-semibold text-[#163A3A] mb-1">Contact Phone</label>
                                <input type="text" name="contact_phone" value="{{ $client->contact_phone }}" class="w-full px-3 py-2 rounded border border-[#E2E8F0]">
                            </div>
                            <div>
                                <label class="block font-semibold text-[#163A3A] mb-1">Date of Incorporation</label>
                                <input type="date" name="incorporation_date" value="{{ $client->incorporation_date?->format('Y-m-d') }}" class="w-full px-3 py-2 rounded border border-[#E2E8F0]">
                            </div>
                            <div>
                                <label class="block font-semibold text-[#163A3A] mb-1">Engage Date</label>
                                <input type="date" name="engage_date" value="{{ $client->engage_date?->format('Y-m-d') }}" class="w-full px-3 py-2 rounded border border-[#E2E8F0]">
                            </div>
                            <div>
                                <label class="block font-semibold text-[#163A3A] mb-1">Year End Date</label>
                                <input type="date" name="year_end_date" value="{{ $client->year_end_date?->format('Y-m-d') }}" class="w-full px-3 py-2 rounded border border-[#E2E8F0]">
                            </div>
                            <div>
                                <label class="block font-semibold text-[#163A3A] mb-1">Client Manager</label>
                                <select name="manager_id" class="w-full px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                                    <option value="">Unassigned</option>
                                    @foreach($users as $u)
                                        <option value="{{ $u->id }}" @selected($client->manager_id == $u->id)>{{ $u->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block font-semibold text-[#163A3A] mb-1">Office</label>
                                <select name="office_id" class="w-full px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                                    @foreach($offices as $off)
                                        <option value="{{ $off->id }}" @selected($client->office_id == $off->id)>{{ $off->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="flex items-end pb-2">
                                <label class="inline-flex items-center gap-2 cursor-pointer font-medium text-[#163A3A]">
                                    <input type="hidden" name="e_reminders" value="0">
                                    <input type="checkbox" name="e_reminders" value="1" @checked($client->e_reminders) class="accent-[#0F766E]">
                                    <span>CH E-Reminders Subscribed</span>
                                </label>
                            </div>
                            @foreach($customFields as $cf)
                                <div>
                                    <label class="block font-semibold text-[#163A3A] mb-1">{{ $cf->name }}</label>
                                    <input type="text" name="custom_fields[{{ $cf->field_key }}]" value="{{ $client->custom_fields[$cf->field_key] ?? '' }}" class="w-full px-3 py-2 rounded border border-[#E2E8F0]">
                                </div>
                            @endforeach
                        </div>

                        <div class="flex items-center justify-end gap-3 pt-2">
                            <button type="button" @click="editingOverview = false" class="px-4 py-2 rounded-[8px] border border-[#E2E8F0] text-[#526568] font-semibold">Cancel</button>
                            <button type="submit" class="px-5 py-2 rounded-[8px] bg-[#0F766E] hover:bg-[#0D9488] text-white font-semibold">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- SECTION: Tax References --}}
            <div x-show="section === 'tax-references'" class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-4 text-xs" style="display: none;">
                <h2 class="text-base font-bold text-[#163A3A]">Tax References</h2>
                <form method="POST" action="{{ route('app.clients.update', $client) }}" class="grid sm:grid-cols-3 gap-4">
                    @csrf @method('PUT')
                    <input type="hidden" name="company_name" value="{{ $client->company_name }}">
                    <input type="hidden" name="business_type" value="{{ $client->business_type }}">
                    <input type="hidden" name="contact_name" value="{{ $client->contact_name }}">
                    <input type="hidden" name="status" value="{{ $client->status }}">
                    <div><label class="block font-semibold text-[#163A3A] mb-1">UTR</label><input type="text" name="utr" value="{{ $client->utr }}" placeholder="10-digit UTR" class="w-full px-3 py-2 rounded border border-[#E2E8F0]"></div>
                    <div><label class="block font-semibold text-[#163A3A] mb-1">VAT Number</label><input type="text" name="vat_number" value="{{ $client->vat_number }}" placeholder="GB123456789" class="w-full px-3 py-2 rounded border border-[#E2E8F0]"></div>
                    <div><label class="block font-semibold text-[#163A3A] mb-1">VAT Quarter</label><input type="text" name="vat_quarter_end" value="{{ $client->vat_quarter_end }}" placeholder="Mar / Jun / Sep / Dec" class="w-full px-3 py-2 rounded border border-[#E2E8F0]"></div>
                    <div class="sm:col-span-3 flex justify-end">
                        <button type="submit" class="px-5 py-2 rounded-[8px] bg-[#0F766E] hover:bg-[#0D9488] text-white font-semibold">Save Tax References</button>
                    </div>
                </form>
            </div>

            {{-- SECTION: Get TaxCalc --}}
            <div x-show="section === 'taxcalc'" class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-4 text-xs" style="display: none;">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-bold text-[#163A3A]">TaxCalc Integration</h2>
                        <p class="text-[#526568] mt-1">Synchronise client company &amp; tax reference fields with TaxCalc.</p>
                    </div>
                    <a href="{{ route('app.settings.index') }}" class="px-4 py-2 rounded-[8px] bg-[#0F766E] hover:bg-[#0D9488] text-white font-semibold">Configure in Settings</a>
                </div>
                <div class="grid sm:grid-cols-3 gap-3 p-4 rounded-[10px] bg-[#F4F8F8] border border-[#E2E8F0]">
                    <div><div class="text-[#94A3A8]">Company Name</div><div class="font-semibold text-[#163A3A]">{{ $client->company_name }}</div></div>
                    <div><div class="text-[#94A3A8]">Company Number</div><div class="font-appMono font-semibold text-[#163A3A]">{{ $client->company_number ?: '—' }}</div></div>
                    <div><div class="text-[#94A3A8]">UTR</div><div class="font-appMono font-semibold text-[#163A3A]">{{ $client->utr ?: '—' }}</div></div>
                </div>
            </div>

            {{-- SECTION: AML --}}
            <div x-show="section === 'aml'" class="space-y-4 text-xs" style="display: none;">
                <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-base font-bold text-[#163A3A]">AML Checks &amp; Risk Assessments</h2>
                        <a href="{{ route('app.aml.index') }}" class="text-[#0F766E] font-semibold hover:underline">Full AML Workspace &rsaquo;</a>
                    </div>
                    <form method="POST" action="{{ route('app.aml.store') }}" class="grid sm:grid-cols-4 gap-3 items-end">
                        @csrf
                        <input type="hidden" name="client_id" value="{{ $client->id }}">
                        <div>
                            <label class="block font-semibold text-[#163A3A] mb-1">Check Type</label>
                            <select name="check_type" class="w-full px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                                <option value="risk_assessment">AML Risk Assessment (Free)</option>
                                <option value="id_check">UK ID Verification (4 credits)</option>
                                <option value="biometric">Biometric Check (9 credits)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-[#163A3A] mb-1">Subject Name</label>
                            <input type="text" name="subject_name" value="{{ $client->contact_name ?: $client->company_name }}" required class="w-full px-3 py-2 rounded border border-[#E2E8F0]">
                        </div>
                        <div>
                            <label class="block font-semibold text-[#163A3A] mb-1">Risk Level</label>
                            <select name="risk_score" class="w-full px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                                <option value="low">Low</option>
                                <option value="medium">Medium</option>
                                <option value="high">High</option>
                            </select>
                        </div>
                        <button type="submit" class="px-4 py-2 rounded-[8px] bg-[#0F766E] hover:bg-[#0D9488] text-white font-semibold">Run Check</button>
                    </form>
                    <div class="divide-y divide-[#E2E8F0] pt-2">
                        @forelse($client->amlChecks as $check)
                            <div class="py-3 flex justify-between items-center">
                                <div>
                                    <span class="font-semibold text-[#163A3A]">{{ $check->subject_name }}</span>
                                    <span class="text-[#526568] ml-2">({{ $check->check_type }})</span>
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full font-appMono bg-[#CCFBF1] text-[#0F766E]">{{ strtoupper($check->status) }} &middot; {{ $check->risk_score }}</span>
                            </div>
                        @empty
                            <p class="py-3 text-[#94A3A8]">No AML checks logged for {{ $client->company_name }} yet.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- SECTION: Service Engagements (Select Dynamic Services, Activate, Checklist & Deadlines) --}}
            <div x-show="section === 'engagements'" class="space-y-5 text-xs" style="display: none;">
                <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#E2E8F0] pb-3">
                        <div>
                            <h2 class="text-base font-bold text-[#172B4D]">Engage Services for {{ $client->company_name }}</h2>
                            <p class="text-[#64748B]">Select individual services from your firm's catalogue. Activating generates checklists, deadlines, and tasks.</p>
                        </div>
                        <a href="{{ route('app.services.index') }}" class="text-[#0F8B8D] font-semibold hover:underline">Manage Service Catalogue &rsaquo;</a>
                    </div>

                    @if($services->isEmpty())
                        <div class="p-4 rounded-[8px] bg-[#F7F9FC] border border-[#E2E8F0] text-[#64748B]">
                            No services defined yet. <a href="{{ route('app.services.create') }}" class="text-[#0F8B8D] font-semibold underline">Create a service template</a> first.
                        </div>
                    @else
                        <form method="POST" action="{{ route('app.clients.engagements.store', $client) }}" class="space-y-4">
                            @csrf
                            <div class="space-y-2.5">
                                @foreach($services as $svc)
                                    <div class="p-3.5 rounded-[10px] border border-[#E2E8F0] bg-[#F7F9FC] grid sm:grid-cols-12 gap-3 items-center">
                                        <label class="sm:col-span-5 flex items-center gap-2.5 cursor-pointer font-semibold text-[#172B4D]">
                                            <input type="checkbox" name="service_ids[]" value="{{ $svc->id }}" class="accent-[#0F8B8D]">
                                            <span>{{ $svc->name }} <span class="font-mono text-[10px] text-[#64748B]">({{ $svc->code ?: $svc->frequency }})</span></span>
                                        </label>
                                        <div class="sm:col-span-2">
                                            <label class="block text-[10px] text-[#64748B]">Qty / Metric</label>
                                            <input type="number" step="0.01" min="0" name="metrics[{{ $svc->id }}]" value="1" class="w-full px-2 py-1 rounded border border-[#E2E8F0] bg-white">
                                        </div>
                                        <div class="sm:col-span-3">
                                            <label class="block text-[10px] text-[#64748B]">Negotiated Fee Override ({{ $svc->allow_client_override ? 'Allowed' : 'Locked' }})</label>
                                            <input type="number" step="0.01" min="0" name="overrides[{{ $svc->id }}]" placeholder="Default: {{ $svc->base_price }}" @disabled(!$svc->allow_client_override) class="w-full px-2 py-1 rounded border border-[#E2E8F0] bg-white">
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label class="block text-[10px] text-[#64748B]">Discount %</label>
                                            <input type="number" step="0.1" min="0" max="100" name="discounts[{{ $svc->id }}]" placeholder="0%" class="w-full px-2 py-1 rounded border border-[#E2E8F0] bg-white">
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                                <div class="flex flex-wrap gap-4">
                                    <label class="inline-flex items-center gap-1.5 font-medium text-[#172B4D]"><input type="checkbox" name="generate_proposal" value="1" checked class="accent-[#0F8B8D]"> Generate Proposal &amp; Engagement Letter</label>
                                    <label class="inline-flex items-center gap-1.5 font-medium text-[#172B4D]"><input type="checkbox" name="activate_immediately" value="1" class="accent-[#0F8B8D]"> Activate immediately (auto-generate docs, deadlines &amp; tasks)</label>
                                </div>
                                <button type="submit" class="px-5 py-2 rounded-[8px] bg-[#0F8B8D] hover:bg-[#0c7476] text-white font-semibold">Create Engagement(s)</button>
                            </div>
                        </form>
                    @endif
                </div>

                {{-- Existing Engagements --}}
                <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-3">
                    <h3 class="text-sm font-bold text-[#172B4D]">Client Service Engagements ({{ $client->engagements->count() }})</h3>
                    @forelse($client->engagements as $eng)
                        <div class="p-4 rounded-[10px] border border-[#E2E8F0] flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <div class="font-bold text-[#172B4D]">{{ $eng->service_name }} <span class="font-mono text-[11px] text-[#64748B]">({{ $eng->reference }})</span></div>
                                <div class="text-[#64748B] mt-0.5">Agreed: &pound;{{ number_format($eng->agreed_fee, 2) }} + Tax &middot; Total: &pound;{{ number_format($eng->total_fee, 2) }} ({{ ucfirst($eng->billing_frequency) }})</div>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-full font-mono text-[10px] {{ $eng->status === 'active' ? 'bg-[#0F8B8D]/10 text-[#0F8B8D]' : 'bg-amber-50 text-amber-800' }}">{{ strtoupper($eng->status) }}</span>
                                @if($eng->status !== 'active')
                                    <form method="POST" action="{{ route('app.clients.engagements.activate', [$client, $eng]) }}">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 rounded-[6px] bg-[#0F8B8D] text-white font-semibold">Activate Service</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-[#64748B]">No engagements created for this client yet.</p>
                    @endforelse
                </div>

                {{-- Generated Engagement Documents & Deadlines --}}
                <div class="grid lg:grid-cols-2 gap-5">
                    <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-5 shadow-sm space-y-3">
                        <h3 class="text-sm font-bold text-[#172B4D]">Required Document Checklist ({{ $client->engagementDocuments->count() }})</h3>
                        @forelse($client->engagementDocuments as $ed)
                            <div class="p-3 rounded-[8px] border border-[#E2E8F0] space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <div>
                                        <span class="font-semibold text-[#172B4D]">{{ $ed->document_name }} <span class="text-[10px] text-[#64748B]">({{ $ed->requirement_type }})</span></span>
                                        <p class="text-[10px] text-[#64748B]">Max {{ min(2, max(1, (int) ($ed->max_file_size_mb ?: 2))) }} MB @if($ed->accepted_formats) · {{ strtoupper(implode(', ', $ed->accepted_formats)) }} @endif</p>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-full font-mono text-[10px] {{ $ed->status === 'verified' ? 'bg-[#0F8B8D]/10 text-[#0F8B8D]' : 'bg-amber-50 text-amber-800' }}">{{ strtoupper($ed->status) }}</span>
                                </div>
                                @if($ed->file_path)
                                    <div class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-[6px] bg-[#F7F9FC] border border-[#E2E8F0] text-[11px]">
                                        <span class="text-[#172B4D] font-medium truncate"><i class="fa-solid fa-file-lines text-[#0F8B8D] mr-1.5"></i>{{ basename($ed->file_path) }}</span>
                                        <a href="{{ route('app.clients.documents.download', [$client, $ed]) }}" target="_blank"
                                           class="shrink-0 px-2.5 py-1 rounded bg-white border border-[#E2E8F0] text-[#0F8B8D] hover:bg-[#0F8B8D]/10 font-semibold transition">
                                            <i class="fa-solid fa-eye mr-1"></i>View / Download
                                        </a>
                                    </div>
                                @endif
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <form method="POST" action="{{ route('app.clients.documents.upload', [$client, $ed]) }}" enctype="multipart/form-data" class="flex items-center gap-2">
                                        @csrf
                                        <input type="file" name="file" required class="text-[11px] w-44">
                                        <button type="submit" class="px-2.5 py-1 rounded bg-[#172B4D] text-white font-semibold">Upload</button>
                                    </form>
                                    @if($ed->status === 'uploaded')
                                        <form method="POST" action="{{ route('app.clients.documents.verify', [$client, $ed]) }}">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded bg-[#0F8B8D] text-white font-semibold">Verify</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="text-[#64748B]">Activate an engagement to auto-generate required documents.</p>
                        @endforelse
                    </div>

                    <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-5 shadow-sm space-y-3">
                        <h3 class="text-sm font-bold text-[#172B4D]">Engagement Deadlines ({{ $client->engagementDeadlines->count() }})</h3>
                        @forelse($client->engagementDeadlines as $dl)
                            <div class="p-3 rounded-[8px] border border-[#E2E8F0] flex items-center justify-between gap-2">
                                <div>
                                    <div class="font-semibold text-[#172B4D]">{{ $dl->title }}</div>
                                    <div class="text-[11px] text-[#64748B]">{{ \App\Models\ServiceDeadline::CATEGORIES[$dl->deadline_category] ?? $dl->deadline_category }} &middot; Due {{ $dl->effectiveDueDate()->format('d M Y') }}</div>
                                </div>
                                @if($dl->status !== 'completed')
                                    <form method="POST" action="{{ route('app.clients.deadlines.complete', [$client, $dl]) }}">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded bg-[#0F8B8D] text-white font-semibold">Complete</button>
                                    </form>
                                @else
                                    <span class="px-2 py-0.5 rounded-full bg-[#0F8B8D]/10 text-[#0F8B8D] font-mono text-[10px]">COMPLETED</span>
                                @endif
                            </div>
                        @empty
                            <p class="text-[#64748B]">Activate an engagement to auto-generate statutory &amp; internal deadlines.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- SECTION: Jobs --}}
            <div x-show="section === 'jobs'" class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-4 text-xs" style="display: none;">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-bold text-[#163A3A]">Jobs for {{ $client->company_name }}</h2>
                    <a href="{{ route('app.jobs.index', ['client_id' => $client->id]) }}" class="text-[#0F766E] font-semibold hover:underline">Open Jobs Board &rsaquo;</a>
                </div>
                <div class="divide-y divide-[#E2E8F0]">
                    @forelse($client->jobs as $j)
                        <div class="py-3 flex items-center justify-between">
                            <div>
                                <div class="font-semibold text-[#163A3A]">{{ $j->title }}</div>
                                <div class="text-[#526568]">Assignee: {{ $j->assignee?->name ?? 'Unassigned' }} &middot; Due {{ $j->due_date?->format('d/m/Y') ?? '—' }}</div>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full bg-[#CCFBF1] text-[#0F766E] font-appMono">{{ \App\Models\PracticeJob::PHASES[$j->phase] ?? $j->phase }}</span>
                        </div>
                    @empty
                        <p class="py-4 text-[#94A3A8]">No jobs scheduled yet.</p>
                    @endforelse
                </div>
            </div>

            {{-- SECTION: Tailored Checklists --}}
            <div x-show="section === 'checklists'" class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-3 text-xs" style="display: none;">
                <h2 class="text-base font-bold text-[#163A3A]">Tailored Checklists</h2>
                @forelse($allChecklists as $chk)
                    <form method="POST" action="{{ route('app.checklists.toggle', $chk) }}" class="p-3 rounded-[8px] border border-[#E2E8F0] flex items-center justify-between">
                        @csrf
                        <button type="submit" class="flex items-center gap-2 {{ $chk->is_completed ? 'line-through text-[#94A3A8]' : 'text-[#163A3A] font-medium' }}">
                            <i class="fa-regular {{ $chk->is_completed ? 'fa-square-check text-[#0F766E]' : 'fa-square text-[#94A3A8]' }}"></i>
                            <span>{{ $chk->label }}</span>
                        </button>
                    </form>
                @empty
                    <p class="text-[#94A3A8]">No tailored checklist items yet.</p>
                @endforelse
            </div>

            {{-- SECTION: Time Tracking --}}
            <div x-show="section === 'time-tracking'" class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-4 text-xs" style="display: none;">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-bold text-[#163A3A]">Time Tracking</h2>
                    <a href="{{ route('app.time-logs.index') }}" class="text-[#0F766E] font-semibold hover:underline">Open Time Logs &rsaquo;</a>
                </div>
                <div class="divide-y divide-[#E2E8F0]">
                    @forelse($client->timeLogs as $tl)
                        <div class="py-3 flex justify-between">
                            <div><strong class="text-[#163A3A]">{{ $tl->description }}</strong> <span class="text-[#526568]">by {{ $tl->user?->name }}</span></div>
                            <span class="font-appMono text-[#0F766E]">{{ $tl->duration_minutes }}m</span>
                        </div>
                    @empty
                        <p class="py-3 text-[#94A3A8]">No time logs recorded for this client yet.</p>
                    @endforelse
                </div>
            </div>

            {{-- SECTION: Communication --}}
            <div x-show="section === 'communication'" class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-4 text-xs" style="display: none;">
                <h2 class="text-base font-bold text-[#163A3A]">Communication &amp; Messages</h2>
                <form method="POST" action="{{ route('app.communications.send') }}" class="grid sm:grid-cols-4 gap-3 items-end pb-4 border-b border-[#E2E8F0]">
                    @csrf
                    <input type="hidden" name="mode" value="single">
                    <input type="hidden" name="client_id" value="{{ $client->id }}">
                    <div>
                        <label class="block font-semibold text-[#163A3A] mb-1">Channel</label>
                        <select name="channel" class="w-full px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                            <option value="email">Email</option>
                            <option value="portal">Client Portal</option>
                            <option value="sms">SMS</option>
                            <option value="internal_note">Internal Note</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block font-semibold text-[#163A3A] mb-1">Subject</label>
                        <input type="text" name="subject" required placeholder="Subject" class="w-full px-3 py-2 rounded border border-[#E2E8F0]">
                    </div>
                    <button type="submit" class="px-4 py-2 rounded-[8px] bg-[#0F766E] hover:bg-[#0D9488] text-white font-semibold">Send Message</button>
                    <div class="sm:col-span-4">
                        <textarea name="body" rows="2" required placeholder="Write a message to {{ $client->company_name }}..." class="w-full px-3 py-2 rounded border border-[#E2E8F0]"></textarea>
                    </div>
                </form>
                <div class="divide-y divide-[#E2E8F0]">
                    @forelse($client->messages as $msg)
                        <div class="py-3">
                            <div class="font-semibold text-[#163A3A]">{{ $msg->subject }} <span class="text-[#94A3A8] font-appMono">({{ $msg->channel }} / {{ $msg->status }})</span></div>
                            <p class="text-[#526568] mt-1">{{ $msg->body }}</p>
                        </div>
                    @empty
                        <p class="py-3 text-[#94A3A8]">No communication history yet.</p>
                    @endforelse
                </div>
            </div>

            {{-- SECTION: Deals --}}
            <div x-show="section === 'deals'" class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-4 text-xs" style="display: none;">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-bold text-[#163A3A]">Deals</h2>
                    <a href="{{ route('app.deals.index', ['new' => 1]) }}" class="px-3.5 py-1.5 rounded-[8px] bg-[#0F766E] text-white font-semibold">+ Create Deal</a>
                </div>
                <div class="divide-y divide-[#E2E8F0]">
                    @forelse($client->deals as $deal)
                        <div class="py-3 flex justify-between items-center">
                            <div>
                                <div class="font-semibold text-[#163A3A]">{{ $deal->title }}</div>
                                <div class="text-[#526568]">Stage: {{ ucfirst($deal->stage) }}</div>
                            </div>
                            <span class="font-appMono font-semibold text-[#0F766E]">&pound;{{ number_format($deal->annual_value, 0) }}/yr</span>
                        </div>
                    @empty
                        <p class="py-3 text-[#94A3A8]">No deals linked to this client yet.</p>
                    @endforelse
                </div>
            </div>

            {{-- SECTION: Memos --}}
            <div x-show="section === 'memos'" class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-4 text-xs" style="display: none;">
                <h2 class="text-base font-bold text-[#163A3A]">Client Memos &amp; Internal Notes</h2>
                <form method="POST" action="{{ route('app.clients.update', $client) }}" class="space-y-3">
                    @csrf @method('PUT')
                    <input type="hidden" name="company_name" value="{{ $client->company_name }}">
                    <input type="hidden" name="business_type" value="{{ $client->business_type }}">
                    <input type="hidden" name="contact_name" value="{{ $client->contact_name }}">
                    <input type="hidden" name="status" value="{{ $client->status }}">
                    <textarea name="notes" rows="5" placeholder="Add internal practice notes or memos for {{ $client->company_name }}..." class="w-full px-3 py-2 rounded border border-[#E2E8F0]">{{ $client->notes }}</textarea>
                    <button type="submit" class="px-5 py-2 rounded-[8px] bg-[#0F766E] hover:bg-[#0D9488] text-white font-semibold">Save Memo</button>
                </form>
            </div>

            {{-- SECTION: Service Auto Reminders --}}
            <div x-show="section === 'reminders'" class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-3 text-xs" style="display: none;">
                <h2 class="text-base font-bold text-[#163A3A]">Service Auto Reminders</h2>
                <p class="text-[#526568]">Automated document chases and deadline reminders for {{ $client->company_name }}.</p>
                <div class="p-4 rounded-[10px] bg-[#F4F8F8] border border-[#E2E8F0] flex items-center justify-between">
                    <div>
                        <div class="font-semibold text-[#163A3A]">Companies House E-Reminders</div>
                        <div class="text-[#526568]">Status: {{ $client->e_reminders ? 'Subscribed' : 'Not subscribed' }}</div>
                    </div>
                    <button type="button" @click="section = 'overview'; editingOverview = true" class="px-3.5 py-1.5 rounded-[8px] border border-[#0F766E] text-[#0F766E] font-semibold">Update in General Info</button>
                </div>
            </div>

            {{-- SECTION: Files (Exact Engager Folder Explorer) --}}
            <div x-show="section === 'files'" class="space-y-4 text-xs" style="display: none;">
                {{-- Top Header Bar --}}
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-xl font-bold text-[#163A3A]">Files</h2>
                    <div class="flex flex-wrap items-center gap-2">
                        <form method="POST" action="{{ route('app.clients.files.restrict', $client) }}">
                            @csrf
                            <button type="submit" class="px-3.5 py-2 rounded-[8px] border {{ $client->files_restricted ? 'bg-amber-50 border-amber-300 text-amber-800' : 'bg-white border-[#E2E8F0] text-[#163A3A] hover:border-[#0F766E]' }} font-semibold inline-flex items-center gap-1.5 shadow-sm">
                                <i class="fa-solid {{ $client->files_restricted ? 'fa-lock' : 'fa-lock-open' }}"></i>
                                {{ $client->files_restricted ? 'Top-level folders restricted' : 'Restrict access to top-level folders' }}
                            </button>
                        </form>
                        <a href="{{ route('app.clients.files.download-all', $client) }}" class="px-3.5 py-2 rounded-[8px] bg-white border border-[#E2E8F0] hover:border-[#0F766E] text-[#163A3A] font-semibold inline-flex items-center gap-1.5 shadow-sm">
                            <i class="fa-solid fa-download"></i> Download all files
                        </a>
                        <a href="{{ route('app.clients.hub', ['client' => $client->id, 'section' => 'files', 'folder' => $currentFolder?->id, 'view' => $filesViewMode]) }}"
                           class="w-9 h-9 rounded-[8px] bg-white border border-[#E2E8F0] hover:border-[#0F766E] text-[#526568] flex items-center justify-center shadow-sm" title="Refresh">
                            <i class="fa-solid fa-rotate"></i>
                        </a>
                        <div class="inline-flex rounded-[8px] border border-[#E2E8F0] bg-white overflow-hidden shadow-sm">
                            <a href="{{ route('app.clients.hub', ['client' => $client->id, 'section' => 'files', 'folder' => $currentFolder?->id, 'view' => 'grid']) }}"
                               class="w-9 h-9 flex items-center justify-center {{ $filesViewMode === 'grid' ? 'bg-[#0F766E] text-white' : 'text-[#526568] hover:bg-[#F4F8F8]' }}" title="Grid view">
                                <i class="fa-solid fa-grip"></i>
                            </a>
                            <a href="{{ route('app.clients.hub', ['client' => $client->id, 'section' => 'files', 'folder' => $currentFolder?->id, 'view' => 'list']) }}"
                               class="w-9 h-9 flex items-center justify-center border-l border-[#E2E8F0] {{ $filesViewMode === 'list' ? 'bg-[#0F766E] text-white' : 'text-[#526568] hover:bg-[#F4F8F8]' }}" title="List view">
                                <i class="fa-solid fa-list"></i>
                            </a>
                        </div>
                    </div>
                </div>

                {{-- Breadcrumb Bar --}}
                <div class="bg-white rounded-[10px] border border-[#E2E8F0] px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 shadow-sm">
                    <div class="flex flex-wrap items-center gap-1.5 text-[#163A3A] font-semibold">
                        <a href="{{ route('app.clients.hub', ['client' => $client->id, 'section' => 'files', 'view' => $filesViewMode]) }}" class="hover:text-[#0F766E] inline-flex items-center gap-1.5">
                            <i class="fa-solid fa-house text-[#526568]"></i> Root folder
                        </a>
                        @foreach($breadcrumbs as $bc)
                            <i class="fa-solid fa-chevron-right text-[10px] text-[#94A3A8] mx-1"></i>
                            <a href="{{ route('app.clients.hub', ['client' => $client->id, 'section' => 'files', 'folder' => $bc->id, 'view' => $filesViewMode]) }}" class="hover:text-[#0F766E]">
                                {{ $bc->name }}
                            </a>
                        @endforeach
                    </div>
                    @if(! $currentFolder)
                        <span class="text-[#94A3A8] inline-flex items-center gap-1.5"><i class="fa-regular fa-circle-info"></i> Open a folder to add or change its contents.</span>
                    @else
                        <div class="flex items-center gap-2">
                            <form method="POST" action="{{ route('app.clients.files.folders.share', [$client, $currentFolder]) }}">
                                @csrf
                                <button type="submit" class="px-2.5 py-1 rounded-[6px] border font-semibold inline-flex items-center gap-1.5 {{ $currentFolder->shared_with_client ? 'bg-[#CCFBF1]/50 border-[#0F766E]/40 text-[#0F766E]' : 'bg-[#F4F8F8] border-[#E2E8F0] text-[#526568]' }}">
                                    <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                                    {{ $currentFolder->shared_with_client ? 'Shared in Client Portal (Click to Unshare)' : 'Internal Only (Click to Share with Client)' }}
                                </button>
                            </form>
                        </div>
                    @endif
                </div>

                {{-- Inside Folder Actions: Upload File & Create Sub-folder --}}
                @if($currentFolder)
                    <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-4 shadow-sm grid lg:grid-cols-12 gap-4 items-end">
                        <form method="POST" action="{{ route('app.clients.files.upload', $client) }}" enctype="multipart/form-data" class="lg:col-span-8 flex flex-wrap items-end gap-2">
                            @csrf
                            <input type="hidden" name="folder_id" value="{{ $currentFolder->id }}">
                            <div class="flex-1 min-w-[160px]">
                                <label class="block font-semibold text-[#163A3A] mb-1">Title (optional)</label>
                                <input type="text" name="title" placeholder="e.g. Q1 VAT Return" class="w-full px-3 py-1.5 rounded border border-[#E2E8F0]">
                            </div>
                            <div>
                                <label class="block font-semibold text-[#163A3A] mb-1">File (Max 2 MB)</label>
                                <input type="file" name="file" required class="text-[11px] w-48">
                            </div>
                            <button type="submit" class="px-4 py-2 rounded-[8px] bg-[#0F766E] hover:bg-[#0D9488] text-white font-semibold">Upload File</button>
                        </form>
                        <form method="POST" action="{{ route('app.clients.files.folders.create', $client) }}" class="lg:col-span-4 flex items-end gap-2">
                            @csrf
                            <input type="hidden" name="parent_id" value="{{ $currentFolder->id }}">
                            <div class="flex-1">
                                <label class="block font-semibold text-[#163A3A] mb-1">New Sub-folder</label>
                                <input type="text" name="name" required placeholder="e.g. 2026" class="w-full px-3 py-1.5 rounded border border-[#E2E8F0]">
                            </div>
                            <button type="submit" class="px-3.5 py-2 rounded-[8px] border border-[#0F766E] text-[#0F766E] hover:bg-[#CCFBF1]/30 font-semibold">+ Folder</button>
                        </form>
                    </div>
                @elseif(! $client->files_restricted)
                    <div class="flex justify-end">
                        <form method="POST" action="{{ route('app.clients.files.folders.create', $client) }}" class="flex items-center gap-2">
                            @csrf
                            <input type="text" name="name" required placeholder="New top-level folder..." class="px-3 py-1.5 rounded-[8px] border border-[#E2E8F0] bg-white">
                            <label class="inline-flex items-center gap-1 text-[#526568]"><input type="checkbox" name="shared_with_client" value="1" class="accent-[#0F766E]"> Share</label>
                            <button type="submit" class="px-3 py-1.5 rounded-[8px] bg-[#0F766E] text-white font-semibold">+ Folder</button>
                        </form>
                    </div>
                @endif

                {{-- Folders Grid or List --}}
                @if($folders->count() > 0)
                    @if($filesViewMode === 'list')
                        <div class="bg-white rounded-[12px] border border-[#E2E8F0] overflow-hidden shadow-sm">
                            <table class="w-full text-left">
                                <thead class="bg-[#F4F8F8] border-b border-[#E2E8F0] text-[#526568] font-appMono uppercase text-[10px]">
                                    <tr>
                                        <th class="p-3">Folder Name</th>
                                        <th class="p-3">Portal Visibility</th>
                                        <th class="p-3">Items</th>
                                        <th class="p-3 text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#E2E8F0]">
                                    @foreach($folders as $folder)
                                        <tr class="hover:bg-[#F4F8F8]/60">
                                            <td class="p-3 font-semibold text-[#163A3A]">
                                                <a href="{{ route('app.clients.hub', ['client' => $client->id, 'section' => 'files', 'folder' => $folder->id, 'view' => $filesViewMode]) }}" class="inline-flex items-center gap-2 hover:text-[#0F766E]">
                                                    <i class="fa-regular fa-folder text-[#0F766E] text-sm"></i> {{ $folder->name }}
                                                </a>
                                            </td>
                                            <td class="p-3">
                                                @if($folder->shared_with_client)
                                                    <span class="px-2 py-0.5 rounded bg-[#CCFBF1] text-[#0F766E] font-semibold text-[10px]">Shared with Client</span>
                                                @else
                                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-[#526568] text-[10px]">Internal Only</span>
                                                @endif
                                            </td>
                                            <td class="p-3 font-appMono text-[#526568]">{{ $folder->children_count + $folder->documents_count }}</td>
                                            <td class="p-3 text-right">
                                                <a href="{{ route('app.clients.hub', ['client' => $client->id, 'section' => 'files', 'folder' => $folder->id, 'view' => $filesViewMode]) }}" class="text-[#0F766E] font-semibold hover:underline">Open &rsaquo;</a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3.5">
                            @foreach($folders as $folder)
                                <a href="{{ route('app.clients.hub', ['client' => $client->id, 'section' => 'files', 'folder' => $folder->id, 'view' => $filesViewMode]) }}"
                                   class="relative bg-white rounded-[12px] border border-[#E2E8F0] hover:border-[#0F766E] px-4 py-5 shadow-sm transition flex flex-col items-center justify-center text-center group">
                                    <div class="absolute top-2.5 right-2.5 flex flex-col items-center gap-1 text-[10px]">
                                        @if($folder->shared_with_client)
                                            <i class="fa-solid fa-arrow-up-right-from-square text-emerald-600" title="Shared with Client Portal"></i>
                                        @endif
                                        <i class="fa-solid fa-sitemap text-[#94A3A8]" title="Folder hierarchy"></i>
                                    </div>
                                    <i class="fa-regular fa-folder text-2xl text-[#0F766E] group-hover:scale-105 transition-transform"></i>
                                    <div class="mt-2.5 font-semibold text-[#163A3A] text-xs leading-tight">{{ $folder->name }}</div>
                                    @if(($folder->children_count + $folder->documents_count) > 0)
                                        <div class="mt-1 text-[10px] text-[#94A3A8] font-appMono">{{ $folder->children_count + $folder->documents_count }} item(s)</div>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    @endif
                @endif

                {{-- Files Inside Selected Folder --}}
                @if($currentFolder)
                    <div class="bg-white rounded-[12px] border border-[#E2E8F0] overflow-hidden shadow-sm">
                        <div class="px-4 py-3 border-b border-[#E2E8F0] bg-[#F4F8F8] font-semibold text-[#163A3A] flex items-center justify-between">
                            <span>Files in "{{ $currentFolder->name }}" ({{ $folderFiles->count() }})</span>
                        </div>
                        <div class="divide-y divide-[#E2E8F0]">
                            @forelse($folderFiles as $fdoc)
                                <div class="px-4 py-3 flex flex-wrap items-center justify-between gap-2 hover:bg-[#F4F8F8]/50">
                                    <div class="min-w-0">
                                        <div class="font-semibold text-[#163A3A] truncate">
                                            <i class="fa-regular fa-file-lines text-[#0F766E] mr-1.5"></i>{{ $fdoc->title }}
                                        </div>
                                        <div class="text-[10px] text-[#526568] mt-0.5">
                                            {{ basename($fdoc->file_path) }} &middot; {{ number_format(($fdoc->file_size ?: 0) / 1024, 1) }} KB
                                            &middot; {{ $fdoc->direction === 'client_to_practice' ? 'Uploaded by Client' : 'Uploaded by Practice' }}
                                            &middot; {{ $fdoc->created_at->format('d M Y H:i') }}
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <a href="{{ route('app.clients.files.download', [$client, $fdoc]) }}" target="_blank"
                                           class="px-2.5 py-1 rounded border border-[#E2E8F0] hover:border-[#0F766E] text-[#0F766E] font-semibold">
                                            <i class="fa-solid fa-eye mr-1"></i>View / Download
                                        </a>
                                        <form method="POST" action="{{ route('app.clients.files.delete', [$client, $fdoc]) }}" onsubmit="return confirm('Delete this file?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="px-2 py-1 rounded border border-red-200 text-red-600 hover:bg-red-50"><i class="fa-regular fa-trash-can"></i></button>
                                        </form>
                                    </div>
                                </div>
                            @empty
                                <p class="p-6 text-center text-[#94A3A8]">No files in this folder yet. Upload one above.</p>
                            @endforelse
                        </div>
                    </div>
                @endif
            </div>

            {{-- SECTION: Signing Requests & Proposals / LoE / LoD & Clearance --}}
            <div x-show="section === 'signing-requests' || section === 'proposals' || section === 'clearance-letters'" class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-4 text-xs" style="display: none;">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-bold text-[#163A3A]" x-text="section === 'signing-requests' ? 'Signing Requests' : (section === 'clearance-letters' ? 'Professional Clearance & Disengagement Letters' : 'Proposals, LoE & LoD')"></h2>
                    <a href="{{ route('app.proposals.index') }}" class="px-3.5 py-1.5 rounded-[8px] bg-[#0F766E] text-white font-semibold">Open Proposals &amp; Letters</a>
                </div>
                <div class="divide-y divide-[#E2E8F0]">
                    @forelse($client->engagementLetters as $l)
                        <div class="py-3 flex justify-between items-center">
                            <div>
                                <div class="font-semibold text-[#163A3A]">{{ $l->title }}</div>
                                <div class="font-appMono text-[#526568]">{{ $l->reference }} &middot; {{ ucfirst(str_replace('_', ' ', $l->type)) }} &middot; {{ strtoupper($l->status) }}</div>
                            </div>
                            <div class="flex items-center gap-3">
                                <a href="{{ route('app.letters.pdf', $l) }}" target="_blank" class="px-2.5 py-1 rounded border border-[#E2E8F0] hover:border-[#0F766E] text-[#163A3A] font-semibold">
                                    <i class="fa-regular fa-file-pdf text-red-600 mr-1"></i>PDF
                                </a>
                                <a href="{{ route('public.sign.show', $l->signing_token) }}" target="_blank" class="font-semibold text-[#0F766E] hover:underline">Open E-Sign Link &rsaquo;</a>
                            </div>
                        </div>
                    @empty
                        <p class="py-3 text-[#94A3A8]">No letters or signing requests yet.</p>
                    @endforelse
                </div>
            </div>

            {{-- SECTION: Form Requests & Prospect Form --}}
            <div x-show="section === 'form-requests' || section === 'prospect-form'" class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-3 text-xs" style="display: none;">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-bold text-[#163A3A]" x-text="section === 'prospect-form' ? 'Prospect Form' : 'Form Requests'"></h2>
                    <a href="{{ route('app.portal.index') }}" class="px-3.5 py-1.5 rounded-[8px] bg-[#0F766E] text-white font-semibold">Manage Forms &amp; Portal</a>
                </div>
                <p class="text-[#526568]">Send client onboarding questionnaires and custom forms directly via the Businevo Client Portal.</p>
            </div>
        </div>

        {{-- Bottom Sticky Footer inside Client Hub Overview --}}
        <div x-show="section === 'overview'" class="sticky bottom-0 z-20 bg-white border-t border-[#E2E8F0] px-6 py-3 flex items-center justify-between text-xs">
            <div class="text-[#64748B]">
                @if($client->ch_last_synced_at)
                    Companies House synced {{ $client->ch_last_synced_at->diffForHumans() }}
                @endif
            </div>
            <div class="flex items-center gap-2">
                @if($client->contact_email)
                    <form method="POST" action="{{ route('app.clients.portal-invite', $client) }}" class="inline">
                        @csrf
                        <button type="submit" class="px-3.5 py-1.5 rounded-[8px] border border-[#172B4D] text-[#172B4D] hover:bg-[#F7F9FC] font-semibold transition-colors inline-flex items-center gap-1.5">
                            <i class="fa-regular fa-paper-plane"></i> {{ $client->portalUser ? 'Resend Portal Login' : 'Send Portal Login' }}
                        </button>
                    </form>
                @endif
                <a href="{{ route('public.portal.qr', $client->portal_qr_token) }}" target="_blank" class="px-3.5 py-1.5 rounded-[8px] border border-[#0F8B8D] text-[#0F8B8D] hover:bg-[#0F8B8D]/5 font-semibold transition-colors">
                    Open Client Portal
                </a>
                <button type="button" x-show="!editingOverview" @click="editingOverview = true" class="px-4 py-1.5 rounded-[8px] bg-[#0F8B8D] hover:bg-[#0c7476] text-white font-semibold inline-flex items-center gap-1.5 transition-colors">
                    <i class="fa-regular fa-pen-to-square"></i> Edit Client Details
                </button>
            </div>
        </div>
    </div>
</div>
@endsection
