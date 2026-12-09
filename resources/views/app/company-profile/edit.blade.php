@extends('layouts.app')

@section('page_title', 'Accounting Firm Profile')

@section('page_header_left')
    <div class="flex items-center gap-2 text-[15px]">
        <span class="font-bold text-[#172B4D]">Accounting Company Profile</span>
        @if(! $tenant->isProfileCompleted())
            <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[11px] font-semibold">Setup Required</span>
        @else
            <span class="px-2.5 py-0.5 rounded-full bg-[#0F8B8D]/10 text-[#0F8B8D] text-[11px] font-semibold">Profile Complete</span>
        @endif
    </div>
@endsection

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    @if(! $tenant->isProfileCompleted())
        <div class="p-4 rounded-[12px] bg-[#0F8B8D]/10 border border-[#0F8B8D]/30 text-[#172B4D] text-xs flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <i class="fa-solid fa-building-columns text-[#0F8B8D] text-base"></i>
                <div>
                    <div class="font-semibold">Step 1 of Practice Setup: Complete your Accounting Firm Profile</div>
                    <div class="text-[#64748B]">Mandatory details are marked with <span class="text-red-500 font-bold">*</span>. Optional details can be added or updated anytime.</div>
                </div>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('app.company-profile.update') }}" enctype="multipart/form-data" class="space-y-6 text-xs">
        @csrf
        @method('PUT')

        {{-- MANDATORY FIRM DETAILS --}}
        <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-5">
            <div class="border-b border-[#E2E8F0] pb-3 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-[#172B4D]">Mandatory Firm Information</h2>
                    <p class="text-[#64748B]">Core identity, jurisdiction, currency, and financial year settings.</p>
                </div>
                <span class="px-2.5 py-1 rounded bg-[#172B4D] text-white font-mono text-[10px] uppercase">Required</span>
            </div>

            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div class="sm:col-span-2 lg:col-span-1">
                    <label class="block font-semibold text-[#172B4D] mb-1">Accounting Firm Name <span class="text-red-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $tenant->name) }}" required class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">
                </div>

                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Country <span class="text-red-500">*</span></label>
                    <select name="country" required class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0] bg-white">
                        @foreach(['United Kingdom', 'Ireland', 'United States', 'Canada', 'Australia', 'United Arab Emirates'] as $c)
                            <option value="{{ $c }}" @selected(old('country', $tenant->country) === $c)>{{ $c }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Jurisdiction <span class="text-red-500">*</span></label>
                    <select name="jurisdiction" required class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0] bg-white">
                        @foreach(['England & Wales', 'Scotland', 'Northern Ireland', 'Republic of Ireland', 'Federal / Other'] as $j)
                            <option value="{{ $j }}" @selected(old('jurisdiction', $tenant->jurisdiction) === $j)>{{ $j }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Default Currency <span class="text-red-500">*</span></label>
                    <select name="currency" required class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0] bg-white">
                        @foreach(['GBP' => 'GBP (£)', 'EUR' => 'EUR (€)', 'USD' => 'USD ($)', 'AUD' => 'AUD ($)', 'CAD' => 'CAD ($)'] as $code => $label)
                            <option value="{{ $code }}" @selected(old('currency', $tenant->currency) === $code)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Time Zone <span class="text-red-500">*</span></label>
                    <select name="timezone" required class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0] bg-white">
                        @foreach(['Europe/London', 'Europe/Dublin', 'America/New_York', 'Asia/Dubai', 'Australia/Sydney'] as $tz)
                            <option value="{{ $tz }}" @selected(old('timezone', $tenant->timezone) === $tz)>{{ $tz }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-semibold text-[#172B4D] mb-1">FY End Month <span class="text-red-500">*</span></label>
                        <select name="financial_year_end_month" required class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0] bg-white">
                            @for($m = 1; $m <= 12; $m++)
                                <option value="{{ $m }}" @selected((int) old('financial_year_end_month', $tenant->financial_year_end_month) === $m)>{{ date('F', mktime(0, 0, 0, $m, 1)) }}</option>
                            @endfor
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-[#172B4D] mb-1">FY End Day <span class="text-red-500">*</span></label>
                        <input type="number" name="financial_year_end_day" min="1" max="31" value="{{ old('financial_year_end_day', $tenant->financial_year_end_day) }}" required class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">
                    </div>
                </div>
            </div>
        </div>

        {{-- OPTIONAL REGISTRATION, CONTACT & REGULATORY DETAILS --}}
        <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-5">
            <div class="border-b border-[#E2E8F0] pb-3 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-[#172B4D]">Business, Tax &amp; Regulatory Information</h2>
                    <p class="text-[#64748B]">Optional registration, contact, logo, and professional membership credentials.</p>
                </div>
                <span class="px-2.5 py-1 rounded bg-[#F7F9FC] border border-[#E2E8F0] text-[#64748B] font-mono text-[10px] uppercase">Optional</span>
            </div>

            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Practice Entity Type</label>
                    <select name="entity_type" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0] bg-white">
                        <option value="">Select type...</option>
                        @foreach(['Limited Company', 'Limited Liability Partnership', 'Partnership', 'Sole Practitioner'] as $et)
                            <option value="{{ $et }}" @selected(old('entity_type', $tenant->entity_type) === $et)>{{ $et }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Company Registration Number</label>
                    <input type="text" name="company_registration_number" value="{{ old('company_registration_number', $tenant->company_registration_number) }}" placeholder="e.g. 12345678" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">
                </div>

                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Website</label>
                    <input type="text" name="website" value="{{ old('website', $tenant->website) }}" placeholder="https://www.yourpractice.co.uk" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">
                </div>

                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Business Email</label>
                    <input type="email" name="email" value="{{ old('email', $tenant->email) }}" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">
                </div>

                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Business Phone</label>
                    <input type="text" name="phone" value="{{ old('phone', $tenant->phone) }}" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">
                </div>

                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Postal Code</label>
                    <input type="text" name="postal_code" value="{{ old('postal_code', $tenant->postal_code) }}" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">
                </div>

                <div class="sm:col-span-2 lg:col-span-3">
                    <label class="block font-semibold text-[#172B4D] mb-1">Registered Office Address</label>
                    <textarea name="address" rows="2" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">{{ old('address', $tenant->address) }}</textarea>
                </div>

                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Tax Registration / UTR</label>
                    <input type="text" name="tax_registration_number" value="{{ old('tax_registration_number', $tenant->tax_registration_number) }}" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">
                </div>

                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">VAT Number</label>
                    <input type="text" name="vat_number" value="{{ old('vat_number', $tenant->vat_number) }}" placeholder="GB123456789" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">
                </div>

                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Regulatory Body</label>
                    <select name="regulatory_body" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0] bg-white">
                        <option value="">None / Other</option>
                        @foreach(['ICAEW', 'ACCA', 'AAT', 'CIMA', 'ICAS', 'IFA', 'ICB', 'ATT', 'CIOT', 'HMRC AML Supervised'] as $rb)
                            <option value="{{ $rb }}" @selected(old('regulatory_body', $tenant->regulatory_body) === $rb)>{{ $rb }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Membership / Practice Licence No.</label>
                    <input type="text" name="membership_number" value="{{ old('membership_number', $tenant->membership_number) }}" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">
                </div>

                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Company Logo</label>
                    <input type="file" name="logo" accept="image/*" class="w-full text-xs text-[#64748B]">
                </div>

                <div class="flex items-end pb-2">
                    <label class="inline-flex items-center gap-2 cursor-pointer text-[#172B4D] font-medium">
                        <input type="checkbox" name="preferences[auto_generate_tasks]" value="1" @checked($tenant->preferences['auto_generate_tasks'] ?? true) class="accent-[#0F8B8D]">
                        <span>Auto-generate tasks &amp; docs on engagement activation</span>
                    </label>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-between">
            <a href="{{ route('app.services.index') }}" class="text-[#0F8B8D] font-semibold hover:underline inline-flex items-center gap-1.5">
                <span>Skip to Service Management</span>
                <i class="fa-solid fa-arrow-right text-[10px]"></i>
            </a>
            <button type="submit" class="px-6 py-2.5 rounded-[8px] bg-[#0F8B8D] hover:bg-[#0c7476] text-white font-semibold transition-colors inline-flex items-center gap-2">
                <i class="fa-regular fa-floppy-disk"></i>
                <span>{{ $tenant->isProfileCompleted() ? 'Save Profile Changes' : 'Save Profile & Configure Services' }}</span>
            </button>
        </div>
    </form>
</div>
@endsection
