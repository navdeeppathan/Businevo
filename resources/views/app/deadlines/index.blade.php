@extends('layouts.app')

@section('page_title', 'Deadlines & Compliance Calendar')

@section('page_header_left')
    <div class="flex items-center gap-2 text-[15px]">
        <span class="font-bold text-[#172B4D]">Deadlines &amp; Compliance Calendar</span>
        <span class="text-[#64748B] text-xs">&middot; Statutory vs Internal Deadlines</span>
    </div>
@endsection

@section('content')
<div class="space-y-6 text-xs">
    <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-4 flex flex-wrap items-center justify-between gap-3 shadow-sm">
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('app.deadlines.index') }}" class="px-3.5 py-1.5 rounded-[8px] font-semibold {{ !$activeCategory ? 'bg-[#172B4D] text-white' : 'bg-[#F7F9FC] text-[#64748B] border border-[#E2E8F0]' }}">All Deadlines ({{ $deadlines->count() }})</a>
            <a href="{{ route('app.deadlines.index', ['category' => 'statutory']) }}" class="px-3.5 py-1.5 rounded-[8px] font-semibold {{ $activeCategory === 'statutory' ? 'bg-red-600 text-white' : 'bg-[#F7F9FC] text-[#64748B] border border-[#E2E8F0]' }}">Statutory Only</a>
            <a href="{{ route('app.deadlines.index', ['category' => 'internal_processing']) }}" class="px-3.5 py-1.5 rounded-[8px] font-semibold {{ $activeCategory === 'internal_processing' ? 'bg-[#0F8B8D] text-white' : 'bg-[#F7F9FC] text-[#64748B] border border-[#E2E8F0]' }}">Internal Processing</a>
            <a href="{{ route('app.deadlines.index', ['category' => 'client_document']) }}" class="px-3.5 py-1.5 rounded-[8px] font-semibold {{ $activeCategory === 'client_document' ? 'bg-[#0F8B8D] text-white' : 'bg-[#F7F9FC] text-[#64748B] border border-[#E2E8F0]' }}">Client Documents</a>
        </div>
    </div>

    <div class="grid lg:grid-cols-2 gap-6">
        {{-- Statutory Deadlines --}}
        <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-5 shadow-sm space-y-3">
            <div class="flex items-center justify-between border-b border-[#E2E8F0] pb-2">
                <h2 class="text-sm font-bold text-[#172B4D] flex items-center gap-2">
                    <i class="fa-solid fa-landmark text-red-600"></i> Statutory Deadlines
                </h2>
                <span class="px-2 py-0.5 rounded-full bg-red-50 text-red-700 font-semibold">{{ $statutoryDeadlines->count() }}</span>
            </div>
            @forelse($statutoryDeadlines as $dl)
                <div class="p-3 rounded-[8px] border border-[#E2E8F0] flex items-center justify-between gap-3">
                    <div>
                        <div class="font-semibold text-[#172B4D]">{{ $dl->title }}</div>
                        <div class="text-[#64748B]">{{ $dl->client?->company_name }} &middot; Due {{ $dl->effectiveDueDate()->format('d M Y') }}</div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded-full font-mono text-[10px] {{ $dl->status === 'completed' ? 'bg-[#0F8B8D]/10 text-[#0F8B8D]' : 'bg-red-50 text-red-700' }}">{{ strtoupper($dl->status) }}</span>
                        @if($dl->status !== 'completed')
                            <form method="POST" action="{{ route('app.clients.deadlines.complete', [$dl->client_id, $dl->id]) }}">
                                @csrf
                                <button type="submit" class="px-2.5 py-1 rounded bg-[#0F8B8D] text-white font-semibold">Done</button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <p class="text-[#64748B] py-4">No statutory deadlines scheduled yet. Activate a client service engagement with statutory deadlines.</p>
            @endforelse
        </div>

        {{-- Internal & Client Document Deadlines --}}
        <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-5 shadow-sm space-y-3">
            <div class="flex items-center justify-between border-b border-[#E2E8F0] pb-2">
                <h2 class="text-sm font-bold text-[#172B4D] flex items-center gap-2">
                    <i class="fa-regular fa-calendar-check text-[#0F8B8D]"></i> Internal &amp; Client Document Deadlines
                </h2>
                <span class="px-2 py-0.5 rounded-full bg-[#0F8B8D]/10 text-[#0F8B8D] font-semibold">{{ $internalDeadlines->count() }}</span>
            </div>
            @forelse($internalDeadlines as $dl)
                <div class="p-3 rounded-[8px] border border-[#E2E8F0] flex items-center justify-between gap-3">
                    <div>
                        <div class="font-semibold text-[#172B4D]">{{ $dl->title }}</div>
                        <div class="text-[#64748B]">{{ $dl->client?->company_name }} &middot; {{ \App\Models\ServiceDeadline::CATEGORIES[$dl->deadline_category] ?? $dl->deadline_category }} &middot; Due {{ $dl->effectiveDueDate()->format('d M Y') }}</div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded-full font-mono text-[10px] {{ $dl->status === 'completed' ? 'bg-[#0F8B8D]/10 text-[#0F8B8D]' : 'bg-amber-50 text-amber-800' }}">{{ strtoupper($dl->status) }}</span>
                        @if($dl->status !== 'completed')
                            <form method="POST" action="{{ route('app.clients.deadlines.complete', [$dl->client_id, $dl->id]) }}">
                                @csrf
                                <button type="submit" class="px-2.5 py-1 rounded bg-[#0F8B8D] text-white font-semibold">Done</button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <p class="text-[#64748B] py-4">No internal or client document deadlines yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
