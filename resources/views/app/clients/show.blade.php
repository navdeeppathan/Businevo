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
    $clientServices = collect($client->services_pricing ?? [])->filter(fn ($s) => ($s['state'] ?? 'off') !== 'off');
    $annualServices = $clientServices->filter(fn ($s) => ($s['period'] ?? 'annually') === 'annually');
    $quarterlyServices = $clientServices->filter(fn ($s) => ($s['period'] ?? '') === 'quarterly');
    $monthlyServices = $clientServices->filter(fn ($s) => ($s['period'] ?? '') === 'monthly');

    $annualFeesSum = $annualServices->sum(fn ($s) => (float) ($s['fee'] ?? 0));
    $quarterlyFeesSum = $quarterlyServices->sum(fn ($s) => (float) ($s['fee'] ?? 0));
    $monthlyFeesSum = $monthlyServices->sum(fn ($s) => (float) ($s['fee'] ?? 0));
    $computedAnnualTotal = $annualFeesSum + ($quarterlyFeesSum * 4) + ($monthlyFeesSum * 12);
    $totalAnnualDisplay = (float) $client->total_annual_fee > 0 ? (float) $client->total_annual_fee : $computedAnnualTotal;

    $clientCatchups = collect($client->catchup_fees ?? []);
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
    hubStep: 10,
    steps: [
        'General info', 'Contact info', 'Related individuals & contacts', 'Related businesses',
        'Services & pricing', 'Service details', 'Catch-up fees', 'External systems', 'Terms', 'Summary'
    ],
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

            {{-- SECTION: Client info (10-Step Stepper + 3-Column Summary) --}}
            <div x-show="section === 'overview'" class="space-y-5">
                {{-- 10-Step Horizontal Stepper Bar --}}
                <div class="bg-white rounded-[12px] border border-[#E2E8F0] px-4 py-4 shadow-sm overflow-x-auto">
                    <div class="flex items-start justify-between min-w-[820px] gap-1">
                        <template x-for="(label, idx) in steps" :key="idx">
                            <div class="flex-1 flex items-center">
                                <button type="button" @click="hubStep = idx + 1" class="flex flex-col items-center text-center w-full group">
                                    <span :class="hubStep === (idx + 1)
                                            ? 'bg-[#0F766E] text-white border-[#0F766E] ring-4 ring-[#CCFBF1]'
                                            : (hubStep > (idx + 1) ? 'bg-[#CCFBF1]/60 text-[#0F766E] border-[#0F766E]' : 'bg-white text-[#94A3A8] border-[#E2E8F0] group-hover:border-[#0F766E]')"
                                          class="w-7 h-7 rounded-full border-2 text-xs font-semibold flex items-center justify-center transition-all"
                                          x-text="idx + 1"></span>
                                    <span :class="hubStep === (idx + 1) ? 'text-[#163A3A] font-semibold' : 'text-[#94A3A8] group-hover:text-[#526568]'"
                                          class="mt-1.5 text-[11px] leading-tight px-1" x-text="label"></span>
                                </button>
                                <div x-show="idx < steps.length - 1" class="h-[1px] flex-1 bg-[#E2E8F0] -mt-5"></div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- STEP 10: 3-Column Overview Summary (Exact Hub Overview Layout) --}}
                <div x-show="hubStep === 10" class="grid xl:grid-cols-12 gap-4 items-start text-xs">
                    {{-- Left Column: General info Table Card --}}
                    <div class="xl:col-span-5 bg-white rounded-[12px] border border-[#E2E8F0] p-5 shadow-sm">
                        <div class="flex items-center justify-between mb-3">
                            <h3 class="text-[15px] font-bold text-[#163A3A]">General info</h3>
                            <button type="button" @click="hubStep = 1" class="text-[11px] font-semibold text-[#0F766E] hover:text-[#0D9488] inline-flex items-center gap-1">
                                <i class="fa-regular fa-pen-to-square"></i> Edit
                            </button>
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
                                <button type="button" @click="hubStep = 5" class="text-[11px] font-semibold text-[#0F766E] hover:underline">Manage</button>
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

                        {{-- Catch-up fees accordion --}}
                        <div class="bg-white rounded-[12px] border border-[#E2E8F0] shadow-sm">
                            <button type="button" @click="openCatchup = !openCatchup" class="w-full px-5 py-4 flex items-center justify-between text-[14px] font-bold text-[#163A3A]">
                                <span>Catch-up fees</span>
                                <i class="fa-solid text-xs text-[#526568]" :class="openCatchup ? 'fa-chevron-down' : 'fa-chevron-right'"></i>
                            </button>
                            <div x-show="openCatchup" class="px-5 pb-4 border-t border-[#E2E8F0] pt-3 space-y-1.5 text-[12px] text-[#526568]" style="display: none;">
                                @forelse($clientCatchups as $cu)
                                    <div class="flex justify-between"><span>{{ $cu['label'] ?? ($cu['service'] ?? 'Catch-up') }}</span><span class="font-appMono">&pound;{{ number_format((float)($cu['amount'] ?? 0), 2) }}</span></div>
                                @empty
                                    <div class="text-[#94A3A8]">No catch-up fees recorded.</div>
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

                {{-- STEPS 1–9: Interactive Hub Edit Views --}}
                <div x-show="hubStep < 10" class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-5 text-xs" style="display: none;">
                    <div class="flex items-center justify-between border-b border-[#E2E8F0] pb-3">
                        <div>
                            <h3 class="text-base font-bold text-[#163A3A]" x-text="hubStep + '. ' + steps[hubStep - 1]"></h3>
                            <p class="text-[#526568]">Update client details for {{ $client->company_name }}.</p>
                        </div>
                        <button type="button" @click="hubStep = 10" class="px-3.5 py-1.5 rounded-[8px] border border-[#E2E8F0] text-[#526568] hover:text-[#0F766E] font-semibold">
                            Back to Summary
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

                        {{-- Services Overview Table when step 5 or 6 --}}
                        <div x-show="hubStep === 5 || hubStep === 6" class="pt-4 border-t border-[#E2E8F0] space-y-2" style="display: none;">
                            <div class="font-bold text-[#163A3A]">Configured Services ({{ $clientServices->count() }})</div>
                            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                                @forelse($clientServices as $svc)
                                    <div class="p-3 rounded-[8px] border border-[#E2E8F0] bg-[#F4F8F8]">
                                        <div class="font-semibold text-[#163A3A]">{{ $svc['name'] ?? 'Service' }}</div>
                                        <div class="text-[11px] text-[#0F766E] font-appMono mt-0.5">&pound;{{ number_format((float)($svc['fee'] ?? 0), 0) }} ({{ $svc['period'] ?? 'annually' }})</div>
                                        <div class="text-[11px] text-[#526568]">Due: {{ $svc['nextDue'] ?? '—' }}</div>
                                    </div>
                                @empty
                                    <div class="text-[#94A3A8]">No active services configured on this client yet.</div>
                                @endforelse
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-3 pt-2">
                            <button type="button" @click="hubStep = 10" class="px-4 py-2 rounded-[8px] border border-[#E2E8F0] text-[#526568] font-semibold">Cancel</button>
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
                    <button type="button" @click="section = 'overview'; hubStep = 1" class="px-3.5 py-1.5 rounded-[8px] border border-[#0F766E] text-[#0F766E] font-semibold">Update in General Info</button>
                </div>
            </div>

            {{-- SECTION: Files --}}
            <div x-show="section === 'files'" class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-4 text-xs" style="display: none;">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-bold text-[#163A3A]">Client Files &amp; Portal Documents</h2>
                    <a href="{{ route('public.portal.qr', $client->portal_qr_token) }}" target="_blank" class="px-3.5 py-1.5 rounded-[8px] bg-[#0F766E] text-white font-semibold">Open Client Portal / QR Link</a>
                </div>
                <form method="POST" action="{{ route('app.portal.upload') }}" enctype="multipart/form-data" class="grid sm:grid-cols-4 gap-3 items-end pb-4 border-b border-[#E2E8F0]">
                    @csrf
                    <input type="hidden" name="client_id" value="{{ $client->id }}">
                    <input type="text" name="title" required placeholder="Document Title" class="px-3 py-2 rounded border border-[#E2E8F0]">
                    <input type="file" name="file" required class="sm:col-span-2 text-xs text-[#526568]">
                    <button type="submit" class="px-4 py-2 rounded-[8px] bg-[#0F766E] text-white font-semibold">Upload File</button>
                </form>
                <div class="divide-y divide-[#E2E8F0]">
                    @forelse($client->portalDocuments as $doc)
                        <div class="py-3 flex justify-between items-center">
                            <span class="font-semibold text-[#163A3A]">{{ $doc->title }}</span>
                            <span class="font-appMono text-[#0F766E]">{{ $doc->signed_at ? 'Signed' : ($doc->requires_signature ? 'Awaiting signature' : 'Shared') }}</span>
                        </div>
                    @empty
                        <p class="py-3 text-[#94A3A8]">No portal files uploaded yet.</p>
                    @endforelse
                </div>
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
                            <a href="{{ route('public.sign.show', $l->signing_token) }}" target="_blank" class="font-semibold text-[#0F766E] hover:underline">Open E-Sign Link &rsaquo;</a>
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
            <div>
                <button type="button" x-show="hubStep > 1" @click="hubStep--" class="px-4 py-1.5 rounded-[8px] border border-[#E2E8F0] text-[#526568] hover:border-[#0F766E] hover:text-[#0F766E] font-medium inline-flex items-center gap-1.5 transition-colors">
                    <i class="fa-solid fa-chevron-left text-[10px]"></i>
                    <span>Back: <span x-text="steps[hubStep - 2] || ''"></span></span>
                </button>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('public.portal.qr', $client->portal_qr_token) }}" target="_blank" class="px-3.5 py-1.5 rounded-[8px] border border-[#0F766E] text-[#0F766E] hover:bg-[#CCFBF1]/40 font-semibold transition-colors">
                    Open Client Portal
                </a>
                <button type="button" x-show="hubStep < 10" @click="hubStep++" class="px-4 py-1.5 rounded-[8px] bg-[#0F766E] hover:bg-[#0D9488] text-white font-semibold inline-flex items-center gap-1.5 transition-colors" style="display: none;">
                    <span>Next: <span x-text="steps[hubStep] || ''"></span></span>
                    <i class="fa-solid fa-chevron-right text-[10px]"></i>
                </button>
            </div>
        </div>
    </div>
</div>
@endsection
