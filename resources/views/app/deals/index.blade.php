@extends('layouts.app')

@section('page_header_left')
    <div class="flex items-center gap-2 text-[15px]">
        <span class="font-semibold text-[#163A3A]">Deals</span>
        <span class="text-[#94A3A8] text-xs">&middot; {{ $openCount }} open deals &middot; &pound;{{ number_format($openAnnualSum, 0) }} annually</span>
    </div>
@endsection

@section('content')
<div x-data="dealsBoard({{ request()->boolean('new') ? 'true' : 'false' }})" class="space-y-4">
    {{-- Top Deals Action Bar --}}
    <div class="flex flex-wrap items-center justify-between gap-3 text-xs">
        <div class="inline-flex rounded-[8px] border border-[#E2E8F0] bg-white overflow-hidden">
            <button type="button" @click="autoRefresh = !autoRefresh"
                    :class="autoRefresh ? 'border-r border-[#E2E8F0] text-[#0F766E]' : 'border-r border-[#E2E8F0] text-[#526568]'"
                    class="px-3 py-1.5 font-medium inline-flex items-center gap-1.5">
                <i class="fa-solid fa-rotate"></i>
                <span x-text="autoRefresh ? 'Disable auto-refresh (next in ' + formatCountdown() + ')' : 'Enable auto-refresh'"></span>
            </button>
            <a href="{{ route('app.deals.index') }}" class="px-3 py-1.5 font-medium text-[#0F766E] hover:bg-[#F4F8F8] transition-colors">Refresh now</a>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" @click="compactCards = !compactCards" class="px-3 py-1.5 rounded-[8px] bg-white border border-[#E2E8F0] text-[#526568] hover:bg-[#F4F8F8] font-medium inline-flex items-center gap-1.5 transition-colors">
                <i class="fa-regular fa-rectangle-list"></i> Card layout <i class="fa-solid fa-chevron-down text-[9px]"></i>
            </button>
            <a href="{{ route('app.deals.export') }}" class="px-3 py-1.5 rounded-[8px] bg-white border border-[#E2E8F0] text-[#526568] hover:bg-[#F4F8F8] font-medium inline-flex items-center gap-1.5 transition-colors">
                <i class="fa-solid fa-file-export"></i> Export
            </a>
            <a href="{{ route('app.proposals.index') }}" class="px-3 py-1.5 rounded-[8px] bg-white border border-[#E2E8F0] text-[#526568] hover:bg-[#F4F8F8] font-medium inline-flex items-center gap-1.5 transition-colors">
                <i class="fa-regular fa-file-lines"></i> Reports <i class="fa-solid fa-chevron-down text-[9px]"></i>
            </a>
            <button type="button" @click="createModal = true" class="px-3.5 py-1.5 rounded-[8px] bg-[#0F766E] hover:bg-[#0D9488] text-white font-semibold inline-flex items-center gap-1.5 transition-colors">
                <i class="fa-solid fa-plus"></i> Create deal
            </button>
        </div>
    </div>

    {{-- Pipeline Info Notice Banner --}}
    <div class="p-3.5 rounded-[8px] bg-[#CCFBF1]/45 border border-[#14B8A6]/40 text-[#163A3A] text-xs flex items-start gap-2">
        <i class="fa-solid fa-circle-info text-[#0F766E] mt-0.5"></i>
        <span>The Deals board enables you to create and track work opportunities within your firm and forms part of the Businevo Pipeline module.</span>
    </div>

    {{-- Main Split: Left Filters & Ordering Sidebar + Right Kanban / Empty State --}}
    <div class="flex flex-col lg:flex-row gap-5 items-start">
        {{-- Left Filters & Ordering Card --}}
        <aside class="w-full lg:w-64 shrink-0 bg-white rounded-[12px] border border-[#E2E8F0] p-4 space-y-4 text-xs shadow-sm" x-show="filtersSidebar">
            <button type="button" @click="filtersSidebar = false" class="text-[#526568] hover:text-[#163A3A] font-medium inline-flex items-center gap-1">
                <i class="fa-solid fa-chevron-left text-[10px]"></i> Filters &amp; ordering
            </button>

            <div class="space-y-1.5 text-[#526568]">
                <div class="font-semibold text-[#163A3A]">Order by:</div>
                <label class="flex items-center gap-2"><input type="checkbox" checked class="accent-[#0F766E]"> <i class="fa-solid fa-grip-vertical text-[#94A3A8]"></i> Next follow up</label>
                <label class="flex items-center gap-2"><input type="checkbox" checked class="accent-[#0F766E]"> <i class="fa-solid fa-grip-vertical text-[#94A3A8]"></i> Closing date</label>
                <label class="flex items-center gap-2"><input type="checkbox" checked class="accent-[#0F766E]"> <i class="fa-solid fa-grip-vertical text-[#94A3A8]"></i> Created date</label>
                <label class="flex items-center gap-2"><input type="checkbox" checked class="accent-[#0F766E]"> <i class="fa-solid fa-grip-vertical text-[#94A3A8]"></i> Priority</label>
            </div>

            <div>
                <label class="block font-semibold text-[#163A3A] mb-1">Group by:</label>
                <select class="w-full px-2.5 py-1.5 rounded border border-[#E2E8F0] bg-white">
                    <option>Current stage</option>
                    <option>Deal owner</option>
                    <option>Priority</option>
                </select>
            </div>

            <form method="GET" action="{{ route('app.deals.index') }}" class="pt-3 border-t border-[#E2E8F0] space-y-3">
                <div class="font-bold text-sm text-[#163A3A] flex items-center gap-1.5">
                    <i class="fa-solid fa-filter text-[#0F766E]"></i> Filters
                </div>

                <div>
                    <label class="block text-[#526568] mb-1">Closing date before or equal to:</label>
                    <input type="date" name="close_before" value="{{ request('close_before') }}" class="w-full px-2.5 py-1.5 rounded border border-[#E2E8F0]">
                </div>

                <div>
                    <label class="block text-[#526568] mb-1">Follow up date before or equal to:</label>
                    <input type="date" name="follow_before" value="{{ request('follow_before') }}" class="w-full px-2.5 py-1.5 rounded border border-[#E2E8F0]">
                </div>

                <div>
                    <label class="block text-[#526568] mb-1">Search client or deal names:</label>
                    <div class="flex gap-1">
                        <input type="text" name="q" value="{{ request('q') }}" class="flex-1 px-2.5 py-1.5 rounded border border-[#E2E8F0]">
                        <a href="{{ route('app.deals.index') }}" class="px-2 py-1.5 rounded border border-[#E2E8F0] text-[#526568] hover:bg-[#F4F8F8]" title="Clear"><i class="fa-solid fa-delete-left"></i></a>
                    </div>
                </div>

                <div>
                    <label class="block text-[#526568] mb-1">Deal owner:</label>
                    <select name="assigned_to" class="w-full px-2.5 py-1.5 rounded border border-[#E2E8F0] bg-white">
                        <option value="">All deal owners</option>
                        @foreach($users as $u)<option value="{{ $u->id }}" @selected(request('assigned_to') == $u->id)>{{ $u->name }}</option>@endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[#526568] mb-1">Stage:</label>
                    <select name="stage" class="w-full px-2.5 py-1.5 rounded border border-[#E2E8F0] bg-white">
                        <option value="">all stages</option>
                        @foreach($stages as $k => $lbl)<option value="{{ $k }}" @selected(request('stage') === $k)>{{ $lbl }}</option>@endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[#526568] mb-1">Client type:</label>
                    <select name="client_type" class="w-full px-2.5 py-1.5 rounded border border-[#E2E8F0] bg-white">
                        <option value="">All client types</option>
                        <option @selected(request('client_type') === 'Limited Company')>Limited Company</option>
                        <option @selected(request('client_type') === 'Sole Trader')>Sole Trader</option>
                        <option @selected(request('client_type') === 'Partnership')>Partnership</option>
                        <option @selected(request('client_type') === 'Landlord')>Landlord</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[#526568] mb-1">Annual Value:</label>
                    <div class="space-y-1.5">
                        <div class="flex items-center gap-2"><span class="w-8 text-[#526568]">Min</span><input type="number" name="min_value" value="{{ request('min_value') }}" placeholder="No minimum" class="flex-1 px-2.5 py-1 rounded border border-[#E2E8F0]"></div>
                        <div class="flex items-center gap-2"><span class="w-8 text-[#526568]">Max</span><input type="number" name="max_value" value="{{ request('max_value') }}" placeholder="No maximum" class="flex-1 px-2.5 py-1 rounded border border-[#E2E8F0]"></div>
                    </div>
                </div>

                <button type="submit" class="w-full py-2 rounded-[8px] bg-[#0F766E] hover:bg-[#0D9488] text-white font-semibold transition-colors">Apply Filters</button>
            </form>
        </aside>

        {{-- Right Kanban Area --}}
        <div class="flex-1 min-w-0 space-y-3">
            <button type="button" x-show="!filtersSidebar" @click="filtersSidebar = true" class="px-3 py-1.5 rounded bg-white border border-[#E2E8F0] text-[#526568] text-xs font-medium" style="display: none;">
                <i class="fa-solid fa-filter mr-1 text-[#0F766E]"></i> Show Filters &amp; ordering
            </button>

            @if($deals->isEmpty())
                <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-16 text-center space-y-2 shadow-sm">
                    <i class="fa-solid fa-coins text-3xl text-[#14B8A6]"></i>
                    <div class="text-sm text-[#526568]">No deals found. Try adjusting the filters or create a new deal.</div>
                </div>
            @else
                <div class="flex gap-3.5 overflow-x-auto pb-4">
                    @foreach($stages as $stageKey => $stageLabel)
                        @php
                            $colDeals = $dealsByStage->get($stageKey, collect());
                            $colSum = $colDeals->sum('annual_value');
                        @endphp
                        <div class="w-64 shrink-0 bg-[#E2E8F0]/55 rounded-[12px] p-3 space-y-2.5 min-h-[380px] border border-[#E2E8F0]">
                            <div class="flex items-center justify-between text-xs font-semibold text-[#163A3A]">
                                <span>{{ $stageLabel }} ({{ $colDeals->count() }})</span>
                                <span class="font-appMono text-[#0F766E]">&pound;{{ number_format($colSum, 0) }}</span>
                            </div>

                            @foreach($colDeals as $deal)
                                <div class="bg-white rounded-[10px] p-3.5 border border-[#E2E8F0] shadow-sm space-y-2 text-xs hover:border-[#14B8A6] transition-colors">
                                    <div class="font-semibold text-[#163A3A]">{{ $deal->client?->company_name ?? 'Prospect' }}</div>
                                    <div class="text-[#526568]" x-show="!compactCards">{{ $deal->title }}</div>
                                    <div class="flex items-center justify-between text-[11px] font-appMono">
                                        <span class="font-semibold text-[#0F766E]">&pound;{{ number_format($deal->annual_value, 0) }}/yr</span>
                                        <span class="text-[#94A3A8]">{{ $deal->assignee?->name }}</span>
                                    </div>
                                    @if($deal->expected_close_date)
                                        <div class="text-[11px] text-[#94A3A8]">Close: {{ $deal->expected_close_date->format('d/m/Y') }}</div>
                                    @endif
                                    <form method="POST" action="{{ route('app.deals.stage', $deal) }}" class="pt-1">
                                        @csrf @method('PATCH')
                                        <select name="stage" onchange="this.form.submit()" class="w-full text-[11px] px-2 py-1 rounded border border-[#E2E8F0] bg-[#F4F8F8] text-[#163A3A]">
                                            @foreach($stages as $sk => $sl)
                                                <option value="{{ $sk }}" @selected($deal->stage === $sk)>Move: {{ $sl }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- Create new deal Modal --}}
    <div x-show="createModal" class="fixed inset-0 z-50 bg-[#073B3A]/45 backdrop-blur-[1px] flex items-center justify-center p-4" style="display: none;">
        <div @click.outside="createModal = false" class="bg-white rounded-[16px] border border-[#E2E8F0] shadow-2xl w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden text-xs">
            <div class="px-6 py-4 border-b border-[#E2E8F0] flex items-center justify-between">
                <h2 class="text-xl font-bold text-[#163A3A]">Create new deal</h2>
                <button type="button" @click="createModal = false" class="text-[#94A3A8] hover:text-[#163A3A] text-lg"><i class="fa-solid fa-xmark"></i></button>
            </div>

            <form method="POST" action="{{ route('app.deals.store') }}" class="flex-1 overflow-y-auto flex flex-col justify-between">
                @csrf
                <input type="hidden" name="fee_mode" :value="feeMode">

                <div class="p-6 space-y-5">
                    {{-- DETAILS --}}
                    <div class="space-y-3">
                        <div class="text-[10px] font-appMono uppercase tracking-wider text-[#94A3A8] font-semibold">DETAILS</div>
                        <div>
                            <label class="block font-semibold text-[#163A3A] mb-1">Deal name <span class="text-red-500">*</span></label>
                            <input type="text" name="title" x-model="dealTitle" required placeholder="e.g. Annual accounts and tax return"
                                   class="w-full px-3 py-2 rounded-[6px] border border-[#E2E8F0]">
                            <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                <span class="text-[11px] text-[#94A3A8] mr-1">Suggestions</span>
                                @foreach(['New prospect', 'Website enquiry', 'Referral', 'Additional services'] as $sug)
                                    <button type="button" @click="dealTitle = '{{ $sug }}'" class="px-2.5 py-0.5 rounded-full border border-[#E2E8F0] hover:border-[#0F766E] hover:text-[#0F766E] text-[11px] text-[#526568] transition-colors">{{ $sug }}</button>
                                @endforeach
                            </div>
                        </div>

                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block font-semibold text-[#163A3A] mb-1">Client</label>
                                <select name="client_id" class="w-full px-3 py-2 rounded-[6px] border border-[#E2E8F0] bg-white">
                                    <option value="">(none selected)</option>
                                    @foreach($clients as $c)<option value="{{ $c->id }}">{{ $c->company_name }}</option>@endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block font-semibold text-[#163A3A] mb-1">Owner <span class="text-red-500">*</span></label>
                                <select name="assigned_to" required class="w-full px-3 py-2 rounded-[6px] border border-[#E2E8F0] bg-white">
                                    @foreach($users as $u)<option value="{{ $u->id }}" @selected($u->id === auth()->id())>{{ $u->name }}</option>@endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    {{-- PIPELINE --}}
                    <div class="pt-4 border-t border-[#E2E8F0] space-y-3">
                        <div class="text-[10px] font-appMono uppercase tracking-wider text-[#94A3A8] font-semibold">PIPELINE</div>
                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block font-semibold text-[#163A3A] mb-1">Stage <span class="text-red-500">*</span> <i class="fa-solid fa-circle-info text-[#94A3A8] ml-0.5"></i></label>
                                <select name="stage" class="w-full px-3 py-2 rounded-[6px] border border-[#E2E8F0] bg-white">
                                    @foreach($stages as $k => $lbl)<option value="{{ $k }}">{{ $lbl }}</option>@endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block font-semibold text-[#163A3A] mb-1">Priority</label>
                                <select name="priority" class="w-full px-3 py-2 rounded-[6px] border border-[#E2E8F0] bg-white">
                                    <option value="">(none)</option>
                                    <option value="low">Low</option>
                                    <option value="normal">Normal</option>
                                    <option value="high">High</option>
                                    <option value="urgent">Urgent</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    {{-- DATES --}}
                    <div class="pt-4 border-t border-[#E2E8F0] space-y-3">
                        <div class="text-[10px] font-appMono uppercase tracking-wider text-[#94A3A8] font-semibold">DATES</div>
                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block font-semibold text-[#163A3A] mb-1">Created <span class="text-red-500">*</span></label>
                                <div class="flex">
                                    <input type="date" x-model="createdDate" class="flex-1 px-2.5 py-2 rounded-l-[6px] border border-[#E2E8F0]">
                                    <button type="button" @click="createdDate = bumpDate(createdDate, 1)" class="px-2.5 border-y border-r border-[#E2E8F0] hover:bg-[#F4F8F8]">+1d</button>
                                    <button type="button" @click="createdDate = bumpDate(createdDate, 7)" class="px-2.5 rounded-r-[6px] border-y border-r border-[#E2E8F0] hover:bg-[#F4F8F8]">+1w</button>
                                </div>
                            </div>
                            <div>
                                <label class="block font-semibold text-[#163A3A] mb-1">Next follow up <span class="text-red-500">*</span></label>
                                <div class="flex">
                                    <input type="date" name="next_follow_up_date" x-model="followDate" class="flex-1 px-2.5 py-2 rounded-l-[6px] border border-[#E2E8F0]">
                                    <button type="button" @click="followDate = bumpDate(followDate, 1)" class="px-2.5 border-y border-r border-[#E2E8F0] hover:bg-[#F4F8F8]">+1d</button>
                                    <button type="button" @click="followDate = bumpDate(followDate, 7)" class="px-2.5 rounded-r-[6px] border-y border-r border-[#E2E8F0] hover:bg-[#F4F8F8]">+1w</button>
                                </div>
                            </div>
                            <div>
                                <label class="block font-semibold text-[#163A3A] mb-1">Expected closing <span class="text-red-500">*</span></label>
                                <div class="flex">
                                    <input type="date" name="expected_close_date" x-model="closeDate" class="flex-1 px-2.5 py-2 rounded-l-[6px] border border-[#E2E8F0]">
                                    <button type="button" @click="closeDate = bumpDate(closeDate, 1)" class="px-2.5 border-y border-r border-[#E2E8F0] hover:bg-[#F4F8F8]">+1d</button>
                                    <button type="button" @click="closeDate = bumpDate(closeDate, 7)" class="px-2.5 rounded-r-[6px] border-y border-r border-[#E2E8F0] hover:bg-[#F4F8F8]">+1w</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- FEE --}}
                    <div class="pt-4 border-t border-[#E2E8F0] space-y-3">
                        <div class="text-[10px] font-appMono uppercase tracking-wider text-[#94A3A8] font-semibold">FEE</div>
                        <div>
                            <label class="block font-semibold text-[#163A3A] mb-1.5">How should the fee be calculated? <span class="text-red-500">*</span></label>
                            <div class="inline-flex rounded-[6px] border border-[#E2E8F0] overflow-hidden">
                                <button type="button" @click="feeMode = 'manual'" :class="feeMode === 'manual' ? 'bg-[#0F766E] text-white' : 'bg-white text-[#0F766E] hover:bg-[#F4F8F8]'" class="px-3 py-1.5 font-medium transition-colors">Manual</button>
                                <button type="button" @click="feeMode = 'services'" :class="feeMode === 'services' ? 'bg-[#0F766E] text-white' : 'bg-white text-[#0F766E] hover:bg-[#F4F8F8]'" class="px-3 py-1.5 font-medium border-l border-[#E2E8F0] transition-colors">Linked to services</button>
                                <button type="button" @click="feeMode = 'loe'" :class="feeMode === 'loe' ? 'bg-[#0F766E] text-white' : 'bg-white text-[#0F766E] hover:bg-[#F4F8F8]'" class="px-3 py-1.5 font-medium border-l border-[#E2E8F0] transition-colors">Linked to LoE</button>
                            </div>
                        </div>

                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block font-semibold text-[#163A3A] mb-1">Manual fee <span class="text-red-500">*</span></label>
                                <input type="number" name="manual_fee" step="0.01" min="0" required placeholder="Enter a fee" class="w-full px-3 py-2 rounded-[6px] border border-[#E2E8F0]">
                            </div>
                            <div>
                                <label class="block font-semibold text-[#163A3A] mb-1">Fee period <span class="text-red-500">*</span></label>
                                <select name="fee_period" class="w-full px-3 py-2 rounded-[6px] border border-[#E2E8F0] bg-white">
                                    <option value="annual">Annual</option>
                                    <option value="monthly">Monthly</option>
                                    <option value="quarterly">Quarterly</option>
                                    <option value="one_off">One-off</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block font-semibold text-[#163A3A] mb-1">Notes</label>
                            <textarea name="notes" rows="3" placeholder="Anything the team should know about this deal" class="w-full px-3 py-2 rounded-[6px] border border-[#E2E8F0]"></textarea>
                        </div>
                    </div>
                </div>

                <div class="px-6 py-3.5 border-t border-[#E2E8F0] bg-white flex items-center justify-between">
                    <span class="text-[11px] text-red-500">* Required</span>
                    <div class="flex items-center gap-2.5">
                        <button type="button" @click="createModal = false" class="px-4 py-2 rounded-[8px] border border-[#E2E8F0] text-[#526568] hover:bg-[#F4F8F8] font-semibold transition-colors">
                            <i class="fa-solid fa-xmark mr-1"></i> Cancel
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-[8px] bg-[#0F766E] hover:bg-[#0D9488] text-white font-semibold transition-colors">
                            <i class="fa-solid fa-check mr-1"></i> Create deal
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function dealsBoard(openOnLoad) {
    return {
        createModal: openOnLoad,
        filtersSidebar: true,
        compactCards: false,
        autoRefresh: true,
        refreshSeconds: 282,
        dealTitle: '',
        feeMode: 'manual',
        createdDate: '{{ now()->format('Y-m-d') }}',
        followDate: '{{ now()->addDay()->format('Y-m-d') }}',
        closeDate: '{{ now()->addDay()->format('Y-m-d') }}',
        init() {
            setInterval(() => {
                if (this.autoRefresh && this.refreshSeconds > 0) this.refreshSeconds--;
            }, 1000);
        },
        formatCountdown() {
            const m = Math.floor(this.refreshSeconds / 60);
            const s = String(this.refreshSeconds % 60).padStart(2, '0');
            return `${m}:${s}`;
        },
        bumpDate(dateStr, days) {
            const d = new Date((dateStr || '{{ now()->format('Y-m-d') }}') + 'T00:00:00');
            d.setDate(d.getDate() + days);
            return d.toISOString().slice(0, 10);
        }
    }
}
</script>
@endsection
