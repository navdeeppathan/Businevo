@extends('layouts.app')

@section('page_title', 'Add New Client')

@section('page_header_left')
    <div class="flex items-center gap-2.5 text-[15px]">
        <a href="{{ route('app.clients.index') }}" class="text-[#64748B] hover:text-[#0F8B8D]" title="Back to clients">
            <i class="fa-solid fa-arrow-left"></i>
        </a>
        <span class="font-bold text-[#172B4D]">Add New Client</span>
    </div>
@endsection

@section('content')
<div x-data='singlePageClientForm(@json($existingCompanyNumbers ?? []), "{{ $clientType ?? "Limited Company" }}")' class="max-w-5xl mx-auto space-y-6 text-xs">

    @if($errors->any())
        <div class="p-4 rounded-[10px] bg-red-50 border border-red-200 text-red-700">
            <ul class="list-disc pl-4 space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Onboarding Mode Switcher --}}
    <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-4 flex flex-wrap items-center justify-between gap-3 shadow-sm">
        <div>
            <h1 class="text-base font-bold text-[#172B4D]">Client Onboarding</h1>
            <p class="text-[#64748B]">Import UK companies directly from Companies House, or register non-registered entities manually.</p>
        </div>
        <div class="inline-flex rounded-[8px] border border-[#E2E8F0] bg-[#F7F9FC] p-1">
            <button type="button" @click="mode = 'companies_house'"
                    :class="mode === 'companies_house' ? 'bg-[#172B4D] text-white' : 'text-[#64748B] hover:text-[#172B4D]'"
                    class="px-3.5 py-1.5 rounded-[6px] font-semibold inline-flex items-center gap-1.5 transition-colors">
                <i class="fa-solid fa-building-columns"></i> Companies House Lookup
            </button>
            <button type="button" @click="mode = 'manual'"
                    :class="mode === 'manual' ? 'bg-[#172B4D] text-white' : 'text-[#64748B] hover:text-[#172B4D]'"
                    class="px-3.5 py-1.5 rounded-[6px] font-semibold inline-flex items-center gap-1.5 transition-colors">
                <i class="fa-regular fa-user"></i> Manual (Sole Trader / Individual / Partnership)
            </button>
        </div>
    </div>

    {{-- PRIMARY INPUT: COMPANIES HOUSE LOOKUP --}}
    <div x-show="mode === 'companies_house'" class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-4">
        <div class="flex flex-wrap items-end gap-3">
            <div class="flex-1 min-w-[260px]">
                <label class="block font-bold text-[#172B4D] mb-1.5 text-sm">
                    Companies House Number <span class="text-[#64748B] font-normal text-xs">(or search by company name)</span>
                </label>
                <div class="relative">
                    <input type="text" x-model="chQuery" @keydown.enter.prevent="lookupOrSearch()"
                           placeholder="Enter 8-digit registration number e.g. 15786838 or company name..."
                           class="w-full pl-9 pr-3.5 py-2.5 rounded-[8px] border border-[#E2E8F0] text-sm font-medium text-[#172B4D] focus:outline-none focus:border-[#0F8B8D]">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-[#64748B]"></i>
                </div>
            </div>
            <button type="button" @click="lookupOrSearch()" :disabled="chLoading"
                    class="px-5 py-2.5 rounded-[8px] bg-[#0F8B8D] hover:bg-[#0c7476] disabled:opacity-60 text-white font-semibold text-sm inline-flex items-center gap-2 transition-colors">
                <i class="fa-solid" :class="chLoading ? 'fa-spinner fa-spin' : 'fa-cloud-arrow-down'"></i>
                <span x-text="chLoading ? 'Fetching...' : 'Fetch Company Details'"></span>
            </button>
        </div>

        {{-- Status Feedback --}}
        <div x-show="chError" class="p-3 rounded-[8px] bg-red-50 border border-red-200 text-red-700 font-medium flex items-center gap-2" style="display: none;">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <span x-text="chError"></span>
        </div>

        <div x-show="isDuplicateNumber()" class="p-3 rounded-[8px] bg-amber-50 border border-amber-200 text-amber-900 font-medium flex items-center gap-2" style="display: none;">
            <i class="fa-solid fa-circle-exclamation"></i>
            <span>This Companies House number already exists in your practice client list.</span>
        </div>

        <div x-show="chSuccess" class="p-3 rounded-[8px] bg-[#0F8B8D]/10 border border-[#0F8B8D]/30 text-[#172B4D] font-medium flex items-center justify-between gap-2" style="display: none;">
            <span><i class="fa-solid fa-circle-check text-[#0F8B8D] mr-1.5"></i> <span x-text="chSuccess"></span></span>
            <span class="font-mono text-[11px] text-[#0F8B8D]" x-text="'Source: ' + chSource"></span>
        </div>

        {{-- Search Results Picker when searching by name --}}
        <div x-show="chSearchResults.length > 0" class="space-y-2 pt-2 border-t border-[#E2E8F0]" style="display: none;">
            <div class="font-semibold text-[#172B4D]">Select a matching company:</div>
            <div class="grid sm:grid-cols-2 gap-2.5">
                <template x-for="item in chSearchResults" :key="item.company_number">
                    <button type="button" @click="fetchByNumber(item.company_number)"
                            class="text-left p-3 rounded-[8px] border border-[#E2E8F0] hover:border-[#0F8B8D] hover:bg-[#F7F9FC] transition-colors">
                        <div class="font-bold text-[#172B4D]" x-text="item.title"></div>
                        <div class="text-[11px] font-mono text-[#0F8B8D]" x-text="item.company_number + ' · ' + (item.company_status || 'active')"></div>
                        <div class="text-[11px] text-[#64748B] truncate" x-text="item.address_snippet"></div>
                    </button>
                </template>
            </div>
        </div>
    </div>

    {{-- SINGLE-PAGE REVIEW & COMPLETE CLIENT FORM --}}
    <form method="POST" action="{{ route('app.clients.store') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="ch_source" x-model="chSource">
        <input type="hidden" name="previous_names_json" :value="JSON.stringify(previousNames)">
        <input type="hidden" name="officers_json" :value="JSON.stringify(officers)">
        <input type="hidden" name="filing_history_json" :value="JSON.stringify(filingHistory)">

        <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-5">
            <h2 class="text-base font-bold text-[#172B4D] border-b border-[#E2E8F0] pb-2">Company &amp; Entity Details</h2>

            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Client / Company Name <span class="text-red-500">*</span></label>
                    <input type="text" name="company_name" x-model="companyName" required class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">
                </div>

                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Entity Type <span class="text-red-500">*</span></label>
                    <select name="business_type" x-model="businessType" required class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0] bg-white">
                        @foreach(['Limited Company', 'Limited Liability Partnership', 'Sole Trader', 'Partnership', 'Landlord', 'Individual', 'Public Limited Company'] as $bt)
                            <option value="{{ $bt }}">{{ $bt }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Client Status <span class="text-red-500">*</span></label>
                    <select name="status" x-model="status" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0] bg-white">
                        <option value="active">Active</option>
                        <option value="prospect">Prospect</option>
                        <option value="onboarding">Onboarding</option>
                    </select>
                </div>

                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Company Registration Number</label>
                    <input type="text" name="company_number" x-model="companyNumber" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0] font-mono">
                </div>

                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Company Status</label>
                    <input type="text" name="company_status" x-model="companyStatus" placeholder="active" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">
                </div>

                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Jurisdiction</label>
                    <input type="text" name="jurisdiction" x-model="jurisdiction" placeholder="England & Wales" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">
                </div>

                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Incorporation Date</label>
                    <input type="date" name="incorporation_date" x-model="incorporationDate" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">
                </div>

                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Accounting Year End</label>
                    <input type="date" name="year_end_date" x-model="yearEndDate" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">
                </div>

                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Next Accounts Due</label>
                    <input type="date" name="accounts_next_due" x-model="accountsNextDue" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">
                </div>

                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Next Confirmation Statement Due</label>
                    <input type="date" name="confirmation_next_due" x-model="confirmationNextDue" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">
                </div>

                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">VAT Number</label>
                    <input type="text" name="vat_number" placeholder="GB123456789" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">
                </div>

                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">UTR</label>
                    <input type="text" name="utr" placeholder="10-digit UTR" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">
                </div>

                <div class="sm:col-span-2">
                    <label class="block font-semibold text-[#172B4D] mb-1">Registered Office / Business Address</label>
                    <input type="text" name="address" x-model="address" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">
                </div>

                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Postal Code</label>
                    <input type="text" name="postal_code" x-model="postalCode" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">
                </div>
            </div>

            {{-- SIC Codes --}}
            <div x-show="sicCodes.length > 0" class="pt-2">
                <div class="font-semibold text-[#172B4D] mb-1.5">SIC Codes &amp; Business Activity</div>
                <div class="flex flex-wrap gap-2">
                    <template x-for="(sic, idx) in sicCodes" :key="idx">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#F7F9FC] border border-[#E2E8F0] text-[#172B4D]">
                            <input type="hidden" name="sic_codes[]" :value="sic">
                            <span x-text="sic"></span>
                            <button type="button" @click="sicCodes.splice(idx, 1)" class="text-red-500 hover:text-red-700">&times;</button>
                        </span>
                    </template>
                </div>
            </div>
        </div>

        {{-- Primary Contact & Practice Assignment --}}
        <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-4">
            <h2 class="text-base font-bold text-[#172B4D] border-b border-[#E2E8F0] pb-2">Primary Contact &amp; Practice Assignment</h2>
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Primary Contact Name <span class="text-red-500">*</span></label>
                    <input type="text" name="contact_name" x-model="contactName" required placeholder="e.g. John Smith" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">
                </div>
                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Contact Email</label>
                    <input type="email" name="contact_email" placeholder="contact@company.co.uk" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">
                </div>
                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Contact Phone</label>
                    <input type="text" name="contact_phone" placeholder="+44 7700 900000" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">
                </div>
                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Client Manager</label>
                    <select name="manager_id" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0] bg-white">
                        @foreach($users as $u)
                            <option value="{{ $u->id }}" @selected($u->id === auth()->id())>{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Office</label>
                    <select name="office_id" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0] bg-white">
                        @foreach($offices as $off)
                            <option value="{{ $off->id }}">{{ $off->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">CH Auth Code (Optional)</label>
                    <input type="text" name="auth_code" placeholder="6-character code" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0] font-mono">
                </div>
            </div>
        </div>

        {{-- Retrieved Officers, Previous Names & Filing History Preview --}}
        <div x-show="officers.length > 0 || filingHistory.length > 0 || previousNames.length > 0" class="grid lg:grid-cols-2 gap-5" style="display: none;">
            <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-5 shadow-sm space-y-2">
                <h3 class="font-bold text-[#172B4D]">Retrieved Officers &amp; Directors</h3>
                <div class="divide-y divide-[#E2E8F0]">
                    <template x-for="(off, i) in officers" :key="i">
                        <div class="py-2 flex items-center justify-between">
                            <div>
                                <span class="font-semibold text-[#172B4D]" x-text="off.name"></span>
                                <span class="text-[#64748B] ml-1 capitalize" x-text="'(' + (off.role || 'director') + ')'"></span>
                            </div>
                            <button type="button" @click="contactName = off.name" class="text-[#0F8B8D] font-semibold hover:underline">Use as Primary Contact</button>
                        </div>
                    </template>
                </div>
            </div>

            <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-5 shadow-sm space-y-2">
                <h3 class="font-bold text-[#172B4D]">Recent Companies House Filings</h3>
                <div class="divide-y divide-[#E2E8F0] max-h-48 overflow-y-auto">
                    <template x-for="(f, i) in filingHistory" :key="i">
                        <div class="py-2 flex items-center justify-between gap-2">
                            <span class="text-[#172B4D] truncate" x-text="f.description || f.type"></span>
                            <span class="font-mono text-[11px] text-[#64748B] shrink-0" x-text="f.date"></span>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        {{-- Select Services & Engagements (Dynamic Practice Catalogue) --}}
        <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#E2E8F0] pb-2">
                <div>
                    <h2 class="text-base font-bold text-[#172B4D]">Select Services for This Client <span class="text-[#64748B] font-normal text-xs">(Optional)</span></h2>
                    <p class="text-[#64748B]">Choose individual services from your firm's catalogue to create engagements right away.</p>
                </div>
                <div class="flex items-center gap-3">
                    <span class="px-2.5 py-1 rounded-full bg-[#0F8B8D]/10 text-[#0F8B8D] font-semibold" x-text="selectedServices.length + ' selected'"></span>
                    <a href="{{ route('app.services.create') }}" class="text-[#0F8B8D] font-semibold hover:underline">+ New Service</a>
                </div>
            </div>

            @if($services->isEmpty())
                <div class="p-4 rounded-[8px] bg-[#F7F9FC] border border-[#E2E8F0] text-[#64748B] flex items-center justify-between gap-3">
                    <span>No services defined yet in your practice catalogue.</span>
                    <a href="{{ route('app.services.create') }}" class="px-3 py-1.5 rounded-[6px] bg-[#0F8B8D] text-white font-semibold shrink-0">Create Service Template</a>
                </div>
            @else
                <div class="space-y-2.5 max-h-80 overflow-y-auto pr-1">
                    @foreach($services as $svc)
                        <div class="p-3.5 rounded-[10px] border transition-colors grid sm:grid-cols-12 gap-3 items-center"
                             :class="selectedServices.includes('{{ $svc->id }}') ? 'border-[#0F8B8D] bg-[#0F8B8D]/5' : 'border-[#E2E8F0] bg-[#F7F9FC]'">
                            <label class="sm:col-span-5 flex items-start gap-2.5 cursor-pointer">
                                <input type="checkbox" name="service_ids[]" value="{{ $svc->id }}" x-model="selectedServices" class="mt-0.5 accent-[#0F8B8D]">
                                <div>
                                    <div class="font-semibold text-[#172B4D]">{{ $svc->name }}</div>
                                    <div class="text-[11px] text-[#64748B]">
                                        {{ $svc->category }} &middot; {{ \App\Models\Service::FREQUENCIES[$svc->frequency] ?? $svc->frequency }} &middot;
                                        <span class="font-mono text-[#0F8B8D]">
                                            @if($svc->pricing_model === 'hourly')
                                                {{ $svc->currency }} {{ number_format($svc->hourly_rate, 2) }}/hr
                                            @elseif($svc->pricing_model === 'percentage')
                                                {{ number_format($svc->percentage_rate, 2) }}%
                                            @else
                                                {{ $svc->currency }} {{ number_format($svc->base_price ?: $svc->default_annual_fee, 2) }}
                                            @endif
                                        </span>
                                    </div>
                                </div>
                            </label>
                            <div class="sm:col-span-2">
                                <label class="block text-[10px] text-[#64748B]">Qty / Metric</label>
                                <input type="number" step="0.01" min="0" name="metrics[{{ $svc->id }}]" value="1"
                                       :disabled="!selectedServices.includes('{{ $svc->id }}')"
                                       class="w-full px-2 py-1 rounded border border-[#E2E8F0] bg-white disabled:opacity-50">
                            </div>
                            <div class="sm:col-span-3">
                                <label class="block text-[10px] text-[#64748B]">Negotiated Fee ({{ $svc->allow_client_override ? 'Optional' : 'Locked' }})</label>
                                <input type="number" step="0.01" min="0" name="overrides[{{ $svc->id }}]" placeholder="Default"
                                       :disabled="!selectedServices.includes('{{ $svc->id }}') || {{ $svc->allow_client_override ? 'false' : 'true' }}"
                                       class="w-full px-2 py-1 rounded border border-[#E2E8F0] bg-white disabled:opacity-50">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-[10px] text-[#64748B]">Discount %</label>
                                <input type="number" step="0.1" min="0" max="100" name="discounts[{{ $svc->id }}]" placeholder="0%"
                                       :disabled="!selectedServices.includes('{{ $svc->id }}')"
                                       class="w-full px-2 py-1 rounded border border-[#E2E8F0] bg-white disabled:opacity-50">
                            </div>
                        </div>
                    @endforeach
                </div>

                <div x-show="selectedServices.length > 0" class="pt-3 border-t border-[#E2E8F0] flex flex-wrap gap-5" style="display: none;">
                    <label class="inline-flex items-center gap-2 font-medium text-[#172B4D] cursor-pointer">
                        <input type="checkbox" name="generate_proposal" value="1" checked class="accent-[#0F8B8D]">
                        <span>Generate Proposal &amp; Engagement Letter</span>
                    </label>
                    <label class="inline-flex items-center gap-2 font-medium text-[#172B4D] cursor-pointer">
                        <input type="checkbox" name="activate_immediately" value="1" class="accent-[#0F8B8D]">
                        <span>Activate services immediately (auto-generate documents, deadlines &amp; tasks)</span>
                    </label>
                </div>
            @endif
        </div>

        <div class="flex items-center justify-between">
            <a href="{{ route('app.clients.index') }}" class="px-4 py-2 rounded-[8px] border border-[#E2E8F0] bg-white text-[#64748B] font-semibold">Cancel</a>
            <button type="submit" :disabled="isDuplicateNumber()"
                    class="px-6 py-2.5 rounded-[8px] bg-[#0F8B8D] hover:bg-[#0c7476] disabled:opacity-50 text-white font-semibold inline-flex items-center gap-2">
                <i class="fa-regular fa-floppy-disk"></i>
                <span>Save Client &amp; Open Hub</span>
            </button>
        </div>
    </form>
</div>

<script>
function singlePageClientForm(existingNumbers, initialType) {
    return {
        mode: ['Sole Trader', 'Individual', 'Partnership', 'Landlord'].includes(initialType) ? 'manual' : 'companies_house',
        existingNumbers,
        chQuery: '',
        chLoading: false,
        chError: '',
        chSuccess: '',
        chSource: 'manual',
        chSearchResults: [],
        companyName: '',
        businessType: initialType || 'Limited Company',
        status: 'active',
        companyNumber: '',
        companyStatus: 'active',
        jurisdiction: 'England & Wales',
        incorporationDate: '',
        yearEndDate: '',
        accountsNextDue: '',
        confirmationNextDue: '',
        address: '',
        postalCode: '',
        contactName: '',
        sicCodes: [],
        officers: [],
        previousNames: [],
        filingHistory: [],
        selectedServices: [],

        isDuplicateNumber() {
            const num = (this.companyNumber || '').trim().toUpperCase();
            return num.length > 0 && this.existingNumbers.includes(num);
        },

        async lookupOrSearch() {
            const q = this.chQuery.trim();
            if (!q) {
                this.chError = 'Please enter a Companies House registration number or company name.';
                return;
            }
            this.chError = '';
            this.chSuccess = '';
            this.chSearchResults = [];

            // Direct lookup if alphanumeric registration number pattern (6-8 chars with digits)
            if (/^[A-Za-z0-9]{6,10}$/.test(q) && /\d/.test(q)) {
                await this.fetchByNumber(q);
                return;
            }

            this.chLoading = true;
            try {
                const res = await fetch(`{{ route('app.ch.search') }}?q=${encodeURIComponent(q)}`);
                const data = await res.json();
                this.chSearchResults = data.items || [];
                if (this.chSearchResults.length === 0) {
                    this.chError = 'No matching companies found in Companies House.';
                }
            } catch (e) {
                this.chError = 'Failed to search Companies House. Please check your connection.';
            } finally {
                this.chLoading = false;
            }
        },

        async fetchByNumber(num) {
            this.chLoading = true;
            this.chError = '';
            this.chSuccess = '';
            this.chSearchResults = [];
            try {
                const res = await fetch(`{{ url('/app/companies-house/company') }}/${encodeURIComponent(num.trim().toUpperCase())}`);
                const data = await res.json();
                if (!res.ok) {
                    this.chError = data.message || 'Company not found in Companies House.';
                    return;
                }
                this.companyName = data.company_name || '';
                this.companyNumber = data.company_number || num.toUpperCase();
                this.businessType = data.business_type || 'Limited Company';
                this.companyStatus = data.company_status || 'active';
                this.jurisdiction = data.jurisdiction || 'England & Wales';
                this.incorporationDate = data.date_of_creation || '';
                this.accountsNextDue = data.accounts_next_due || '';
                this.confirmationNextDue = data.confirmation_next_due || '';
                this.address = data.address_single || '';
                this.postalCode = data.postal_code || '';
                this.sicCodes = data.sic_codes || [];
                this.officers = data.officers || [];
                this.previousNames = data.previous_names || [];
                this.filingHistory = data.filing_history || [];
                this.chSource = data.mode || 'companies_house_api';

                if (!this.contactName && this.officers.length > 0) {
                    this.contactName = this.officers[0].name || '';
                }
                if (!this.contactName) {
                    this.contactName = this.companyName;
                }

                this.chSuccess = `Retrieved ${this.companyName} (${this.companyNumber}) from Companies House.`;
            } catch (e) {
                this.chError = 'Network error communicating with Companies House.';
            } finally {
                this.chLoading = false;
            }
        }
    };
}
</script>
@endsection
