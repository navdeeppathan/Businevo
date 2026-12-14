@extends('layouts.portal')

@section('content')
<div class="grid lg:grid-cols-2 gap-6 text-xs">
    <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-3">
        <h2 class="text-sm font-bold text-[#172B4D] border-b border-[#E2E8F0] pb-2">Statutory Filing Deadlines</h2>
        @forelse($statutoryDeadlines as $dl)
            <div class="p-3 rounded-[8px] border border-[#E2E8F0] flex items-center justify-between">
                <div>
                    <div class="font-semibold text-[#172B4D]">{{ $dl->title }}</div>
                    <div class="text-[#64748B]">Due {{ $dl->effectiveDueDate()->format('d M Y') }}</div>
                </div>
                <span class="px-2.5 py-0.5 rounded-full font-mono text-[10px] {{ $dl->status === 'completed' ? 'bg-[#0F8B8D]/10 text-[#0F8B8D]' : 'bg-red-50 text-red-700' }}">{{ strtoupper($dl->status) }}</span>
            </div>
        @empty
            <p class="text-[#64748B]">No statutory deadlines scheduled.</p>
        @endforelse
    </div>

    <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-3">
        <h2 class="text-sm font-bold text-[#172B4D] border-b border-[#E2E8F0] pb-2">Document &amp; Service Deadlines</h2>
        @forelse($submissionDeadlines as $dl)
            <div class="p-3 rounded-[8px] border border-[#E2E8F0] flex items-center justify-between">
                <div>
                    <div class="font-semibold text-[#172B4D]">{{ $dl->title }}</div>
                    <div class="text-[#64748B]">Due {{ $dl->effectiveDueDate()->format('d M Y') }}</div>
                </div>
                <span class="px-2.5 py-0.5 rounded-full font-mono text-[10px] {{ $dl->status === 'completed' ? 'bg-[#0F8B8D]/10 text-[#0F8B8D]' : 'bg-amber-50 text-amber-800' }}">{{ strtoupper($dl->status) }}</span>
            </div>
        @empty
            <p class="text-[#64748B]">No document submission deadlines scheduled.</p>
        @endforelse
    </div>
</div>
@endsection
