@extends('layouts.portal')

@section('content')
<div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-5 text-xs">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#E2E8F0] pb-3">
        <div>
            <h1 class="text-base font-bold text-[#172B4D]">Company &amp; Registration Profile</h1>
            <p class="text-[#64748B]">Need to update a detail? Send a quick request via Messages.</p>
        </div>
        <a href="{{ route('portal.messages') }}" class="px-3.5 py-1.5 rounded-[8px] border border-[#0F8B8D] text-[#0F8B8D] font-semibold">Request Update</a>
    </div>

    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <div><div class="text-[#64748B]">Company Name</div><div class="font-bold text-[#172B4D]">{{ $client->company_name }}</div></div>
        <div><div class="text-[#64748B]">Entity Type</div><div class="font-semibold text-[#172B4D]">{{ $client->business_type }}</div></div>
        <div><div class="text-[#64748B]">Company Number</div><div class="font-mono font-semibold text-[#172B4D]">{{ $client->company_number ?: '—' }}</div></div>
        <div><div class="text-[#64748B]">Incorporation Date</div><div class="font-mono text-[#172B4D]">{{ $client->incorporation_date?->format('d/m/Y') ?: '—' }}</div></div>
        <div><div class="text-[#64748B]">VAT Number</div><div class="font-mono text-[#172B4D]">{{ $client->vat_number ?: '—' }}</div></div>
        <div><div class="text-[#64748B]">UTR</div><div class="font-mono text-[#172B4D]">{{ $client->utr ?: '—' }}</div></div>
        <div class="sm:col-span-2 lg:col-span-3"><div class="text-[#64748B]">Registered Address</div><div class="text-[#172B4D]">{{ $client->address ?: '—' }}</div></div>
    </div>
</div>
@endsection
