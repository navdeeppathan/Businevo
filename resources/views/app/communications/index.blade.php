@extends('layouts.app')

@section('page_title', 'Communications & Automations')

@section('content')
<div class="grid lg:grid-cols-12 gap-6">
    <div class="lg:col-span-5 space-y-6">
        <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 space-y-3 shadow-sm" x-data="{ mode: 'single' }">
            <h2 class="font-semibold text-[#163A3A]">Send Email, Bulk Message or @Tag Note</h2>
            <form method="POST" action="{{ route('app.communications.send') }}" class="space-y-3 text-xs">
                @csrf
                <div class="flex gap-2">
                    <button type="button" @click="mode = 'single'" :class="mode === 'single' ? 'bg-[#0F766E] text-white' : 'bg-[#F4F8F8] text-[#526568] border border-[#E2E8F0]'" class="px-3 py-1.5 rounded-[8px] font-semibold transition-colors">Single Client</button>
                    <button type="button" @click="mode = 'bulk'" :class="mode === 'bulk' ? 'bg-[#0F766E] text-white' : 'bg-[#F4F8F8] text-[#526568] border border-[#E2E8F0]'" class="px-3 py-1.5 rounded-[8px] font-semibold transition-colors">Bulk Cohort</button>
                </div>
                <input type="hidden" name="mode" :value="mode">

                <div x-show="mode === 'single'">
                    <select name="client_id" class="w-full px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                        @foreach($clients as $c)<option value="{{ $c->id }}">{{ $c->company_name }}</option>@endforeach
                    </select>
                </div>

                <div x-show="mode === 'bulk'" style="display: none;">
                    <select name="filter_vat_quarter" class="w-full px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                        <option value="">All Clients</option>
                        <option value="December">VAT Quarter: December</option>
                        <option value="March">VAT Quarter: March</option>
                    </select>
                </div>

                <select name="channel" class="w-full px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                    <option value="email">Email (M365 / Gmail Sync)</option>
                    <option value="portal">Client Portal Message</option>
                    <option value="sms">SMS</option>
                    <option value="internal_note">Internal Colleague @Tag Note</option>
                </select>
                <input type="text" name="subject" required placeholder="Subject" class="w-full px-3 py-2 rounded border border-[#E2E8F0]">
                <textarea name="body" rows="4" required placeholder="Use @Sarah Jenkins to mention a colleague, or @{{company_name}} / @{{contact_name}} in bulk..." class="w-full px-3 py-2 rounded border border-[#E2E8F0]"></textarea>
                <input type="datetime-local" name="scheduled_at" class="w-full px-3 py-2 rounded border border-[#E2E8F0]">
                <button type="submit" class="w-full py-2.5 rounded-[8px] bg-[#0F766E] hover:bg-[#0D9488] text-white font-semibold transition-colors">Send / Schedule</button>
            </form>
        </div>

        <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 space-y-3 shadow-sm" x-data="{ newRule: false }">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-semibold text-[#163A3A]">Automation Rules</h2>
                <div class="flex items-center gap-2">
                    <button type="button" @click="newRule = !newRule" class="px-3 py-1.5 rounded-[6px] border border-[#0F766E] text-[#0F766E] hover:bg-[#CCFBF1]/30 text-[11px] font-semibold">
                        <i class="fa-solid fa-plus mr-1"></i> New Rule
                    </button>
                    <form method="POST" action="{{ route('app.automations.run') }}">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 rounded-[6px] bg-[#0F766E] hover:bg-[#0D9488] text-white text-[11px] font-semibold">Run Reminders Now</button>
                    </form>
                </div>
            </div>

            <form x-show="newRule" method="POST" action="{{ route('app.automations.store') }}" class="p-3.5 rounded-[8px] bg-[#F4F8F8] border border-[#E2E8F0] space-y-2 text-xs" style="display: none;">
                @csrf
                <input type="text" name="name" required placeholder="Rule Name (e.g. VAT 7-Day Reminder)" class="w-full px-3 py-1.5 rounded border border-[#E2E8F0] bg-white">
                <select name="trigger_event" required class="w-full px-3 py-1.5 rounded border border-[#E2E8F0] bg-white">
                    <option value="deadline_due">Trigger: Upcoming / Overdue Deadline</option>
                    <option value="document_missing">Trigger: Missing Client Document</option>
                    <option value="signature_pending">Trigger: Unsigned Engagement Letter</option>
                    <option value="tax_payment_due">Trigger: Tax Payment Due</option>
                </select>
                <input type="text" name="condition_summary" placeholder="Condition (e.g. 7 days before due date)" class="w-full px-3 py-1.5 rounded border border-[#E2E8F0] bg-white">
                <input type="text" name="template_subject" required placeholder="Reminder Subject" class="w-full px-3 py-1.5 rounded border border-[#E2E8F0] bg-white">
                <textarea name="template_body" rows="2" required placeholder="Reminder message body..." class="w-full px-3 py-1.5 rounded border border-[#E2E8F0] bg-white"></textarea>
                <button type="submit" class="w-full py-2 rounded-[6px] bg-[#0F766E] hover:bg-[#0D9488] text-white font-semibold">Save Automation Rule</button>
            </form>
            @foreach($rules as $rule)
                <div class="p-3 rounded border border-[#E2E8F0] flex items-center justify-between gap-3 text-xs">
                    <div>
                        <div class="font-semibold text-[#163A3A]">{{ $rule->name }}</div>
                        <div class="text-[#526568]">{{ $rule->condition_summary }} &middot; {{ $rule->runs_count }} runs</div>
                    </div>
                    <form method="POST" action="{{ route('app.automations.toggle', $rule) }}">
                        @csrf
                        <button type="submit" class="px-3 py-1 rounded-[6px] font-semibold transition-colors {{ $rule->is_active ? 'bg-[#CCFBF1] text-[#0F766E]' : 'bg-[#F4F8F8] border border-[#E2E8F0] text-[#526568]' }}">
                            {{ $rule->is_active ? 'Active' : 'Paused' }}
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>

    <div class="lg:col-span-7 bg-white rounded-[12px] border border-[#E2E8F0] p-6 space-y-3 shadow-sm">
        <h2 class="font-semibold text-[#163A3A]">Unified Message Timeline</h2>
        <div class="divide-y divide-[#E2E8F0]">
            @foreach($messages as $m)
                <div class="py-3.5 text-sm">
                    <div class="flex items-center justify-between">
                        <span class="font-semibold text-[#163A3A]">{{ $m->subject }}</span>
                        <span class="px-2 py-0.5 rounded font-appMono text-[11px] bg-[#F4F8F8] border border-[#E2E8F0] text-[#526568]">{{ $m->channel }} &middot; {{ $m->status }}</span>
                    </div>
                    <div class="text-xs text-[#94A3A8] mt-0.5">{{ $m->client?->company_name ?? 'Practice' }} &middot; By {{ $m->user?->name ?? 'System' }}</div>
                    <p class="text-xs text-[#526568] mt-1.5">{{ $m->body }}</p>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
