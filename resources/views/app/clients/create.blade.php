@extends('layouts.app')

@section('page_header_left')
    <a href="{{ route('app.clients.index') }}" class="inline-flex items-center gap-2 text-[15px] font-semibold text-[#163A3A] hover:text-[#0F766E]">
        <span>&larr;</span>
        <span>New client</span>
    </a>
@endsection

@section('main_padding', 'p-0')

@section('content')
@php
    $currentUser = auth()->user();
    $userInitials = collect(explode(' ', $currentUser->name))->map(fn ($p) => strtoupper(substr($p, 0, 1)))->take(2)->implode('');
@endphp
<div x-data="clientWizard('{{ addslashes($clientType) }}', '{{ addslashes($currentUser->name) }}', '{{ $userInitials }}')" class="min-h-[calc(100vh-3.5rem)] flex flex-col justify-between">
    <form method="POST" action="{{ route('app.clients.store') }}" class="flex-1 flex flex-col justify-between">
        @csrf
        <input type="hidden" name="business_type" :value="clientType">
        <input type="hidden" name="client_subtype" :value="subtype">
        <input type="hidden" name="status" :value="status">
        <input type="hidden" name="e_reminders" :value="eReminders ? 1 : 0">
        <input type="hidden" name="ard_month" :value="ardMonth">
        <input type="hidden" name="ard_day" :value="ardDay">
        <input type="hidden" name="cs01_month" :value="cs01Month">
        <input type="hidden" name="cs01_day" :value="cs01Day">
        <input type="hidden" name="addresses_json" :value="JSON.stringify(addresses)">
        <input type="hidden" name="individuals_json" :value="JSON.stringify(individuals)">
        <input type="hidden" name="businesses_json" :value="JSON.stringify(businesses)">
        <input type="hidden" name="services_json" :value="JSON.stringify(servicesState.filter(s => s.state !== 'off'))">
        <input type="hidden" name="catchup_json" :value="JSON.stringify(catchups)">
        <input type="hidden" name="external_json" :value="JSON.stringify(externalSystems)">
        <input type="hidden" name="terms_json" :value="JSON.stringify(terms)">
        <input type="hidden" name="total_annual_fee" :value="totalAnnualFee()">
        <input type="hidden" name="terms_accepted" value="1">
        <template x-for="sc in sicCodes" :key="sc">
            <input type="hidden" name="sic_codes[]" :value="sc">
        </template>

        <div class="p-6 space-y-6 pb-24">
            {{-- Top 10-Step Stepper Card (Exact Match with Connector Lines & Active Ring) --}}
            <div class="bg-white rounded-[12px] border border-[#E2E8F0] px-6 py-4 shadow-sm overflow-x-auto">
                <div class="flex items-start min-w-[920px]">
                    <template x-for="(label, idx) in steps" :key="idx">
                        <div class="flex-1 flex flex-col items-center">
                            <div class="w-full flex items-center">
                                {{-- Left Connector --}}
                                <div class="flex-1 h-[1.5px] mr-2 transition-colors"
                                     :class="idx === 0 ? 'bg-transparent' : (step > idx ? 'bg-[#0F766E]' : 'bg-[#E2E8F0]/70')"></div>

                                {{-- Step Circle --}}
                                <button type="button" @click="step = idx + 1"
                                        class="w-7 h-7 rounded-full border-[1.5px] flex items-center justify-center text-[11px] font-semibold transition shrink-0 focus:outline-none"
                                        :class="step === idx + 1
                                            ? 'bg-[#0F766E] border-[#0F766E] text-white ring-4 ring-[#CCFBF1]/90'
                                            : (step > idx + 1 ? 'border-[#0F766E] text-[#0F766E] bg-white' : 'border-[#E2E8F0] text-[#526568] bg-white hover:border-[#0F766E]')">
                                    <i x-show="step > idx + 1" class="fa-solid fa-check text-[10px]"></i>
                                    <span x-show="step <= idx + 1" x-text="idx + 1"></span>
                                </button>

                                {{-- Right Connector --}}
                                <div class="flex-1 h-[1.5px] ml-2 transition-colors"
                                     :class="idx === steps.length - 1 ? 'bg-transparent' : (step > idx + 1 ? 'bg-[#0F766E]' : 'bg-[#E2E8F0]/70')"></div>
                            </div>

                            <button type="button" @click="step = idx + 1"
                                    class="mt-2 px-1.5 text-[11px] leading-[1.3] text-center focus:outline-none"
                                    :class="step === idx + 1 ? 'font-semibold text-[#163A3A]' : 'font-normal text-[#526568] hover:text-[#163A3A]'"
                                    x-text="label"></button>
                        </div>
                    </template>
                </div>
            </div>

            <div class="max-w-5xl mx-auto space-y-5">
                <div class="space-y-1">
                    <div class="text-[11px] font-appMono uppercase text-[#94A3A8] font-semibold" x-text="'STEP ' + step + ' OF 10'"></div>
                    <h2 class="text-2xl font-bold text-[#163A3A]" x-text="steps[step - 1]"></h2>
                    <p class="text-xs text-[#526568]" x-text="stepDescriptions[step - 1]"></p>
                </div>

                {{-- STEP 1: General info --}}
                <div x-show="step === 1" class="space-y-4 text-xs">
                    <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 space-y-4">
                        <h3 class="font-bold text-sm text-[#163A3A]">Client type and status</h3>
                        <div class="grid sm:grid-cols-3 gap-3 items-center">
                            <span class="font-medium text-[#526568]">Client ID</span>
                            <span class="sm:col-span-2 text-[#526568]">Assigned automatically when you save</span>
                        </div>
                        <div class="grid sm:grid-cols-3 gap-3 items-center">
                            <span class="font-medium text-[#526568]">Client type</span>
                            <span class="sm:col-span-2 font-semibold text-[#163A3A]" x-text="clientType"></span>
                        </div>
                        <div class="grid sm:grid-cols-3 gap-3 items-center">
                            <span class="font-medium text-[#526568]">Client subtype</span>
                            <div class="sm:col-span-2 inline-flex rounded-[6px] border border-[#E2E8F0] overflow-hidden w-fit">
                                <button type="button" @click="subtype = 'Limited by Shares'" :class="subtype === 'Limited by Shares' ? 'bg-[#0F766E] text-white' : 'bg-white text-[#0F766E]'" class="px-3 py-1.5 font-medium">Limited by Shares</button>
                                <button type="button" @click="subtype = 'Limited by Guarantee'" :class="subtype === 'Limited by Guarantee' ? 'bg-[#0F766E] text-white' : 'bg-white text-[#0F766E]'" class="px-3 py-1.5 font-medium border-l border-[#E2E8F0]">Limited by Guarantee</button>
                            </div>
                        </div>
                        <div class="grid sm:grid-cols-3 gap-3 items-center">
                            <span class="font-medium text-[#526568]">Status</span>
                            <div class="sm:col-span-2 inline-flex rounded-[6px] border border-[#E2E8F0] overflow-hidden w-fit">
                                <button type="button" @click="status = 'prospect'" :class="status === 'prospect' ? 'bg-[#0F766E] text-white' : 'bg-white text-[#526568]'" class="px-3 py-1.5 font-medium"><i class="fa-solid fa-hourglass-half mr-1"></i> Prospect</button>
                                <button type="button" @click="status = 'active'" :class="status === 'active' ? 'bg-[#0F766E] text-white' : 'bg-white text-[#526568]'" class="px-3 py-1.5 font-medium border-l border-[#E2E8F0]"><i class="fa-regular fa-user mr-1"></i> Active</button>
                                <button type="button" @click="status = 'archived'" :class="status === 'archived' ? 'bg-[#0F766E] text-white' : 'bg-white text-[#526568]'" class="px-3 py-1.5 font-medium border-l border-[#E2E8F0]"><i class="fa-solid fa-box-archive mr-1"></i> Archived</button>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 space-y-3">
                        <h3 class="font-bold text-sm text-[#163A3A]">Import details</h3>
                        <p class="text-[#526568]">Fill in this client's details from Companies House or a connected system.</p>
                        <div class="text-[#526568] font-medium">Companies House:</div>
                        <button type="button" @click="openChModal()" class="px-3.5 py-2 rounded-[6px] border border-[#0F766E] text-[#0F766E] hover:bg-[#CCFBF1]/50 font-semibold inline-flex items-center gap-1.5">
                            <i class="fa-solid fa-landmark"></i> Import from Companies House
                        </button>
                    </div>

                    <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 space-y-3">
                        <h3 class="font-bold text-sm text-[#163A3A]">Name</h3>
                        <div class="grid sm:grid-cols-3 gap-3 items-center">
                            <label class="font-medium text-[#526568]">Name *</label>
                            <input type="text" name="company_name" x-model="companyName" required placeholder="e.g. Acme Consulting Ltd" class="sm:col-span-2 px-3 py-2 rounded-[6px] border border-[#E2E8F0]">
                        </div>
                        <div x-show="isDuplicateName()" class="p-3 rounded-[8px] bg-amber-50 border border-amber-300 text-amber-800 text-xs flex items-center gap-2" style="display: none;">
                            <i class="fa-solid fa-triangle-exclamation"></i>
                            <span>There is already a client with this name in your practice.</span>
                        </div>
                    </div>

                    <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 space-y-4">
                        <h3 class="font-bold text-sm text-[#163A3A]">Company details</h3>
                        <div class="grid sm:grid-cols-3 gap-3 items-center">
                            <label class="font-medium text-[#526568]">Company number</label>
                            <input type="text" name="company_number" x-model="companyNumber" class="sm:col-span-2 px-3 py-2 rounded-[6px] border border-[#E2E8F0]">
                        </div>
                        <div class="grid sm:grid-cols-3 gap-3 items-center">
                            <label class="font-medium text-[#526568]">Companies House authentication code</label>
                            <input type="text" name="auth_code" x-model="authCode" class="sm:col-span-2 px-3 py-2 rounded-[6px] border border-[#E2E8F0]">
                        </div>
                        <div class="grid sm:grid-cols-3 gap-3 items-center">
                            <span class="font-medium text-[#526568]">E-reminders</span>
                            <div class="sm:col-span-2 inline-flex rounded-[6px] border border-[#E2E8F0] overflow-hidden w-fit">
                                <button type="button" @click="eReminders = true" :class="eReminders ? 'bg-[#0F766E] text-white' : 'bg-white text-[#526568]'" class="px-3 py-1.5 font-medium"><i class="fa-solid fa-check mr-1"></i> Subscribed</button>
                                <button type="button" @click="eReminders = false" :class="!eReminders ? 'bg-[#0F766E] text-white' : 'bg-white text-[#526568]'" class="px-3 py-1.5 font-medium border-l border-[#E2E8F0]"><i class="fa-solid fa-xmark mr-1"></i> Not subscribed</button>
                            </div>
                        </div>
                        <div class="grid sm:grid-cols-3 gap-3 items-start">
                            <label class="font-medium text-[#526568] pt-2">Nature of business (SIC codes)</label>
                            <div class="sm:col-span-2 space-y-2 relative">
                                <div class="flex gap-2 items-center">
                                    {{-- Searchable SIC Dropdown Trigger --}}
                                    <div class="relative flex-1">
                                        <button type="button" @click="sicDropdownOpen = !sicDropdownOpen"
                                                class="w-full px-3 py-2 rounded-[6px] border border-[#0F766E]/60 bg-white text-left flex items-center justify-between gap-2 text-[#526568]">
                                            <span class="truncate" x-text="selectedSic || '(none selected)'"></span>
                                            <i class="fa-solid fa-chevron-down text-[#526568] text-[10px]"></i>
                                        </button>

                                        {{-- Floating Searchable SIC Popover (Matches Screenshot) --}}
                                        <div x-show="sicDropdownOpen" @click.outside="sicDropdownOpen = false"
                                             class="absolute left-0 right-0 bottom-full mb-1 bg-white rounded-[8px] border border-[#E2E8F0] shadow-2xl z-50 overflow-hidden" style="display: none;">
                                            <div class="p-2 border-b border-[#E2E8F0] flex items-center gap-1.5">
                                                <input type="text" x-model="sicSearch" placeholder="Search values"
                                                       class="flex-1 px-2.5 py-1.5 rounded-[4px] border border-[#E2E8F0] text-xs focus:outline-none focus:border-[#0F766E]">
                                                <button type="button" @click="sicSearch = ''" title="Clear search"
                                                        class="px-2.5 py-1.5 rounded-[4px] border border-[#E2E8F0] text-[#526568] hover:bg-[#E2E8F0]/50 text-xs">
                                                    <i class="fa-solid fa-delete-left"></i>
                                                </button>
                                            </div>
                                            <div class="max-h-64 overflow-y-auto divide-y divide-[#E2E8F0]">
                                                <template x-for="code in filteredSicCodes()" :key="code">
                                                    <button type="button" @click="selectedSic = code; sicDropdownOpen = false"
                                                            class="w-full text-left px-3.5 py-2 text-xs text-[#526568] hover:bg-[#CCFBF1]/50 hover:text-[#163A3A] transition"
                                                            x-text="code"></button>
                                                </template>
                                                <div x-show="filteredSicCodes().length === 0" class="px-3.5 py-4 text-center text-[#94A3A8] text-xs">
                                                    No matching SIC codes found.
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <button type="button" @click="if(selectedSic && !sicCodes.includes(selectedSic)){ sicCodes.push(selectedSic); selectedSic = ''; }"
                                            class="px-3 py-2 rounded-[6px] border border-[#0F766E] text-[#0F766E] hover:bg-[#CCFBF1]/50 font-semibold shrink-0">
                                        + confirm &amp; add
                                    </button>
                                </div>

                                <div class="text-[#94A3A8]" x-show="sicCodes.length === 0">(no codes specified)</div>
                                <ul class="space-y-1.5 pt-1" x-show="sicCodes.length > 0">
                                    <template x-for="(sc, i) in sicCodes" :key="sc">
                                        <li class="flex items-center gap-2 text-xs text-[#163A3A]">
                                            <span class="text-[#526568]">&bull;</span>
                                            <button type="button" @click="sicCodes.splice(i, 1)" title="Remove SIC code"
                                                    class="text-red-500 hover:text-red-700 inline-flex items-center">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                            <span x-text="sc"></span>
                                        </li>
                                    </template>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 space-y-4">
                        <h3 class="font-bold text-sm text-[#163A3A]">Dates</h3>
                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[#526568] mb-1">Engage date</label>
                                <input type="date" name="engage_date" x-model="engageDate" class="w-full px-3 py-2 rounded-[6px] border border-[#E2E8F0]">
                            </div>
                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <label class="text-[#526568]">Date of incorporation</label>
                                    <label class="inline-flex items-center gap-1 text-[11px]"><input type="checkbox" checked class="accent-[#0F766E]"> Record</label>
                                </div>
                                <input type="date" name="incorporation_date" x-model="incorporationDate" class="w-full px-3 py-2 rounded-[6px] border border-[#E2E8F0]">
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 space-y-4">
                        <h3 class="font-bold text-sm text-[#163A3A]">Additional info</h3>
                        <div class="grid sm:grid-cols-3 gap-3 items-start">
                            <label class="font-medium text-[#526568] pt-2">Marketing source:</label>
                            <div class="sm:col-span-2">
                                <select name="marketing_source" x-model="marketingSource" class="w-full px-3 py-2 rounded-[6px] border border-[#E2E8F0] bg-white">
                                    <option>default: not set</option>
                                    <option>Referral</option>
                                    <option>Website</option>
                                    <option>LinkedIn</option>
                                </select>
                                <div class="text-[11px] text-[#94A3A8] mt-1"><i class="fa-solid fa-circle-info mr-1"></i> How the client found us</div>
                            </div>
                        </div>
                        <div class="grid sm:grid-cols-3 gap-3 items-start">
                            <label class="font-medium text-[#526568] pt-2">Trade:</label>
                            <div class="sm:col-span-2">
                                <select name="trade" x-model="trade" class="w-full px-3 py-2 rounded-[6px] border border-[#E2E8F0] bg-white">
                                    <option>default: TBC</option>
                                    <option>Technology</option>
                                    <option>Hospitality</option>
                                    <option>Construction</option>
                                    <option>Logistics</option>
                                </select>
                                <div class="text-[11px] text-[#94A3A8] mt-1"><i class="fa-solid fa-circle-info mr-1"></i> What industry is the client in?</div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- STEP 2: Contact info --}}
                <div x-show="step === 2" class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 space-y-4 text-xs" style="display: none;">
                    <div class="flex items-center justify-between">
                        <h3 class="font-bold text-base text-[#163A3A]">Addresses</h3>
                        <button type="button" @click="addAddress()" class="px-3 py-1.5 rounded-[6px] border border-[#0F766E] text-[#0F766E] font-semibold">+ New Address</button>
                    </div>
                    <table class="w-full text-left border-t border-[#E2E8F0]">
                        <thead class="text-[#526568] border-b border-[#E2E8F0]">
                            <tr><th class="py-2">Default</th><th class="py-2">Address Type</th><th class="py-2">Address Details</th><th class="py-2 text-right">Actions</th></tr>
                        </thead>
                        <tbody>
                            <template x-if="addresses.length === 0">
                                <tr><td colspan="4" class="py-8 text-center text-[#94A3A8]">No addresses have been added yet.</td></tr>
                            </template>
                            <template x-for="(addr, idx) in addresses" :key="idx">
                                <tr class="border-b border-[#E2E8F0]">
                                    <td class="py-2"><input type="radio" name="def_addr" :checked="idx === 0"></td>
                                    <td class="py-2"><input type="text" x-model="addr.type" class="px-2 py-1 border rounded w-36"></td>
                                    <td class="py-2"><input type="text" x-model="addr.details" class="px-2 py-1 border rounded w-full"></td>
                                    <td class="py-2 text-right"><button type="button" @click="addresses.splice(idx, 1)" class="text-red-600">Remove</button></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                {{-- STEP 3: Related individuals & contacts --}}
                <div x-show="step === 3" class="space-y-4 text-xs" style="display: none;">
                    <div class="p-3.5 rounded-[8px] bg-[#CCFBF1]/50 border border-[#14B8A6]/40 text-[#0F766E]">
                        <i class="fa-solid fa-circle-info mr-1.5"></i> All related Individuals have access to this Business' Client Portal.
                    </div>
                    <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 space-y-4">
                        <div class="flex items-center justify-between">
                            <h3 class="font-bold text-base text-[#163A3A]">Currently related individuals</h3>
                            <button type="button" @click="addIndividual()" class="px-3 py-1.5 rounded-[6px] border border-[#0F766E] text-[#0F766E] font-semibold">+ Add</button>
                        </div>
                        <template x-if="individuals.length === 0">
                            <p class="py-6 text-center text-[#94A3A8] border-t border-[#E2E8F0]">No related individuals have been added yet.</p>
                        </template>
                        <template x-for="(ind, idx) in individuals" :key="idx">
                            <div class="grid sm:grid-cols-4 gap-2 p-3 rounded border border-[#E2E8F0]">
                                <input type="text" x-model="ind.name" placeholder="Full Name" class="px-2.5 py-1.5 border rounded">
                                <input type="text" x-model="ind.role" placeholder="Role (Director)" class="px-2.5 py-1.5 border rounded">
                                <input type="email" x-model="ind.email" placeholder="Email" class="px-2.5 py-1.5 border rounded">
                                <div class="flex gap-2">
                                    <input type="text" x-model="ind.phone" placeholder="Mobile" class="px-2.5 py-1.5 border rounded flex-1">
                                    <button type="button" @click="individuals.splice(idx, 1)" class="text-red-600 px-2">&times;</button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- STEP 4: Related businesses --}}
                <div x-show="step === 4" class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 space-y-4 text-xs" style="display: none;">
                    <div class="flex items-center justify-between">
                        <h3 class="font-bold text-base text-[#163A3A]">Currently related businesses</h3>
                        <button type="button" @click="businesses.push({ name: 'Group Holding Ltd', relation: 'Parent' })" class="px-3 py-1.5 rounded-[6px] border border-[#0F766E] text-[#0F766E] font-semibold">+ Add</button>
                    </div>
                    <template x-if="businesses.length === 0">
                        <p class="py-6 text-center text-[#94A3A8] border-t border-[#E2E8F0]">No related businesses have been added yet.</p>
                    </template>
                    <template x-for="(biz, idx) in businesses" :key="idx">
                        <div class="grid sm:grid-cols-3 gap-2 p-3 rounded border border-[#E2E8F0]">
                            <input type="text" x-model="biz.name" placeholder="Business Name" class="px-2.5 py-1.5 border rounded">
                            <input type="text" x-model="biz.relation" placeholder="Relationship" class="px-2.5 py-1.5 border rounded">
                            <button type="button" @click="businesses.splice(idx, 1)" class="text-red-600 text-right">Remove</button>
                        </div>
                    </template>
                </div>

                {{-- STEP 5: Services & pricing (Screenshots 1–4) --}}
                <div x-show="step === 5" class="space-y-4 text-xs" style="display: none;">
                    <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 space-y-3">
                        <h3 class="font-bold text-sm text-[#163A3A]">Fees by period</h3>
                        <div class="p-6 rounded-[10px] border border-dashed border-[#E2E8F0] text-center">
                            <template x-if="totalAnnualFee() === 0">
                                <div class="text-[#94A3A8]">
                                    <div class="font-semibold text-[#526568]">No fees yet</div>
                                    <div class="mt-1">Enable a service below and set its fee to see totals by period.</div>
                                </div>
                            </template>
                            <template x-if="totalAnnualFee() > 0">
                                <div class="grid grid-cols-3 gap-4 text-center">
                                    <div><div class="text-[#526568]">Monthly</div><div class="text-lg font-bold text-[#163A3A]">&pound;<span x-text="(totalAnnualFee() / 12).toFixed(2)"></span></div></div>
                                    <div><div class="text-[#526568]">Quarterly</div><div class="text-lg font-bold text-[#163A3A]">&pound;<span x-text="(totalAnnualFee() / 4).toFixed(2)"></span></div></div>
                                    <div><div class="text-[#526568]">Annual Total</div><div class="text-lg font-bold text-[#0F766E]">&pound;<span x-text="totalAnnualFee().toLocaleString()"></span></div></div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 space-y-5">
                        <div class="text-center space-y-2">
                            <div class="text-sm font-semibold text-[#163A3A]">Total annual fees: &pound;<span x-text="totalAnnualFee().toLocaleString()"></span></div>
                            <button type="button" @click="roundFees()" class="px-4 py-1.5 rounded-[6px] border border-[#0F766E] text-[#0F766E] font-medium">
                                &uarr; Round each service fee up to nearest integer
                            </button>
                        </div>

                        <div class="space-y-3">
                            <template x-for="svc in servicesState" :key="svc.name">
                                <div class="rounded-[10px] border transition" :class="svc.state !== 'off' ? 'border-[#E2E8F0] p-4 bg-white shadow-sm' : 'border-transparent py-1.5'">
                                    <div class="flex flex-wrap items-center justify-between gap-3">
                                        <div class="flex items-center gap-4">
                                            {{-- Exact 3-state [play | pause | stop] control --}}
                                            <div class="inline-flex rounded-[6px] border overflow-hidden" :class="svc.state === 'off' ? 'border-red-500' : 'border-[#0F766E]'">
                                                <button type="button" @click="svc.state = 'active'" :class="svc.state === 'active' ? 'bg-[#0F766E] text-white' : 'bg-white text-red-500'" class="px-2 py-1" title="Active"><i class="fa-solid fa-play text-[10px]"></i></button>
                                                <button type="button" @click="svc.state = 'paused'" :class="svc.state === 'paused' ? 'bg-amber-500 text-white' : 'bg-white text-red-500'" class="px-2 py-1 border-l" title="Paused"><i class="fa-solid fa-pause text-[10px]"></i></button>
                                                <button type="button" @click="svc.state = 'off'" :class="svc.state === 'off' ? 'bg-red-600 text-white' : 'bg-white text-[#94A3A8]'" class="px-2 py-1 border-l" title="Disabled"><i class="fa-solid fa-stop text-[10px]"></i></button>
                                            </div>
                                            <span class="font-semibold text-sm text-[#163A3A]" x-text="svc.name"></span>
                                        </div>

                                        {{-- Expanded Fee Controls when Active / Paused (Images 3 & 4) --}}
                                        <div x-show="svc.state !== 'off'" class="flex flex-wrap items-center gap-4">
                                            <div>
                                                <div class="text-[10px] text-[#94A3A8] text-center mb-0.5">Fee period:</div>
                                                <select x-model="svc.period" class="px-2.5 py-1.5 rounded border border-[#E2E8F0] bg-white">
                                                    <option value="annually">annually - default</option>
                                                    <option value="monthly">monthly</option>
                                                    <option value="quarterly">quarterly</option>
                                                </select>
                                            </div>

                                            <template x-if="svc.hasFormula">
                                                <div class="flex items-center gap-3">
                                                    <div class="text-center">
                                                        <div class="text-[10px] text-[#94A3A8]">Suggested fee:</div>
                                                        <div class="font-semibold text-sm text-[#163A3A]">&pound;<span x-text="suggestedFee(svc)"></span></div>
                                                        <button type="button" @click="svc.showExplain = !svc.showExplain" class="text-[10px] text-[#0F766E]">Explain <i class="fa-solid fa-chevron-down text-[8px]"></i></button>
                                                    </div>
                                                    <button type="button" @click="svc.fee = suggestedFee(svc)" class="px-2 py-1.5 rounded border border-[#0F766E] text-[#0F766E] font-bold" title="Use suggested fee"><i class="fa-solid fa-arrow-right"></i></button>
                                                </div>
                                            </template>

                                            <div>
                                                <div class="text-[10px] text-[#94A3A8] text-center mb-0.5" x-text="svc.hasFormula ? 'Selected fee:' : 'Fee:'"></div>
                                                <input type="number" step="0.01" x-model.number="svc.fee" class="w-24 px-2.5 py-1.5 rounded border border-[#E2E8F0] text-right font-appMono">
                                            </div>

                                            <div class="text-center min-w-[70px]">
                                                <div class="text-[10px] text-[#94A3A8]">Annual fee:</div>
                                                <div class="font-semibold text-sm text-[#163A3A]">&pound;<span x-text="serviceAnnualFee(svc).toLocaleString()"></span></div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Bookkeeping / Formula Pricing Factors Panel (Image 3) --}}
                                    <div x-show="svc.state !== 'off' && svc.hasFormula" class="mt-4 pt-4 border-t border-[#E2E8F0] space-y-3">
                                        <div x-show="svc.showExplain" class="p-2.5 rounded bg-[#CCFBF1]/50 text-[#0F766E] text-[11px]">
                                            Suggested fee combines base rate, Record Quality multiplier, Frequency, and Transaction volume.
                                        </div>
                                        <div class="font-bold text-[#163A3A]">Additional info</div>
                                        <div class="grid sm:grid-cols-3 gap-2 items-center">
                                            <span class="text-[#526568]">Trade:</span>
                                            <select x-model="trade" class="sm:col-span-2 px-3 py-1.5 rounded border border-[#E2E8F0] bg-white">
                                                <option>default: TBC</option><option>Technology</option><option>Hospitality</option><option>Construction</option>
                                            </select>
                                        </div>
                                        <div class="font-bold text-[#163A3A] pt-1">Key Pricing Factors</div>
                                        <div class="grid sm:grid-cols-3 gap-2 items-center">
                                            <span class="text-[#526568]">Record Quality:</span>
                                            <select x-model="svc.recordQuality" class="sm:col-span-2 px-3 py-1.5 rounded border border-[#E2E8F0] bg-white">
                                                <option value="Good">Good (0.9x)</option>
                                                <option value="Average">default: Average</option>
                                                <option value="Poor">Poor (1.4x)</option>
                                            </select>
                                        </div>
                                        <div class="font-bold text-[#163A3A] pt-1" x-text="svc.name + ' Pricing Factors'"></div>
                                        <div class="grid sm:grid-cols-3 gap-2 items-center">
                                            <span class="text-[#526568]">Frequency:</span>
                                            <select x-model="svc.bkFreq" class="sm:col-span-2 px-3 py-1.5 rounded border border-[#E2E8F0] bg-white">
                                                <option value="Monthly">default: Monthly</option>
                                                <option value="Quarterly">Quarterly</option>
                                                <option value="Weekly">Weekly</option>
                                            </select>
                                        </div>
                                        <div class="grid sm:grid-cols-3 gap-2 items-center">
                                            <span class="text-[#526568]">Sales transactions / month:</span>
                                            <select x-model="svc.bkSales" class="sm:col-span-2 px-3 py-1.5 rounded border border-[#E2E8F0] bg-white">
                                                <option value="0">default: None</option>
                                                <option value="50">Up to 50</option>
                                                <option value="150">51 to 150</option>
                                                <option value="300">150+</option>
                                            </select>
                                        </div>
                                        <div class="grid sm:grid-cols-3 gap-2 items-center">
                                            <span class="text-[#526568]">Number of bank transactions / month:</span>
                                            <select x-model="svc.bkTx" class="sm:col-span-2 px-3 py-1.5 rounded border border-[#E2E8F0] bg-white">
                                                <option value="0">default: None</option>
                                                <option value="100">Up to 100</option>
                                                <option value="250">101 to 250</option>
                                                <option value="500">250+</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>

                        {{-- Bottom "Other information" Accordions (Images 1 & 2) --}}
                        <div class="pt-6 border-t border-[#E2E8F0] space-y-3">
                            <div>
                                <h3 class="font-bold text-base text-[#163A3A]">Other information</h3>
                                <p class="text-[#526568]">Custom form fields not included in pricing formulas for enabled services.</p>
                            </div>
                            <template x-for="factor in otherFactors" :key="factor.title">
                                <div class="border border-[#E2E8F0] rounded-[8px]">
                                    <button type="button" @click="factor.open = !factor.open" class="w-full px-4 py-3 text-left flex items-start gap-2.5 hover:bg-[#F4F8F8]">
                                        <span class="text-[#0F766E] font-bold" x-text="factor.open ? '⌄' : '›'"></span>
                                        <div>
                                            <div class="font-semibold text-[#163A3A]" x-text="factor.title"></div>
                                            <div class="text-[11px] text-[#94A3A8]" x-show="factor.sub" x-text="factor.sub"></div>
                                        </div>
                                    </button>
                                    <div x-show="factor.open" class="px-9 pb-4">
                                        <input type="text" x-model="factor.value" placeholder="Enter optional factor note or turnover indicator..." class="w-full px-3 py-1.5 rounded border border-[#E2E8F0]">
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- STEP 6: Service details (Images 5 & 6) --}}
                <div x-show="step === 6" class="space-y-4 text-xs" style="display: none;">
                    <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 space-y-4">
                        <h3 class="font-bold text-sm text-[#163A3A]">Key dates</h3>
                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[#526568] mb-1">Account reference date</label>
                                <div class="flex gap-2">
                                    <select x-model="ardMonth" class="flex-1 px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                                        <template x-for="m in months" :key="m"><option :value="m" x-text="m"></option></template>
                                    </select>
                                    <select x-model.number="ardDay" class="w-24 px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                                        <template x-for="d in 31" :key="d"><option :value="d" x-text="d"></option></template>
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label class="block text-[#526568] mb-1">CS01 date</label>
                                <div class="flex gap-2">
                                    <select x-model="cs01Month" class="flex-1 px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                                        <template x-for="m in months" :key="m"><option :value="m" x-text="m"></option></template>
                                    </select>
                                    <select x-model.number="cs01Day" class="w-24 px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                                        <template x-for="d in 31" :key="d"><option :value="d" x-text="d"></option></template>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <label class="inline-flex items-center gap-2 text-[#526568]">
                            <input type="checkbox" x-model="endSoon" class="accent-[#0F766E]">
                            <span>All services for this client end soon <i class="fa-solid fa-circle-info text-[#94A3A8] ml-0.5"></i></span>
                        </label>
                    </div>

                    <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 space-y-5">
                        <h3 class="font-bold text-sm text-[#163A3A]">Services</h3>

                        <template x-if="activeServices().length === 0">
                            <p class="text-[#94A3A8] py-4 text-center">No services enabled yet. Go back to Step 5 to enable services.</p>
                        </template>

                        <template x-for="svc in activeServices()" :key="svc.name">
                            <div class="rounded-[10px] border border-[#E2E8F0] p-5 grid lg:grid-cols-12 gap-6">
                                {{-- Left Config --}}
                                <div class="lg:col-span-7 space-y-4">
                                    <h4 class="font-bold text-base text-[#163A3A]" x-text="svc.name"></h4>

                                    <div>
                                        <div class="font-semibold text-[#526568] mb-1"><i class="fa-regular fa-clock mr-1"></i> Frequency</div>
                                        <div class="inline-flex rounded-[6px] border border-[#E2E8F0] overflow-hidden">
                                            <button type="button" @click="svc.freqMode = 'default'" :class="svc.freqMode === 'default' ? 'bg-[#0F766E] text-white' : 'bg-white text-[#0F766E]'" class="px-3 py-1.5 font-medium">Default frequency</button>
                                            <button type="button" @click="svc.freqMode = 'custom'" :class="svc.freqMode === 'custom' ? 'bg-[#0F766E] text-white' : 'bg-white text-[#0F766E]'" class="px-3 py-1.5 font-medium border-l border-[#E2E8F0]">Custom frequency</button>
                                            <button type="button" @click="svc.freqMode = 'oneoff'" :class="svc.freqMode === 'oneoff' ? 'bg-[#0F766E] text-white' : 'bg-white text-[#0F766E]'" class="px-3 py-1.5 font-medium border-l border-[#E2E8F0]">One-off job</button>
                                        </div>
                                        <div class="text-[11px] text-[#526568] mt-1">By default deadline occurs every: <strong x-text="svc.defaultCadence"></strong></div>
                                    </div>

                                    <div>
                                        <div class="font-semibold text-[#526568] mb-1">Auto internal deadline</div>
                                        <div class="inline-flex rounded-[6px] border border-[#E2E8F0] overflow-hidden">
                                            <button type="button" @click="svc.autoDeadline = 'default'" :class="svc.autoDeadline === 'default' ? 'bg-[#0F766E] text-white' : 'bg-white text-[#0F766E]'" class="px-3 py-1.5 font-medium">default from service definition</button>
                                            <button type="button" @click="svc.autoDeadline = 'custom'" :class="svc.autoDeadline === 'custom' ? 'bg-[#0F766E] text-white' : 'bg-white text-[#0F766E]'" class="px-3 py-1.5 font-medium border-l border-[#E2E8F0]">custom</button>
                                            <button type="button" @click="svc.autoDeadline = 'disabled'" :class="svc.autoDeadline === 'disabled' ? 'bg-[#0F766E] text-white' : 'bg-white text-[#0F766E]'" class="px-3 py-1.5 font-medium border-l border-[#E2E8F0]">disabled</button>
                                        </div>
                                    </div>

                                    <div class="grid sm:grid-cols-2 gap-4 pt-2 border-t border-[#E2E8F0]">
                                        <div class="space-y-2.5">
                                            <div class="font-semibold text-[#526568]"><i class="fa-regular fa-calendar mr-1"></i> Dates</div>
                                            <div>
                                                <label class="block text-[11px] text-[#526568]">Next due:</label>
                                                <input type="date" x-model="svc.nextDue" class="w-full px-2.5 py-1.5 rounded border border-[#E2E8F0]">
                                            </div>
                                            <div>
                                                <label class="block text-[11px] text-[#526568]">Records received:</label>
                                                <input type="date" x-model="svc.recordsReceived" class="w-full px-2.5 py-1.5 rounded border border-[#E2E8F0]">
                                            </div>
                                            <div>
                                                <label class="block text-[11px] text-[#526568]">Internal deadline:</label>
                                                <input type="date" x-model="svc.internalDeadline" class="w-full px-2.5 py-1.5 rounded border border-[#E2E8F0]">
                                            </div>
                                        </div>

                                        <div class="space-y-2.5">
                                            <div class="font-semibold text-[#526568]"><i class="fa-regular fa-comment-dots mr-1"></i> Additional info</div>
                                            <div>
                                                <label class="block text-[11px] text-[#526568]">Records location:</label>
                                                <select x-model="svc.recordsLocation" class="w-full px-2.5 py-1.5 rounded border border-[#E2E8F0] bg-white">
                                                    <option>(not set)</option><option>Client Portal</option><option>Xero</option><option>Email</option>
                                                </select>
                                            </div>
                                            <div class="text-[11px] text-red-600"><i class="fa-solid fa-xmark mr-1"></i> Agent authorisation not granted</div>
                                            <div>
                                                <label class="block text-[11px] text-[#526568]">General remarks:</label>
                                                <textarea rows="2" x-model="svc.remarks" placeholder="Additional details about the job..." class="w-full px-2.5 py-1.5 rounded border border-[#E2E8F0]"></textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Right Phases (1. Preparation, 2. Filing) --}}
                                <div class="lg:col-span-5 lg:border-l lg:border-[#E2E8F0] lg:pl-6 space-y-4">
                                    <div class="text-center font-bold text-[#163A3A]"><i class="fa-solid fa-arrows-up-down mr-1"></i> Phases</div>
                                    <template x-for="(ph, pIdx) in svc.phases" :key="ph.name">
                                        <div class="space-y-2 pb-3 border-b border-[#E2E8F0] last:border-b-0">
                                            <div class="font-bold text-[#163A3A]" x-text="(pIdx + 1) + '. ' + ph.name"></div>
                                            <div>
                                                <label class="block text-[11px] text-[#526568]">Staff responsible:</label>
                                                <select x-model="ph.staff" class="w-full px-2.5 py-1.5 rounded border border-[#E2E8F0] bg-white">
                                                    <option :value="'default: ' + currentUserName" x-text="'default: ' + currentUserName"></option>
                                                    @foreach($users as $u)
                                                        <option value="{{ $u->name }}">{{ $u->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="text-[11px] text-[#526568]">Budgeted time:</span>
                                                <div class="inline-flex rounded border border-[#E2E8F0] overflow-hidden text-[11px]">
                                                    <button type="button" @click="ph.budgetMode = 'default'" :class="ph.budgetMode === 'default' ? 'bg-[#0F766E] text-white' : 'bg-white text-[#0F766E]'" class="px-2.5 py-1">Default</button>
                                                    <button type="button" @click="ph.budgetMode = 'custom'" :class="ph.budgetMode === 'custom' ? 'bg-[#0F766E] text-white' : 'bg-white text-[#0F766E]'" class="px-2.5 py-1 border-l">Custom</button>
                                                </div>
                                            </div>
                                            <div class="font-semibold text-[#163A3A]" x-show="ph.budgetMode === 'default'">0m</div>
                                            <div x-show="ph.budgetMode === 'custom'">
                                                <input type="number" x-model.number="ph.budgetMinutes" placeholder="Minutes" class="w-24 px-2 py-1 border rounded">
                                            </div>
                                            <div class="text-[11px]">
                                                Completed:
                                                <button type="button" @click="ph.completed = !ph.completed" :class="ph.completed ? 'text-[#0F766E] font-semibold' : 'text-red-600 font-semibold'" x-text="ph.completed ? 'completed' : 'not completed'"></button>
                                                <button type="button" @click="ph.completed = !ph.completed" class="text-[#0F766E] ml-2"><i class="fa-solid fa-pen mr-0.5"></i> Edit</button>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- STEP 7: Catch-up fees (Image 7) --}}
                <div x-show="step === 7" class="bg-white rounded-[12px] border border-[#E2E8F0] p-8 text-center space-y-4 text-xs" style="display: none;">
                    <h3 class="font-bold text-base text-[#163A3A]">Initial setup</h3>
                    <p class="max-w-2xl mx-auto text-[#526568] leading-relaxed">
                        The initial catch-up fees can be calculated automatically for <strong>enabled services</strong> that are <strong>not internal</strong> and are marked with a <strong>catch-up fee applicable</strong> setting.
                        The calculations will be based on current fees for these services and on the number of months between client's year end date and current date.
                    </p>
                    <div class="font-semibold text-[#163A3A] pt-2">Do you want to calculate the fees automatically the first time round?</div>

                    <div class="space-y-3 max-w-md mx-auto">
                        <label class="inline-flex items-center gap-2 font-medium">
                            <input type="radio" value="yes" x-model="catchupAuto" class="accent-[#0F766E]"> Yes
                        </label>
                        <div x-show="catchupAuto === 'yes'" class="space-y-2">
                            <div class="flex items-center justify-center gap-2">
                                <span>Calculate the fees for:</span>
                                <input type="number" min="1" max="36" x-model.number="catchupMonths" class="w-20 px-2.5 py-1.5 rounded border border-[#E2E8F0] text-center">
                                <span class="px-2.5 py-1.5 rounded bg-[#F4F8F8] border border-[#E2E8F0]">Months</span>
                            </div>
                            <div class="text-[11px] text-[#526568]"><i class="fa-solid fa-circle-info mr-1"></i> Client's Year End was in <span x-text="ardMonth"></span>, so <strong x-text="catchupMonths + ' months'"></strong> ago.</div>
                        </div>
                        <div>
                            <label class="inline-flex items-center gap-2 font-medium">
                                <input type="radio" value="no" x-model="catchupAuto" class="accent-[#0F766E]"> No
                            </label>
                        </div>
                    </div>

                    <button type="button" @click="confirmCatchups()" class="px-5 py-2 rounded-[6px] border border-[#0F766E] text-[#0F766E] hover:bg-[#CCFBF1]/50 font-semibold inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-check"></i> Confirm
                    </button>

                    <div x-show="catchups.length > 0" class="max-w-xl mx-auto pt-4 border-t border-[#E2E8F0] text-left space-y-2">
                        <template x-for="(cu, i) in catchups" :key="i">
                            <div class="flex items-center justify-between gap-3 p-2.5 rounded border border-[#E2E8F0]">
                                <span class="font-semibold text-[#163A3A]" x-text="cu.desc"></span>
                                <input type="number" step="0.01" x-model.number="cu.amount" class="w-28 px-2.5 py-1 border rounded text-right font-appMono">
                            </div>
                        </template>
                    </div>
                </div>

                {{-- STEP 8: External systems (Image 8) --}}
                <div x-show="step === 8" class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 space-y-4 text-xs" style="display: none;">
                    <h3 class="font-bold text-sm text-[#163A3A]">Other systems</h3>
                    <p class="text-[#526568]">If you use other external systems to hold data for this client, add the IDs assigned to the client in those systems for easy reference.</p>
                    <div>
                        <label class="block text-[#526568] font-medium mb-1">Add a system</label>
                        <div class="flex gap-2">
                            <input type="text" x-model="newSysName" placeholder="System name (e.g. Xero, QuickBooks, TaxCalc)" class="flex-1 px-3 py-2 rounded-[6px] border border-[#E2E8F0]">
                            <input type="text" x-model="newSysId" placeholder="External ID (optional)" class="w-48 px-3 py-2 rounded-[6px] border border-[#E2E8F0]">
                            <button type="button" @click="if(newSysName.trim()){ externalSystems.push({ name: newSysName.trim(), id: newSysId.trim() || 'LINKED' }); newSysName = ''; newSysId = ''; }"
                                    class="px-4 py-2 rounded-[6px] border border-[#E2E8F0] hover:bg-[#F4F8F8] font-semibold text-[#163A3A]">+ Add system</button>
                        </div>
                    </div>
                    <template x-if="externalSystems.length === 0">
                        <p class="text-center text-[#94A3A8] py-4">No external IDs added yet.</p>
                    </template>
                    <div class="space-y-2" x-show="externalSystems.length > 0">
                        <template x-for="(es, i) in externalSystems" :key="i">
                            <div class="flex items-center justify-between p-2.5 rounded border border-[#E2E8F0]">
                                <span><strong x-text="es.name"></strong> &mdash; <span class="font-appMono text-[#526568]" x-text="es.id"></span></span>
                                <button type="button" @click="externalSystems.splice(i, 1)" class="text-red-600">Remove</button>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- STEP 9: Terms (Image 9) --}}
                <div x-show="step === 9" class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 space-y-4 text-xs" style="display: none;">
                    <div class="grid sm:grid-cols-3 gap-3 items-center">
                        <label class="font-medium text-[#526568]">Director:</label>
                        <select x-model="terms.director" class="sm:col-span-2 px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                            <option :value="'default: ' + currentUserName" x-text="'default: ' + currentUserName"></option>
                            @foreach($users as $u)<option value="{{ $u->name }}">{{ $u->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="grid sm:grid-cols-3 gap-3 items-center">
                        <label class="font-medium text-[#526568]">Manager:</label>
                        <select x-model="terms.manager" class="sm:col-span-2 px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                            <option :value="'default: ' + currentUserName" x-text="'default: ' + currentUserName"></option>
                            @foreach($users as $u)<option value="{{ $u->name }}">{{ $u->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="grid sm:grid-cols-3 gap-3 items-center">
                        <label class="font-medium text-[#526568]">Payment due days:</label>
                        <input type="text" x-model="terms.paymentDueDays" class="sm:col-span-2 px-3 py-2 rounded border border-[#E2E8F0]">
                    </div>
                    <div class="grid sm:grid-cols-3 gap-3 items-center">
                        <label class="font-medium text-[#526568]">Late payment %:</label>
                        <input type="text" x-model="terms.latePaymentPct" class="sm:col-span-2 px-3 py-2 rounded border border-[#E2E8F0]">
                    </div>
                    <div class="grid sm:grid-cols-3 gap-3 items-center">
                        <label class="font-medium text-[#526568]">Data Protection Officer:</label>
                        <select x-model="terms.dpo" class="sm:col-span-2 px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                            <option :value="'default: ' + currentUserName" x-text="'default: ' + currentUserName"></option>
                            @foreach($users as $u)<option value="{{ $u->name }}">{{ $u->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="grid sm:grid-cols-3 gap-3 items-center">
                        <label class="font-medium text-[#526568]">Data Protection email address:</label>
                        <input type="text" x-model="terms.dpoEmail" class="sm:col-span-2 px-3 py-2 rounded border border-[#E2E8F0]">
                    </div>
                    <div class="grid sm:grid-cols-3 gap-3 items-center">
                        <label class="font-medium text-[#526568]">Notification days:</label>
                        <input type="text" x-model="terms.notificationDays" class="sm:col-span-2 px-3 py-2 rounded border border-[#E2E8F0]">
                    </div>
                    <div class="grid sm:grid-cols-3 gap-3 items-center">
                        <label class="font-medium text-[#526568]">No. of years data to be held after disengagement:</label>
                        <input type="text" x-model="terms.retentionYears" class="sm:col-span-2 px-3 py-2 rounded border border-[#E2E8F0]">
                    </div>
                </div>

                {{-- STEP 10: Summary (Images 10 & 11) --}}
                <div x-show="step === 10" class="space-y-5 text-xs" style="display: none;">
                    <div class="grid lg:grid-cols-3 gap-4 items-start">
                        {{-- Col 1: General info --}}
                        <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-5 space-y-2.5">
                            <h3 class="font-bold text-sm text-[#163A3A] pb-2 border-b border-[#E2E8F0]">General info</h3>
                            <div class="flex justify-between"><span class="text-[#526568]">ID</span><span>(new client)</span></div>
                            <div class="flex justify-between"><span class="text-[#526568]">Type</span><span x-text="clientType"></span></div>
                            <div class="flex justify-between"><span class="text-[#526568]">Subtype</span><span x-text="subtype"></span></div>
                            <div class="flex justify-between"><span class="text-[#526568]">Status</span><span x-text="status"></span></div>
                            <div class="flex justify-between"><span class="text-[#526568]">Client name</span><span class="font-semibold" x-text="companyName || '—'"></span></div>
                            <div class="flex justify-between"><span class="text-[#526568]">Company number</span><span x-text="companyNumber || '—'"></span></div>
                            <div class="flex justify-between"><span class="text-[#526568]">Auth code</span><span x-text="authCode || '—'"></span></div>
                            <div class="flex justify-between items-center">
                                <span class="text-[#526568]">E-reminder</span>
                                <span :class="eReminders ? 'bg-[#0D9488]' : 'bg-red-600'" class="px-2 py-0.5 rounded-full text-white text-[10px] font-semibold" x-text="eReminders ? '✓ subscribed' : '× not subscribed'"></span>
                            </div>
                            <div class="flex justify-between"><span class="text-[#526568]">Date of incorporation</span><span x-text="incorporationDate || '—'"></span></div>
                            <div class="flex justify-between"><span class="text-[#526568]">Engage date</span><span x-text="engageDate"></span></div>
                            <div>
                                <div class="text-[#526568]">Nature of business (SIC codes)</div>
                                <div class="mt-0.5 text-[#526568]" x-show="sicCodes.length === 0">—</div>
                                <ul class="mt-1 space-y-0.5 text-[11px]" x-show="sicCodes.length > 0">
                                    <template x-for="sc in sicCodes" :key="sc"><li x-text="sc"></li></template>
                                </ul>
                            </div>
                            <div class="pt-2 border-t border-[#E2E8F0]">
                                <div class="font-bold text-[#163A3A]">Additional info</div>
                                <div class="text-[#526568] mt-1">Marketing source: <span class="text-[#163A3A]" x-text="marketingSource"></span></div>
                                <div class="text-[#526568]">Trade: <span class="text-[#163A3A]" x-text="trade"></span></div>
                            </div>
                        </div>

                        {{-- Col 2: Fees & Individuals --}}
                        <div class="space-y-4">
                            <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-5">
                                <div class="text-[11px] font-appMono uppercase text-[#526568]">TOTAL ANNUAL FEES: <i class="fa-solid fa-circle-info ml-0.5"></i></div>
                                <div class="text-2xl font-bold text-[#163A3A] mt-1">&pound;<span x-text="totalAnnualFee().toLocaleString()"></span></div>
                            </div>
                            <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-5 space-y-2">
                                <div class="font-bold text-sm text-[#163A3A]">Fees</div>
                                <div class="p-3 rounded border border-[#E2E8F0] flex justify-between">
                                    <span>&rsaquo; Annual fees</span>
                                    <strong x-text="'£' + totalAnnualFee().toLocaleString()"></strong>
                                </div>
                            </div>
                            <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-5 flex justify-between items-center font-bold text-[#163A3A]">
                                <span>Catch-up fees (<span x-text="catchups.length"></span>)</span>
                                <span>&rsaquo;</span>
                            </div>
                            <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-5 space-y-2">
                                <div class="font-bold text-[#163A3A]">Related individuals &amp; contacts (<span x-text="individuals.length"></span>)</div>
                                <div class="text-[11px] text-[#526568]">All related Individuals have access to this Business' Client Portal.</div>
                            </div>
                        </div>

                        {{-- Col 3: Businesses, External IDs, Custom fields, Terms --}}
                        <div class="space-y-4">
                            <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-5 space-y-1">
                                <div class="font-bold text-[#163A3A]">Related businesses (<span x-text="businesses.length"></span>)</div>
                                <div class="text-[#94A3A8]" x-show="businesses.length === 0">No related businesses.</div>
                            </div>
                            <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-5 flex justify-between font-bold text-[#163A3A]">
                                <span>External IDs (<span x-text="externalSystems.length"></span>)</span><span>&rsaquo;</span>
                            </div>
                            <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-5 flex justify-between font-bold text-[#163A3A]">
                                <span>Custom fields for pricing</span><span>&rsaquo;</span>
                            </div>
                            <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-5 flex justify-between font-bold text-[#163A3A]">
                                <span>Terms</span><span>&rsaquo;</span>
                            </div>
                        </div>
                    </div>

                    {{-- Full-width Service details Summary (Image 11) --}}
                    <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 space-y-4">
                        <h3 class="font-bold text-base text-[#163A3A]">Service details</h3>
                        <div class="flex justify-between py-1.5 border-b border-[#E2E8F0]"><span class="text-[#526568]">Accounts Reference Date</span><strong x-text="ardMonth + ' ' + ardDay"></strong></div>
                        <div class="flex justify-between py-1.5 border-b border-[#E2E8F0]"><span class="text-[#526568]">CS01 Date</span><strong x-text="cs01Month + ' ' + cs01Day"></strong></div>

                        <div class="font-bold text-[#163A3A]">Active services</div>
                        <template x-for="svc in activeServices()" :key="svc.name">
                            <div class="rounded-[10px] border border-[#E2E8F0] p-4 space-y-2">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-sm text-[#163A3A]" x-text="svc.name"></span>
                                        <span class="px-2 py-0.5 rounded bg-[#CCFBF1]/60 text-[#0F766E] font-semibold text-[11px]">Active</span>
                                    </div>
                                    <span class="text-[#0F766E] font-semibold">Details <i class="fa-solid fa-chevron-down text-[10px]"></i></span>
                                </div>
                                <div class="grid sm:grid-cols-4 gap-3 text-[11px]">
                                    <div><div class="text-[#94A3A8]">Fee</div><div class="font-semibold">&pound;<span x-text="serviceAnnualFee(svc)"></span> <span x-text="svc.period"></span></div></div>
                                    <div><div class="text-[#94A3A8]">Next due date</div><div class="font-semibold" x-text="svc.nextDue"></div></div>
                                    <div><div class="text-[#94A3A8]">Records received</div><div class="font-semibold" x-text="svc.recordsReceived || 'not set'"></div></div>
                                    <div>
                                        <div class="text-[#94A3A8]">Current phase</div>
                                        <div class="font-semibold"><span class="px-1.5 py-0.5 rounded-full bg-[#0F766E] text-white text-[10px] mr-1" x-text="userInitials"></span> Preparation</div>
                                        <div class="text-[10px] text-[#94A3A8]">2 phases to complete</div>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <div>
                            <button type="button" @click="showInactiveSummary = !showInactiveSummary" class="text-[#0F766E] font-semibold">
                                <i class="fa-solid fa-chevron-down text-[10px] mr-1"></i> Show inactive services (<span x-text="servicesState.filter(s => s.state === 'off').length"></span>)
                            </button>
                            <div x-show="showInactiveSummary" class="mt-2 flex flex-wrap gap-2" style="display: none;">
                                <template x-for="s in servicesState.filter(x => x.state === 'off')" :key="s.name">
                                    <span class="px-2.5 py-1 rounded bg-[#F4F8F8] text-[#526568]" x-text="s.name"></span>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Sticky Bottom Wizard Footer --}}
        <div class="sticky bottom-0 z-30 bg-white border-t border-[#E2E8F0] px-6 py-3 flex items-center justify-between gap-4 text-xs">
            <div>
                <button type="button" x-show="step > 1" @click="step--" class="px-4 py-2 rounded-[6px] border border-[#E2E8F0] text-[#526568] font-medium">
                    &lsaquo; Back: <span x-text="steps[step - 2] || ''"></span>
                </button>
            </div>
            <div class="text-center">
                <div class="font-bold text-[#163A3A]" x-text="'Step ' + step + ' of 10'"></div>
                <div class="text-[11px] text-[#94A3A8]" x-show="step < 10">You can save after completing all steps</div>
            </div>
            <div class="flex items-center gap-2.5">
                <a href="{{ route('app.clients.index') }}" class="px-3 py-2 text-[#526568] hover:underline">Cancel</a>
                <button type="submit" :class="step === 10 ? 'bg-[#0F766E] hover:bg-[#0D9488] text-white border-[#0F766E]' : 'border-[#E2E8F0] bg-[#F4F8F8] hover:bg-[#E2E8F0]/50 text-[#163A3A]'"
                        class="px-4 py-2 rounded-[6px] border font-semibold inline-flex items-center gap-1.5">
                    <i class="fa-regular fa-floppy-disk"></i> Save client
                </button>
                <button type="button" x-show="step < 10" @click="step++" class="px-4 py-2 rounded-[6px] bg-[#0F766E] hover:bg-[#0D9488] text-white font-semibold">
                    Next: <span x-text="steps[step] || ''"></span> &rsaquo;
                </button>
            </div>
        </div>
    </form>

    {{-- Exact "Search Companies House" Modal (3-Stage Lookup & Import) --}}
    <div x-show="chModal" class="fixed inset-0 z-50 bg-[#073B3A]/45 flex items-center justify-center p-4" style="display: none;">
        <div @click.outside="chModal = false" class="bg-white rounded-[16px] shadow-2xl w-full max-w-xl p-6 space-y-5 text-xs max-h-[88vh] overflow-y-auto">
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-bold text-[#163A3A]">Search Companies House</h2>
                <button type="button" @click="chModal = false" class="text-[#94A3A8] hover:text-[#163A3A] text-2xl leading-none">&times;</button>
            </div>

            {{-- Stage 1 & 2: Search Box & Results --}}
            <div x-show="!chChosen" class="space-y-4">
                <div>
                    <label class="block text-[#526568] font-medium mb-1.5">Enter company name or number:</label>
                    <input type="text" x-model="chQuery" @keydown.enter.prevent="searchCh()" placeholder="e.g. 15786838 or NEXTECK"
                           class="w-full px-3.5 py-2.5 rounded-[8px] border border-[#E2E8F0] text-sm focus:outline-none focus:border-[#0F766E]">
                </div>

                <div class="flex flex-col items-center gap-2">
                    <button type="button" @click="searchCh()"
                            :class="chResults.length ? 'bg-[#0F766E] text-white border-[#0F766E]' : 'bg-white text-[#0F766E] border-[#0F766E] hover:bg-[#CCFBF1]/50'"
                            class="px-5 py-2 rounded-[8px] border font-semibold inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <span x-text="chLoading ? 'Searching...' : 'Search'"></span>
                    </button>

                    <label class="inline-flex items-center gap-1.5 text-[#526568] cursor-pointer">
                        <input type="checkbox" x-model="chShowDissolved" @change="if(chQuery) searchCh()" class="rounded border-[#E2E8F0]">
                        <span>show dissolved (<span x-text="chDissolvedCount"></span> found)</span>
                    </label>
                </div>

                <div x-show="chMode === 'demo' && chResults.length" class="text-[11px] text-[#94A3A8] text-center">
                    Demo Companies House index (add <code>COMPANIES_HOUSE_API_KEY</code> in <code>.env</code> for live UK Companies House API)
                </div>

                <div class="space-y-2" x-show="chResults.length > 0">
                    <template x-for="item in chResults" :key="item.company_number">
                        <button type="button" @click="chooseChCompany(item.company_number)"
                                class="w-full text-left p-4 rounded-[10px] border border-[#E2E8F0] hover:border-[#0F766E] hover:bg-[#CCFBF1]/40 transition block">
                            <div class="font-bold text-sm text-[#163A3A]" x-text="item.title"></div>
                            <div class="text-[#526568] mt-0.5" x-text="item.address_snippet"></div>
                        </button>
                    </template>
                </div>

                <div x-show="chSearched && !chLoading && chResults.length === 0" class="text-center text-[#94A3A8] py-3">
                    No matching companies found. Try <strong>15786838</strong> or <strong>NEXTECK</strong>.
                </div>
            </div>

            {{-- Stage 3: Chosen company preview + Active Officers + PSCs + Finish import --}}
            <div x-show="chChosen" class="space-y-5" style="display: none;">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-bold text-[#163A3A]">Chosen company</h3>
                    <button type="button" @click="chChosen = null" class="text-[#0F766E] font-semibold hover:underline">&larr; Back to search</button>
                </div>

                <div class="rounded-[12px] border border-[#E2E8F0] p-4 space-y-2.5">
                    <div class="font-bold text-base text-[#163A3A]" x-text="chChosen?.company_name"></div>
                    <div class="text-[#526568]">Company number: <span class="font-appMono" x-text="chChosen?.company_number"></span></div>

                    <div x-show="chChosen?.sic_codes?.length">
                        <div class="text-[#526568] font-medium">Nature of business (SIC codes):</div>
                        <ul class="list-disc pl-5 text-[#526568] mt-0.5">
                            <template x-for="sic in chChosen?.sic_codes || []" :key="sic">
                                <li x-text="sic"></li>
                            </template>
                        </ul>
                    </div>

                    <div class="text-[#526568]">Date of incorporation: <span x-text="chChosen?.date_of_creation || '—'"></span></div>

                    <div>
                        <div class="text-[#526568] font-medium">Address:</div>
                        <div class="text-[#526568] pl-2 mt-0.5 leading-relaxed">
                            <template x-for="(line, i) in chChosen?.address_lines || []" :key="i">
                                <div x-text="line"></div>
                            </template>
                        </div>
                    </div>
                </div>

                <div class="space-y-2">
                    <h4 class="text-base font-bold text-[#163A3A]">Active Officers</h4>
                    <template x-if="(chChosen?.officers || []).length === 0">
                        <div class="text-[#94A3A8]">None found</div>
                    </template>
                    <template x-for="(off, i) in chChosen?.officers || []" :key="i">
                        <div class="flex items-center justify-between gap-2 text-[#526568]">
                            <div>&bull; <strong x-text="off.name"></strong> - <span x-text="off.role"></span></div>
                            <div class="text-[#526568]" x-show="off.appointed_on">Appointed: <span x-text="off.appointed_on"></span></div>
                        </div>
                    </template>
                </div>

                <div class="space-y-2">
                    <h4 class="text-base font-bold text-[#163A3A]">Active Persons with Significant Control</h4>
                    <template x-if="(chChosen?.pscs || []).length === 0">
                        <div class="text-[#94A3A8]">None found</div>
                    </template>
                    <template x-for="(psc, i) in chChosen?.pscs || []" :key="i">
                        <div class="text-[#526568]">&bull; <strong x-text="psc.name"></strong></div>
                    </template>
                </div>

                <div class="text-center pt-2">
                    <button type="button" @click="finishChImport()"
                            class="px-5 py-2 rounded-[8px] border border-[#0F766E] text-[#0F766E] hover:bg-[#CCFBF1]/50 font-semibold inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-check"></i> Finish import
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function clientWizard(initialType, userName, userInitials) {
    const makeSvc = (name, fee, hasFormula = false, defaultCadence = '1 year') => ({
        name, fee, state: 'off', period: 'annually', hasFormula, showExplain: false,
        recordQuality: 'Average', bkFreq: 'Monthly', bkSales: '0', bkTx: '0',
        freqMode: 'default', defaultCadence, autoDeadline: 'default',
        nextDue: '{{ now()->addDays(12)->format('Y-m-d') }}', recordsReceived: '', internalDeadline: '',
        recordsLocation: '(not set)', remarks: '',
        phases: [
            { name: 'Preparation', staff: 'default: ' + userName, budgetMode: 'default', budgetMinutes: 0, completed: false },
            { name: 'Filing', staff: 'default: ' + userName, budgetMode: 'default', budgetMinutes: 0, completed: false },
        ]
    });

    return {
        step: 1,
        chModal: false,
        chQuery: '',
        chLoading: false,
        chSearched: false,
        chShowDissolved: false,
        chDissolvedCount: 0,
        chMode: 'demo',
        chResults: [],
        chChosen: null,
        currentUserName: userName,
        userInitials,
        showInactiveSummary: false,
        steps: [
            'General info', 'Contact info', 'Related individuals & contacts', 'Related businesses',
            'Services & pricing', 'Service details', 'Catch-up fees', 'External systems', 'Terms', 'Summary'
        ],
        stepDescriptions: [
            'Who the client is: type, status, name and key dates.',
            'Addresses for this client. Tick the one to use by default.',
            'People connected to this client, such as directors, partners or family members.',
            'Businesses this client is connected to.',
            'Set the fee for each service. The totals update as you go.',
            'Year-end and confirmation statement dates, and the details of each service.',
            "One-off fees for bringing the client's work up to date.",
            'Link this client to connected systems, or record its IDs in other software.',
            'Engagement terms for this client. Fields left on default use your practice settings.',
            "Check the client's details before saving."
        ],
        months: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
        ardMonth: 'Jan',
        ardDay: 1,
        cs01Month: 'Jan',
        cs01Day: 1,
        endSoon: false,
        clientType: initialType,
        subtype: 'Limited by Shares',
        status: 'active',
        companyName: '',
        companyNumber: '',
        authCode: '',
        eReminders: false,
        selectedSic: '',
        sicSearch: '',
        sicDropdownOpen: false,
        sicCatalog: @json($sicCatalog ?? \App\Support\BusinevoCatalog::ukSicCodes()),
        existingNames: @json($existingNames ?? []),
        sicCodes: [],
        filteredSicCodes() {
            const q = this.sicSearch.trim().toLowerCase();
            if (!q) return this.sicCatalog;
            return this.sicCatalog.filter(c => c.toLowerCase().includes(q));
        },
        isDuplicateName() {
            const n = (this.companyName || '').trim().toLowerCase();
            return n.length > 0 && this.existingNames.includes(n);
        },
        engageDate: '{{ now()->format('Y-m-d') }}',
        incorporationDate: '',
        marketingSource: 'default: not set',
        trade: 'default: TBC',
        addresses: [],
        individuals: [],
        businesses: [],
        catchupAuto: 'yes',
        catchupMonths: 11,
        catchups: [],
        externalSystems: [],
        newSysName: '',
        newSysId: '',
        terms: {
            director: 'default: ' + userName,
            manager: 'default: ' + userName,
            paymentDueDays: 'default: 7',
            latePaymentPct: 'default: 8',
            dpo: 'default: ' + userName,
            dpoEmail: 'default: not set',
            notificationDays: 'default: 7',
            retentionYears: 'default: 7',
        },
        servicesState: [
            makeSvc('Bookkeeping', 0, true, '1 month'),
            makeSvc('Capital Gains', 0, false, '1 year'),
            makeSvc('Construction Industry Scheme', 0, false, '1 month'),
            makeSvc('CS01', 60, false, '1 year'),
            makeSvc('CT600', 350, false, '1 year'),
            makeSvc('DS01', 0, false, 'one-off'),
            makeSvc('P11d', 0, false, '1 year'),
            makeSvc('Payroll', 360, true, '1 month'),
            makeSvc('Pension auto-enrolment', 0, false, '1 year'),
            makeSvc('Re-Enrolment Duties', 0, false, '3 years'),
            makeSvc('Software', 180, true, '1 month'),
            makeSvc('UK Property Accounts', 0, false, '1 year'),
            makeSvc('VAT', 480, true, '3 months'),
        ],
        otherFactors: [
            { title: 'Key Pricing Factors', sub: 'Key Pricing Factors are Indicators that influence pricing of various services.', open: false, value: '' },
            { title: 'VAT Pricing Factors', sub: 'Information required to price VAT Services', open: false, value: '' },
            { title: 'Payroll & Pensions Pricing Factors', sub: 'Information required to price Payroll services', open: false, value: '' },
            { title: 'Software Pricing Factors', sub: 'Information required to price Software services', open: false, value: '' },
            { title: 'Annual Accounts Pricing Factors', sub: '', open: false, value: '' },
            { title: 'SA100 Pricing Factors', sub: 'Information required to price self assessment tax services', open: false, value: '' },
            { title: 'Value Added Service Pricing Factors', sub: 'Information required to price Value Added services', open: false, value: '' },
        ],
        suggestedFee(svc) {
            const qualMult = svc.recordQuality === 'Good' ? 0.9 : (svc.recordQuality === 'Poor' ? 1.4 : 1);
            const freqMult = svc.bkFreq === 'Weekly' ? 2 : (svc.bkFreq === 'Quarterly' ? 0.6 : 1);
            const txBase = 1.8 + Number(svc.bkSales || 0) * 1.5 + Number(svc.bkTx || 0) * 1.2;
            return Number((txBase * qualMult * freqMult).toFixed(1));
        },
        serviceAnnualFee(svc) {
            const f = Number(svc.fee) || 0;
            if (svc.period === 'monthly') return Math.round(f * 12);
            if (svc.period === 'quarterly') return Math.round(f * 4);
            return f;
        },
        activeServices() {
            return this.servicesState.filter(s => s.state !== 'off');
        },
        totalAnnualFee() {
            return this.servicesState.filter(s => s.state === 'active').reduce((sum, s) => sum + this.serviceAnnualFee(s), 0);
        },
        roundFees() {
            this.servicesState.forEach(s => { s.fee = Math.ceil(Number(s.fee) || 0); });
        },
        confirmCatchups() {
            if (this.catchupAuto === 'no') {
                this.catchups = [];
                return;
            }
            const m = Math.max(1, Number(this.catchupMonths) || 1);
            this.catchups = this.activeServices().map(s => ({
                desc: s.name + ' (' + m + ' months catch-up)',
                amount: Math.round((this.serviceAnnualFee(s) / 12) * m)
            }));
        },
        openChModal() {
            this.chModal = true;
            this.chChosen = null;
        },
        async searchCh() {
            if (!this.chQuery.trim()) return;
            this.chLoading = true;
            this.chSearched = true;
            try {
                const url = `{{ route('app.ch.search') }}?q=${encodeURIComponent(this.chQuery)}&show_dissolved=${this.chShowDissolved ? 1 : 0}`;
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                this.chResults = data.items || [];
                this.chDissolvedCount = data.dissolved_count || 0;
                this.chMode = data.mode || 'demo';
            } finally {
                this.chLoading = false;
            }
        },
        async chooseChCompany(companyNumber) {
            this.chLoading = true;
            try {
                const res = await fetch(`/app/companies-house/company/${encodeURIComponent(companyNumber)}`, {
                    headers: { 'Accept': 'application/json' }
                });
                if (res.ok) {
                    this.chChosen = await res.json();
                }
            } finally {
                this.chLoading = false;
            }
        },
        finishChImport() {
            if (!this.chChosen) return;
            const c = this.chChosen;
            this.companyName = c.company_name || this.companyName;
            this.companyNumber = c.company_number || this.companyNumber;
            this.subtype = c.subtype || this.subtype;
            if (Array.isArray(c.sic_codes) && c.sic_codes.length) {
                this.sicCodes = [...c.sic_codes];
            }
            if (c.date_of_creation) {
                this.incorporationDate = c.date_of_creation;
            }
            if (c.address_single) {
                this.addresses = [{ type: 'Registered Office', details: c.address_single }];
            }
            if (Array.isArray(c.officers) && c.officers.length) {
                this.individuals = c.officers.map(o => ({
                    name: o.name,
                    role: o.role || 'director',
                    email: '',
                    phone: ''
                }));
            }
            if (c.ard_month) this.ardMonth = c.ard_month;
            if (c.ard_day) this.ardDay = Number(c.ard_day);
            if (c.cs01_month) this.cs01Month = c.cs01_month;
            if (c.cs01_day) this.cs01Day = Number(c.cs01_day);
            this.chModal = false;
        },
        addAddress() {
            this.addresses.push({ type: 'Registered Office', details: '10 Downing Street, London, SW1A 2AA' });
        },
        addIndividual() {
            this.individuals.push({ name: '', role: 'Director', email: '', phone: '' });
        }
    }
}
</script>
@endsection
