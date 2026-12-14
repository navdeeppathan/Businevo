@extends('layouts.portal')

@section('content')
<div class="grid lg:grid-cols-12 gap-6 text-xs">
    <div class="lg:col-span-5 bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-4">
        <h2 class="text-base font-bold text-[#172B4D]">Message Your Accounting Team</h2>
        <form method="POST" action="{{ route('portal.messages.send') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block font-semibold text-[#172B4D] mb-1">Subject</label>
                <input type="text" name="subject" required placeholder="Question about VAT or documents" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">
            </div>
            <div>
                <label class="block font-semibold text-[#172B4D] mb-1">Message</label>
                <textarea name="body" rows="4" required placeholder="Type your message..." class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]"></textarea>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-[8px] bg-[#0F8B8D] hover:bg-[#0c7476] text-white font-semibold">Send Message</button>
        </form>
    </div>

    <div class="lg:col-span-7 bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-3">
        <h2 class="text-base font-bold text-[#172B4D]">Message History</h2>
        <div class="divide-y divide-[#E2E8F0]">
            @forelse($messages as $msg)
                <div class="py-3">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-[#172B4D]">{{ $msg->subject }}</span>
                        <span class="font-mono text-[10px] text-[#64748B]">{{ $msg->created_at?->format('d M Y H:i') }}</span>
                    </div>
                    <p class="text-[#334155] mt-1">{{ $msg->body }}</p>
                </div>
            @empty
                <p class="text-[#64748B] py-4">No messages yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
