@extends('layouts.portal')

@section('content')
<div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-4 text-xs">
    <h1 class="text-base font-bold text-[#172B4D]">Engagement Letters &amp; Agreements</h1>
    @forelse($letters as $letter)
        <div class="p-4 rounded-[10px] border border-[#E2E8F0] space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <div class="font-bold text-sm text-[#172B4D]">{{ $letter->title }}</div>
                    <div class="font-mono text-[11px] text-[#64748B]">{{ $letter->reference }} &middot; &pound;{{ number_format((float) $letter->annual_fee, 2) }}/yr</div>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('portal.agreements.pdf', $letter) }}" target="_blank" class="px-2.5 py-1 rounded-[6px] border border-[#E2E8F0] hover:border-[#0F8B8D] text-[#172B4D] font-semibold">
                        <i class="fa-regular fa-file-pdf text-red-600 mr-1"></i>Download PDF
                    </a>
                    <span class="px-2.5 py-0.5 rounded-full font-mono text-[10px] {{ $letter->status === 'signed' ? 'bg-[#0F8B8D]/10 text-[#0F8B8D]' : 'bg-amber-50 text-amber-800' }}">
                        {{ strtoupper($letter->status) }}
                    </span>
                </div>
            </div>

            <div class="p-3 rounded bg-[#F7F9FC] border border-[#E2E8F0] text-[#334155]">
                {!! $letter->body_html !!}
            </div>

            @if($letter->status === 'signed')
                <div class="p-3 rounded-[8px] bg-[#0F8B8D]/10 border border-[#0F8B8D]/30 text-[#172B4D] space-y-1">
                    <div class="font-semibold text-[#0F8B8D]">
                        <i class="fa-solid fa-circle-check mr-1"></i> Signed by {{ $letter->signed_by }} ({{ ucfirst($letter->signature_type ?? 'typed') }}) on {{ $letter->signed_at?->format('d M Y H:i') }}
                    </div>
                    <div class="text-[11px] text-[#64748B]">Your signed PDF copy is ready via the Download PDF button above.</div>
                </div>
            @else
                <x-e-sign-pad :action="route('portal.agreements.sign', $letter)" :default-name="$portalUser->name" submit-label="Sign Electronically" button-class="px-4 py-2 rounded-[8px] bg-[#0F8B8D] hover:bg-[#0c7476] text-white font-semibold" />
            @endif
        </div>
    @empty
        <p class="text-[#64748B]">No engagement letters or agreements yet.</p>
    @endforelse
</div>
@endsection
