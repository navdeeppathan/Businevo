@extends('layouts.app')

@section('page_header_left')
    <div class="flex items-center gap-2 text-[15px]">
        <a href="{{ route('app.jobs.index') }}" class="text-[#526568] hover:text-[#0F766E]"><i class="fa-solid fa-arrow-left"></i></a>
        <span class="font-semibold text-[#163A3A]">Work &amp; Deadline Calendar &mdash; {{ $monthStart->format('F Y') }}</span>
    </div>
@endsection

@section('content')
<div class="space-y-4 text-xs">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <a href="{{ route('app.jobs.calendar', ['month' => $monthStart->copy()->subMonth()->format('Y-m')]) }}" class="px-3 py-1.5 rounded-[6px] bg-white border border-[#E2E8F0] hover:border-[#0F766E] font-medium">&larr; Prev</a>
            <a href="{{ route('app.jobs.calendar', ['month' => now()->format('Y-m')]) }}" class="px-3 py-1.5 rounded-[6px] bg-white border border-[#E2E8F0] hover:border-[#0F766E] font-medium">Today</a>
            <a href="{{ route('app.jobs.calendar', ['month' => $monthStart->copy()->addMonth()->format('Y-m')]) }}" class="px-3 py-1.5 rounded-[6px] bg-white border border-[#E2E8F0] hover:border-[#0F766E] font-medium">Next &rarr;</a>
        </div>
        <a href="{{ route('app.jobs.index') }}" class="px-3.5 py-1.5 rounded-[6px] btn-teal-primary font-semibold">Kanban Board View</a>
    </div>

    <div class="bg-white rounded-[12px] border border-[#E2E8F0] overflow-hidden shadow-sm">
        <div class="grid grid-cols-7 bg-[#F4F8F8] border-b border-[#E2E8F0] text-center font-semibold text-[#163A3A] py-2">
            @foreach(['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $dow)
                <div>{{ $dow }}</div>
            @endforeach
        </div>
        <div class="grid grid-cols-7 divide-x divide-y divide-[#E2E8F0]">
            @php
                $leadingBlanks = ($monthStart->dayOfWeekIso - 1);
                $daysInMonth = $monthStart->daysInMonth;
            @endphp
            @for($b = 0; $b < $leadingBlanks; $b++)
                <div class="min-h-[100px] bg-slate-50/50 p-2"></div>
            @endfor
            @for($day = 1; $day <= $daysInMonth; $day++)
                @php
                    $dateStr = $monthStart->copy()->day($day)->toDateString();
                    $dayJobs = $jobsByDate[$dateStr] ?? collect();
                    $dayDeadlines = $deadlinesByDate[$dateStr] ?? collect();
                @endphp
                <div class="min-h-[100px] p-2 space-y-1 {{ $dateStr === now()->toDateString() ? 'bg-[#CCFBF1]/20' : '' }}">
                    <div class="font-bold text-[11px] {{ $dateStr === now()->toDateString() ? 'text-[#0F766E]' : 'text-[#526568]' }}">{{ $day }}</div>
                    @foreach($dayJobs as $job)
                        <div class="px-1.5 py-0.5 rounded bg-[#0F766E]/10 text-[#0F766E] truncate" title="{{ $job->title }}">
                            <i class="fa-solid fa-briefcase mr-1 text-[9px]"></i>{{ $job->title }}
                        </div>
                    @endforeach
                    @foreach($dayDeadlines as $dl)
                        <div class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-800 truncate" title="{{ $dl->title }}">
                            <i class="fa-regular fa-clock mr-1 text-[9px]"></i>{{ $dl->title }}
                        </div>
                    @endforeach
                </div>
            @endfor
        </div>
    </div>
</div>
@endsection
