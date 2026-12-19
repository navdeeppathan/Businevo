@extends('layouts.app')

@section('page_title', 'Proposals, Pricing Tool & Letters')

@section('content')
<div class="grid lg:grid-cols-12 gap-6">
    {{-- Left: Create Proposal + Engagement Letter --}}
    <div class="lg:col-span-5 bg-white rounded-[12px] border border-[#E2E8F0] p-6 space-y-4 shadow-sm">
        <h2 class="font-semibold text-[#163A3A]">New Proposal &amp; Engagement Letter</h2>
        <form method="POST" action="{{ route('app.proposals.store') }}" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-[#163A3A] mb-1">Client</label>
                <select name="client_id" required class="w-full px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                    @foreach($clients as $c)
                        <option value="{{ $c->id }}">{{ $c->company_name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-[#163A3A] mb-1">Proposal Title</label>
                <input type="text" name="title" required value="Annual Accountancy & Tax Retainer" class="w-full px-3 py-2 rounded border border-[#E2E8F0]">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-[#163A3A] mb-1">Client Type</label>
                    <select name="client_type" class="w-full px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                        <option>Limited company</option>
                        <option>Sole trader</option>
                        <option>Partnership</option>
                        <option>Landlord</option>
                        <option>Individual</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-[#163A3A] mb-1">Turnover Band</label>
                    <select name="turnover_band" class="w-full px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                        <option>Under £90,000</option>
                        <option>£90,000 to £250,000</option>
                        <option>£250,000 to £1 million</option>
                        <option>Over £1 million</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block font-semibold text-[#163A3A] mb-1.5">Select Services (Pricing Tool)</label>
                <div class="space-y-1.5 max-h-44 overflow-y-auto border border-[#E2E8F0] rounded p-2.5">
                    @foreach($services as $svc)
                        <label class="flex items-center justify-between gap-2 cursor-pointer text-[#526568]">
                            <span class="flex items-center gap-2">
                                <input type="checkbox" name="service_ids[]" value="{{ $svc->id }}" @checked($loop->index < 3) class="accent-[#0F766E]">
                                <span>{{ $svc->name }}</span>
                            </span>
                            <span class="font-appMono text-[#526568]">&pound;{{ number_format($svc->default_annual_fee, 0) }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-[#163A3A] mb-1">One-Off Catch-up Fee (&pound;)</label>
                    <input type="number" name="catchup_total" value="0" min="0" class="w-full px-3 py-2 rounded border border-[#E2E8F0]">
                </div>
                <div class="flex flex-col justify-end gap-1.5 text-[#526568]">
                    <label class="flex items-center gap-2"><input type="checkbox" name="include_vat" value="1" checked class="accent-[#0F766E]"> Include VAT</label>
                    <label class="flex items-center gap-2"><input type="checkbox" name="send_immediately" value="1" checked class="accent-[#0F766E]"> Send for E-Signature</label>
                </div>
            </div>

            <button type="submit" class="w-full py-2.5 rounded-[8px] bg-[#0F766E] hover:bg-[#0D9488] text-white font-semibold transition-colors">Generate Proposal &amp; LoE</button>
        </form>

        {{-- Quick Disengagement / Clearance Letter --}}
        <div class="pt-5 border-t border-[#E2E8F0] space-y-3">
            <h3 class="font-semibold text-[#163A3A] text-sm">Disengagement or Professional Clearance Letter</h3>
            <form method="POST" action="{{ route('app.letters.store') }}" class="space-y-2.5 text-xs">
                @csrf
                <div class="grid grid-cols-2 gap-2">
                    <select name="client_id" class="px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                        @foreach($clients as $c)
                            <option value="{{ $c->id }}">{{ $c->company_name }}</option>
                        @endforeach
                    </select>
                    <select name="type" class="px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                        <option value="professional_clearance">Professional Clearance</option>
                        <option value="disengagement">Letter of Disengagement</option>
                    </select>
                </div>
                <input type="text" name="title" required placeholder="Letter title" class="w-full px-3 py-2 rounded border border-[#E2E8F0]">
                <textarea name="body_html" rows="2" required placeholder="Letter text..." class="w-full px-3 py-2 rounded border border-[#E2E8F0]">Please accept this formal notice regarding our appointment status.</textarea>
                <button type="submit" class="px-4 py-2 rounded-[8px] bg-[#073B3A] hover:bg-[#0F766E] text-white font-semibold transition-colors">Generate Letter</button>
            </form>
        </div>
    </div>

    {{-- Right: Proposals & Letters List --}}
    <div class="lg:col-span-7 space-y-6">
        <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 space-y-3 shadow-sm">
            <h2 class="font-semibold text-[#163A3A]">Proposals</h2>
            <div class="divide-y divide-[#E2E8F0] text-sm">
                @foreach($proposals as $p)
                    <div class="py-3 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <div class="font-semibold text-[#163A3A]">{{ $p->client->company_name }} &mdash; {{ $p->title }}</div>
                            <div class="text-xs font-appMono text-[#526568]">{{ $p->reference }} &middot; &pound;{{ number_format($p->annual_total, 0) }}/yr (&pound;{{ number_format($p->monthly_total, 2) }}/mo)</div>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-appMono {{ $p->status === 'signed' ? 'bg-[#CCFBF1] text-[#0F766E]' : 'bg-amber-50 text-amber-700' }}">
                            {{ strtoupper($p->status) }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 space-y-3 shadow-sm">
            <h2 class="font-semibold text-[#163A3A]">Letters &amp; E-Signatures</h2>
            <div class="divide-y divide-[#E2E8F0] text-sm">
                @foreach($letters as $l)
                    <div class="py-3 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <div class="font-semibold text-[#163A3A]">{{ $l->title }}</div>
                            <div class="text-xs font-appMono text-[#526568]">{{ $l->reference }} &middot; {{ ucfirst(str_replace('_', ' ', $l->type)) }} &middot; {{ strtoupper($l->status) }}</div>
                        </div>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('app.letters.pdf', $l) }}" target="_blank" class="px-3 py-1.5 rounded-[8px] border border-[#E2E8F0] hover:border-[#0F766E] text-[#163A3A] text-xs font-semibold">
                                <i class="fa-regular fa-file-pdf text-red-600 mr-1"></i>PDF
                            </a>
                            <a href="{{ route('public.sign.show', $l->signing_token) }}" target="_blank" class="px-3 py-1.5 rounded-[8px] bg-[#0F766E] hover:bg-[#0D9488] text-white text-xs font-semibold transition-colors">
                                {{ $l->status === 'signed' ? 'View Signed Audit' : 'Open E-Sign Link' }}
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
