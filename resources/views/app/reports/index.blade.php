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

    {{-- #22 AI-Generated Practice Status & Statistics --}}
    <div class="bg-[#073B3A] text-white rounded-[12px] p-6 shadow-sm space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <div class="text-[10px] font-appMono uppercase tracking-wider text-[#CCFBF1]/80">AI Practice Status &amp; Statistics &middot; {{ $aiSummary['source'] }}</div>
                <h2 class="text-base font-bold mt-0.5">{{ $aiSummary['headline'] }}</h2>
            </div>
            <span class="px-3 py-1 rounded-full bg-[#0F766E] font-appMono font-bold text-xs">Health {{ $aiSummary['health_score'] }}/100</span>
        </div>
        <ul class="list-disc pl-5 space-y-1 text-[#CCFBF1]/90">
            @foreach($aiSummary['insights'] as $insight)
                <li>{{ $insight }}</li>
            @endforeach
        </ul>
    </div>

    {{-- #18 Workflow Bottleneck Visibility --}}
    <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-3">
        <h2 class="text-sm font-bold text-[#172B4D]">Performance &amp; Bottleneck Breakdown by Job Phase</h2>
        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-3">
            @foreach(\App\Models\PracticeJob::PHASES as $pKey => $pLabel)
                <div class="p-3 rounded-[8px] bg-[#F7F9FC] border border-[#E2E8F0] text-center">
                    <div class="text-[10px] text-[#64748B] truncate">{{ $pLabel }}</div>
                    <div class="text-lg font-bold text-[#172B4D] mt-0.5">{{ $phaseBottlenecks[$pKey] ?? 0 }}</div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- #21 Employee Engagement & Utilization Report --}}
    <div class="bg-white rounded-[12px] border border-[#E2E8F0] overflow-hidden shadow-sm">
        <div class="px-6 py-4 border-b border-[#E2E8F0] flex items-center justify-between">
            <h2 class="text-sm font-bold text-[#172B4D]">Employee Engagement &amp; Capacity Report</h2>
            <span class="text-[11px] text-[#64748B]">{{ $staffMetrics->count() }} team member(s)</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-[#F7F9FC] border-b border-[#E2E8F0] font-appMono text-[#64748B] uppercase">
                    <tr>
                        <th class="p-3.5">Staff Member</th>
                        <th class="p-3.5">Role</th>
                        <th class="p-3.5">Open Jobs</th>
                        <th class="p-3.5">Overdue</th>
                        <th class="p-3.5">Completed</th>
                        <th class="p-3.5">Logged / Billable</th>
                        <th class="p-3.5">Utilization</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    @foreach($staffMetrics as $sm)
                        <tr>
                            <td class="p-3.5 font-semibold text-[#172B4D]">{{ $sm['name'] }}</td>
                            <td class="p-3.5 text-[#64748B]">{{ $sm['role'] }}</td>
                            <td class="p-3.5 font-mono">{{ $sm['open_jobs'] }}</td>
                            <td class="p-3.5 font-mono {{ $sm['overdue_jobs'] > 0 ? 'text-red-600 font-bold' : 'text-[#64748B]' }}">{{ $sm['overdue_jobs'] }}</td>
                            <td class="p-3.5 font-mono text-[#0F8B8D]">{{ $sm['completed_jobs'] }}</td>
                            <td class="p-3.5 font-mono">{{ $sm['total_hours'] }}h / {{ $sm['billable_hours'] }}h</td>
                            <td class="p-3.5 font-mono font-semibold">{{ $sm['utilization'] }}%</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
