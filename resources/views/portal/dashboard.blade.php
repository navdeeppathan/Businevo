@extends('layouts.portal')

@section('content')
<div class="space-y-6 text-xs">
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="{{ route('portal.documents') }}" class="bg-white rounded-[12px] border border-[#E2E8F0] p-5 shadow-sm hover:border-[#0F8B8D] transition-colors">
            <div class="text-[#64748B] font-mono uppercase text-[10px]">Pending Document Uploads</div>
            <div class="text-2xl font-bold mt-1 {{ $pendingDocs > 0 ? 'text-amber-600' : 'text-[#0F8B8D]' }}">{{ $pendingDocs }}</div>
        </a>
        <a href="{{ route('portal.agreements') }}" class="bg-white rounded-[12px] border border-[#E2E8F0] p-5 shadow-sm hover:border-[#0F8B8D] transition-colors">
            <div class="text-[#64748B] font-mono uppercase text-[10px]">Agreements to Sign</div>
            <div class="text-2xl font-bold mt-1 {{ $unsignedLetters > 0 ? 'text-amber-600' : 'text-[#0F8B8D]' }}">{{ $unsignedLetters }}</div>
        </a>
        <a href="{{ route('portal.services') }}" class="bg-white rounded-[12px] border border-[#E2E8F0] p-5 shadow-sm hover:border-[#0F8B8D] transition-colors">
            <div class="text-[#64748B] font-mono uppercase text-[10px]">Engaged Services</div>
            <div class="text-2xl font-bold text-[#172B4D] mt-1">{{ $engagements->count() }}</div>
        </a>
        <a href="{{ route('portal.invoices') }}" class="bg-white rounded-[12px] border border-[#E2E8F0] p-5 shadow-sm hover:border-[#0F8B8D] transition-colors">
            <div class="text-[#64748B] font-mono uppercase text-[10px]">Outstanding Invoices</div>
            <div class="text-2xl font-bold text-[#172B4D] mt-1">&pound;{{ number_format($unpaidInvoices, 2) }}</div>
        </a>
    </div>

    <div class="grid lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-3">
            <div class="flex items-center justify-between border-b border-[#E2E8F0] pb-2">
                <h2 class="text-sm font-bold text-[#172B4D]">Upcoming Deadlines</h2>
                <a href="{{ route('portal.deadlines') }}" class="text-[#0F8B8D] font-semibold hover:underline">View all &rsaquo;</a>
            </div>
            @forelse($upcomingDeadlines as $dl)
                <div class="p-3 rounded-[8px] border border-[#E2E8F0] flex items-center justify-between">
                    <div>
                        <div class="font-semibold text-[#172B4D]">{{ $dl->title }}</div>
                        <div class="text-[#64748B]">{{ \App\Models\ServiceDeadline::CATEGORIES[$dl->deadline_category] ?? $dl->deadline_category }}</div>
                    </div>
                    <span class="font-mono font-semibold {{ $dl->effectiveDueDate()->isPast() ? 'text-red-600' : 'text-[#0F8B8D]' }}">{{ $dl->effectiveDueDate()->format('d M Y') }}</span>
                </div>
            @empty
                <p class="text-[#64748B] py-4">No upcoming deadlines at the moment.</p>
            @endforelse
        </div>

        <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-4">
            <h2 class="text-sm font-bold text-[#172B4D] border-b border-[#E2E8F0] pb-2">Your Accounting Team</h2>
            <div>
                <div class="font-bold text-[#172B4D] text-sm">{{ $tenant->name }}</div>
                @if($client->manager)
                    <div class="mt-2 text-[#64748B]">
                        <div><strong>Account Manager:</strong> {{ $client->manager->name }}</div>
                        <div>{{ $client->manager->email }}</div>
                    </div>
                @endif
            </div>
            <a href="{{ route('portal.messages') }}" class="block text-center py-2 rounded-[8px] bg-[#0F8B8D] hover:bg-[#0c7476] text-white font-semibold">
                Send a Message
            </a>
        </div>
    </div>
</div>
@endsection
