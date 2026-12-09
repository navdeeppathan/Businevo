@extends('layouts.app')

@section('page_title', 'Practice Reports & Analytics')

@section('page_header_left')
    <div class="flex items-center gap-2 text-[15px]">
        <span class="font-bold text-[#172B4D]">Reports &amp; Business Analytics</span>
    </div>
@endsection

@section('content')
<div class="space-y-6 text-xs">
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-5 shadow-sm">
            <div class="text-[#64748B] font-mono uppercase text-[11px]">Clients (Active / Total)</div>
            <div class="text-2xl font-bold text-[#172B4D] mt-1">{{ $activeClientsCount }} / {{ $clientsCount }}</div>
        </div>
        <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-5 shadow-sm">
            <div class="text-[#64748B] font-mono uppercase text-[11px]">Active Engagement Revenue</div>
            <div class="text-2xl font-bold text-[#0F8B8D] mt-1">&pound;{{ number_format($activeAnnualRevenue, 2) }}</div>
        </div>
        <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-5 shadow-sm">
            <div class="text-[#64748B] font-mono uppercase text-[11px]">Collected / Outstanding Invoices</div>
            <div class="text-2xl font-bold text-[#172B4D] mt-1">&pound;{{ number_format($paidInvoices, 0) }} <span class="text-sm font-normal text-amber-700">/ &pound;{{ number_format($outstandingInvoices, 0) }}</span></div>
        </div>
        <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-5 shadow-sm">
            <div class="text-[#64748B] font-mono uppercase text-[11px]">Billable Hours Logged</div>
            <div class="text-2xl font-bold text-[#172B4D] mt-1">{{ number_format($billableMinutes / 60, 1) }} hrs</div>
        </div>
    </div>

    <div class="grid lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-3">
            <h2 class="text-sm font-bold text-[#172B4D]">Operational Delivery</h2>
            <div class="grid grid-cols-2 gap-3">
                <div class="p-4 rounded-[8px] bg-[#F7F9FC] border border-[#E2E8F0]">
                    <div class="text-[#64748B]">Open Jobs</div>
                    <div class="text-xl font-bold text-[#172B4D]">{{ $openJobs }}</div>
                </div>
                <div class="p-4 rounded-[8px] bg-[#F7F9FC] border border-[#E2E8F0]">
                    <div class="text-[#64748B]">Completed Jobs</div>
                    <div class="text-xl font-bold text-[#0F8B8D]">{{ $completedJobs }}</div>
                </div>
                <div class="p-4 rounded-[8px] bg-[#F7F9FC] border border-[#E2E8F0]">
                    <div class="text-[#64748B]">Pending Client Docs</div>
                    <div class="text-xl font-bold text-amber-700">{{ $pendingDocs }}</div>
                </div>
                <div class="p-4 rounded-[8px] bg-[#F7F9FC] border border-[#E2E8F0]">
                    <div class="text-[#64748B]">Verified Client Docs</div>
                    <div class="text-xl font-bold text-[#0F8B8D]">{{ $verifiedDocs }}</div>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-3">
            <h2 class="text-sm font-bold text-[#172B4D]">Recent Service Engagements</h2>
            <div class="divide-y divide-[#E2E8F0]">
                @forelse($engagements->take(6) as $eng)
                    <div class="py-2.5 flex items-center justify-between">
                        <div>
                            <div class="font-semibold text-[#172B4D]">{{ $eng->service_name }}</div>
                            <div class="font-mono text-[11px] text-[#64748B]">{{ $eng->reference }} &middot; {{ ucfirst($eng->status) }}</div>
                        </div>
                        <span class="font-mono font-bold text-[#0F8B8D]">&pound;{{ number_format($eng->total_fee, 2) }}</span>
                    </div>
                @empty
                    <p class="text-[#64748B] py-4">No client service engagements yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
