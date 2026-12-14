@extends('layouts.portal')

@section('content')
<div class="space-y-6 text-xs">
    <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-4">
        <h1 class="text-base font-bold text-[#172B4D]">My Engaged Services</h1>
        @forelse($engagements as $eng)
            <div class="p-4 rounded-[10px] border border-[#E2E8F0] space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="font-bold text-sm text-[#172B4D]">{{ $eng->service_name }}</span>
                        <span class="font-mono text-[11px] text-[#64748B] ml-2">({{ $eng->reference }})</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="font-mono font-bold text-[#0F8B8D]">&pound;{{ number_format((float) $eng->total_fee, 2) }} ({{ str_replace('_', ' ', $eng->billing_frequency) }})</span>
                        <span class="px-2 py-0.5 rounded-full font-mono text-[10px] {{ $eng->status === 'active' ? 'bg-[#0F8B8D]/10 text-[#0F8B8D]' : 'bg-amber-50 text-amber-800' }}">{{ strtoupper($eng->status) }}</span>
                    </div>
                </div>
                @if($eng->scope_of_work)
                    <p class="text-[#64748B]">{{ $eng->scope_of_work }}</p>
                @endif
            </div>
        @empty
            <p class="text-[#64748B]">No services engaged yet.</p>
        @endforelse
    </div>

    <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-4">
        <h2 class="text-base font-bold text-[#172B4D]">Work Progress</h2>
        @forelse($jobs as $job)
            <div class="p-4 rounded-[10px] border border-[#E2E8F0] space-y-2">
                <div class="flex items-center justify-between">
                    <span class="font-bold text-[#172B4D]">{{ $job->title }}</span>
                    <span class="px-2.5 py-0.5 rounded-full bg-[#0F8B8D]/10 text-[#0F8B8D] font-mono text-[10px]">{{ \App\Models\PracticeJob::PHASES[$job->phase] ?? $job->phase }}</span>
                </div>
                @if($job->checklists->isNotEmpty())
                    <div class="flex flex-wrap gap-2 pt-1">
                        @foreach($job->checklists as $step)
                            <span class="px-2.5 py-1 rounded bg-[#F7F9FC] border border-[#E2E8F0] {{ $step->is_completed ? 'text-[#0F8B8D] font-semibold' : 'text-[#64748B]' }}">
                                <i class="fa-regular {{ $step->is_completed ? 'fa-circle-check' : 'fa-circle' }} mr-1"></i> {{ $step->label }}
                            </span>
                        @endforeach
                    </div>
                @endif
            </div>
        @empty
            <p class="text-[#64748B]">No active tasks yet.</p>
        @endforelse
    </div>
</div>
@endsection
