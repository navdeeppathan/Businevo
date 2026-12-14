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
                <span class="px-2.5 py-0.5 rounded-full font-mono text-[10px] {{ $letter->status === 'signed' ? 'bg-[#0F8B8D]/10 text-[#0F8B8D]' : 'bg-amber-50 text-amber-800' }}">
                    {{ strtoupper($letter->status) }}
                </span>
            </div>

            <div class="p-3 rounded bg-[#F7F9FC] border border-[#E2E8F0] text-[#334155]">
                {!! $letter->body_html !!}
            </div>

            @if($letter->status === 'signed')
                <div class="text-[#0F8B8D] font-semibold">
                    <i class="fa-solid fa-circle-check mr-1"></i> Signed by {{ $letter->signed_by }} on {{ $letter->signed_at?->format('d M Y H:i') }}
                </div>
            @else
                <form method="POST" action="{{ route('portal.agreements.sign', $letter) }}" class="grid sm:grid-cols-3 gap-3 items-end pt-2 border-t border-[#E2E8F0]">
                    @csrf
                    <div>
                        <label class="block font-semibold text-[#172B4D] mb-1">Full Name (E-Signature)</label>
                        <input type="text" name="signed_by" value="{{ $portalUser->name }}" required class="w-full px-3 py-1.5 rounded border border-[#E2E8F0]">
                    </div>
                    <label class="inline-flex items-center gap-2 pb-2 cursor-pointer">
                        <input type="checkbox" name="agree_terms" value="1" required class="accent-[#0F8B8D]">
                        <span>I agree to the engagement terms</span>
                    </label>
                    <button type="submit" class="px-4 py-2 rounded-[8px] bg-[#0F8B8D] hover:bg-[#0c7476] text-white font-semibold">Sign Electronically</button>
                </form>
            @endif
        </div>
    @empty
        <p class="text-[#64748B]">No engagement letters or agreements yet.</p>
    @endforelse
</div>
@endsection
