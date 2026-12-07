@extends('layouts.app')

@section('page_title', 'Dashboard')
@section('main_padding', 'p-0')

@section('content')
<div x-data="{
    ignoreInternal: false,
    manageOpen: false,
    countdownModal: false,
    noteModal: false,
    metricModal: false,
    nowTime: '',
    nowDate: '',
    init() {
        const tick = () => {
            const d = new Date();
            this.nowTime = d.toLocaleTimeString('en-GB', { hour12: false });
            this.nowDate = d.toLocaleDateString('en-GB');
        };
        tick();
        setInterval(tick, 1000);
    }
}">
    <div class="p-6 space-y-4">
        {{-- Top Toolbar --}}
        <div class="flex flex-wrap items-center justify-between gap-3 text-xs text-[#526568]">
            <div class="flex items-center gap-1.5">
                <i class="fa-solid fa-grip-vertical text-[#94A3A8]"></i>
                <span>Click and drag to rearrange</span>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" x-model="ignoreInternal" class="rounded border-[#E2E8F0] accent-[#0F766E]">
                    <span>Ignore internal deadlines for job widgets</span>
                </label>
                <button @click="manageOpen = !manageOpen" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-[8px] bg-white border border-[#0F766E]/40 text-[#0F766E] font-medium hover:bg-[#CCFBF1]/40 transition-colors">
                    <i class="fa-solid fa-gear text-[#0F766E]"></i> Manage dashboard
                </button>
            </div>
        </div>

        {{-- Main 2-Column Widgets + Right Sidebar Clock/Countdown/Notes --}}
        <div class="grid xl:grid-cols-12 gap-5 items-start">
            <div class="xl:col-span-9 grid md:grid-cols-2 gap-3.5">
                {{-- Job Deadline Cards --}}
                @foreach($jobWidgets as $jw)
                    @php $s = $jw['stats']; @endphp
                    <a href="{{ route('app.jobs.index') }}" class="bg-white rounded-[12px] border border-[#E2E8F0] px-4 py-3.5 shadow-sm hover:border-[#0F766E] transition-colors flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-9 h-9 rounded-[8px] bg-[#CCFBF1] text-[#0F766E] flex items-center justify-center shrink-0">
                                <i class="fa-regular fa-calendar-check text-base"></i>
                            </span>
                            <div class="min-w-0">
                                <div class="font-semibold text-[13px] text-[#163A3A] truncate inline-flex items-center gap-1">
                                    <span>{{ $jw['title'] }}</span>
                                    <i class="fa-solid fa-chevron-right text-[10px] text-[#94A3A8]"></i>
                                </div>
                                <div class="mt-1 flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded bg-red-50 text-red-600 text-[11px] font-medium inline-flex items-center gap-1">
                                        <i class="fa-regular fa-clock text-[10px]"></i> {{ $s['overdue'] }} overdue
                                    </span>
                                    @if(!empty($jw['sub']))
                                        <span class="text-[10px] text-[#94A3A8]">{{ $jw['sub'] }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0 text-[11px]">
                            <span class="text-[#94A3A8] hidden sm:inline">next 7 days:</span>
                            <span class="w-6 h-5 rounded-full bg-amber-100 text-amber-800 font-semibold flex items-center justify-center">{{ $s['d1'] }}</span>
                            <span class="w-6 h-5 rounded-full bg-orange-100 text-orange-800 font-semibold flex items-center justify-center">{{ $s['d2'] }}</span>
                            <span class="w-6 h-5 rounded-full bg-[#CCFBF1] text-[#0F766E] font-semibold flex items-center justify-center">{{ $s['d3'] }}</span>
                            <span class="w-6 h-5 rounded-full bg-[#F4F8F8] text-[#526568] border border-[#E2E8F0] font-semibold flex items-center justify-center">{{ $s['d4'] }}</span>
                            <i class="fa-regular fa-circle-question text-[#94A3A8] text-xs ml-0.5"></i>
                        </div>
                    </a>
                @endforeach

                {{-- Proposal & LoE --}}
                <a href="{{ route('app.proposals.index') }}" class="bg-white rounded-[12px] border border-[#E2E8F0] px-4 py-3.5 shadow-sm hover:border-[#0F766E] transition-colors flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="w-9 h-9 rounded-[8px] bg-[#CCFBF1] text-[#0F766E] flex items-center justify-center text-sm"><i class="fa-regular fa-file-lines"></i></span>
                        <div>
                            <div class="font-semibold text-[13px] text-[#163A3A]">Proposal &amp; LoE</div>
                            <span class="mt-1 inline-block px-2 py-0.5 rounded bg-red-50 text-red-600 text-[11px]">{{ $unsignedLoe }} unsigned LoE</span>
                        </div>
                    </div>
                    <i class="fa-regular fa-circle-question text-[#94A3A8] text-xs"></i>
                </a>

                {{-- LoD --}}
                <a href="{{ route('app.proposals.index') }}" class="bg-white rounded-[12px] border border-[#E2E8F0] px-4 py-3.5 shadow-sm hover:border-[#0F766E] transition-colors flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="w-9 h-9 rounded-[8px] bg-[#CCFBF1] text-[#0F766E] flex items-center justify-center text-sm"><i class="fa-solid fa-file-contract"></i></span>
                        <div>
                            <div class="font-semibold text-[13px] text-[#163A3A]">LoD</div>
                            <span class="mt-1 inline-block px-2 py-0.5 rounded bg-red-50 text-red-600 text-[11px]">{{ $unsignedLod }} unsigned LoD</span>
                        </div>
                    </div>
                    <i class="fa-regular fa-circle-question text-[#94A3A8] text-xs"></i>
                </a>

                {{-- Deals --}}
                <a href="{{ route('app.deals.index') }}" class="bg-white rounded-[12px] border border-[#E2E8F0] px-4 py-3.5 shadow-sm hover:border-[#0F766E] transition-colors flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="w-9 h-9 rounded-[8px] bg-[#CCFBF1] text-[#0F766E] flex items-center justify-center text-sm"><i class="fa-regular fa-handshake"></i></span>
                        <div>
                            <div class="font-semibold text-[13px] text-[#163A3A]">Deals <i class="fa-solid fa-chevron-right text-[10px] text-[#94A3A8] ml-0.5"></i></div>
                            <div class="mt-1 flex gap-1.5 text-[11px]">
                                <span class="px-2 py-0.5 rounded bg-[#CCFBF1]/70 text-[#0F766E] font-medium">{{ $dealsStats['open'] }} Open</span>
                                <span class="px-2 py-0.5 rounded bg-[#14B8A6]/15 text-[#0F766E] font-medium">{{ $dealsStats['won'] }} Won</span>
                                <span class="px-2 py-0.5 rounded bg-red-50 text-red-600">{{ $dealsStats['lost'] }} Lost</span>
                            </div>
                        </div>
                    </div>
                    <i class="fa-regular fa-circle-question text-[#94A3A8] text-xs"></i>
                </a>

                {{-- Debtors Widgets (QuickBooks, Xero, FreeAgent) --}}
                @foreach(['quickbooks' => 'QuickBooks', 'xero' => 'Xero', 'freeagent' => 'FreeAgent'] as $ikey => $iname)
                    <a href="{{ route('app.settings.index') }}" class="bg-white rounded-[12px] border border-[#E2E8F0] px-4 py-3.5 shadow-sm hover:border-[#0F766E] transition-colors flex items-center gap-3">
                        <span class="w-9 h-9 rounded-[8px] bg-[#CCFBF1] text-[#0F766E] flex items-center justify-center text-sm"><i class="fa-solid fa-sterling-sign"></i></span>
                        <div>
                            <div class="font-semibold text-[13px] text-[#163A3A]">Debtors <span class="text-[11px] font-normal text-[#526568]">({{ $iname }})</span></div>
                            @if(in_array($ikey, $connectedKeys, true))
                                <div class="text-[11px] text-[#0F766E] font-medium mt-0.5">Connected &middot; &pound;0 overdue</div>
                            @else
                                <div class="text-[11px] text-[#526568] mt-0.5">Link Businevo to {{ $iname }} in Settings to use this widget.</div>
                            @endif
                        </div>
                    </a>
                @endforeach

                {{-- Bank Fetch, Signing, Unsignable, Forms, Biometric, Unreachable, Payments, Portal, Missing Info, HMRC --}}
                @foreach([
                    ['Bank Fetch Requests', ['0 rejected' => 'bg-red-50 text-red-600', '0 pending' => 'bg-amber-50 text-amber-700'], route('app.communications.index'), 'fa-solid fa-landmark'],
                    ['Document Signing Requests', ['0 rejected' => 'bg-red-50 text-red-600', $unsignedLoe . ' pending' => 'bg-amber-50 text-amber-700'], route('app.proposals.index'), 'fa-solid fa-signature'],
                    ['Unsignable Documents', ['0 folder sharing issue' => 'bg-red-50 text-red-600', '0 signee issue' => 'bg-red-50 text-red-600'], route('app.portal.index'), 'fa-solid fa-file-circle-xmark'],
                    ['Form Requests', ['0 pending' => 'bg-red-50 text-red-600', '0 amend requested' => 'bg-red-50 text-red-600', '0 in progress' => 'bg-amber-50 text-amber-700'], route('app.portal.index'), 'fa-solid fa-clipboard-list'],
                    ['Biometric Identity Checks', [$biometricCount ? $biometricCount . ' recorded' : 'no checks found' => 'bg-[#F4F8F8] text-[#526568] border border-[#E2E8F0]'], route('app.aml.index'), 'fa-regular fa-id-card'],
                    ['Unreachable clients', [$unreachable['no_email'] . ' no e-mail' => 'bg-red-50 text-red-600', $unreachable['no_mobile'] . ' no mobile' => 'bg-red-50 text-red-600', $unreachable['no_tel'] . ' no telephone' => 'bg-red-50 text-red-600'], route('app.clients.index'), 'fa-solid fa-user-xmark'],
                    ['Client payments', [$payments['failed'] . ' failed' => 'bg-red-50 text-red-600', $payments['pending'] . ' pending' => 'bg-amber-50 text-amber-700'], route('app.invoicing.index'), 'fa-regular fa-credit-card'],
                    ['Client Portal users', [$portalUsers['not_invited'] . ' not invited' => 'bg-red-50 text-red-600', '0 invite expired' => 'bg-red-50 text-red-600', $portalUsers['pending'] . ' pending' => 'bg-amber-50 text-amber-700'], route('app.portal.index'), 'fa-solid fa-users'],
                    ['Services without essential info', [$missingInfo['no_due_date'] . ' no due date' => 'bg-red-50 text-red-600', $missingInfo['no_staff'] . ' no staff' => 'bg-red-50 text-red-600', '0 ignored' => 'bg-[#F4F8F8] text-[#526568] border border-[#E2E8F0]'], route('app.jobs.index'), 'fa-regular fa-calendar-xmark'],
                    ['Manual agent authorisation', ['0 not granted' => 'bg-red-50 text-red-600', '0 on hold' => 'bg-[#F4F8F8] text-[#526568] border border-[#E2E8F0]'], route('app.settings.index'), 'fa-solid fa-user-shield'],
                    ['Letter-based HMRC agent authorisation', ['0 not started' => 'bg-red-50 text-red-600', '0 with error' => 'bg-red-50 text-red-600', '0 in progress' => 'bg-amber-50 text-amber-700'], route('app.settings.index'), 'fa-regular fa-envelope-open'],
                    ['HMRC MTD agent authorisation', ['0 not started' => 'bg-red-50 text-red-600', '0 rejected' => 'bg-red-50 text-red-600', '0 in progress' => 'bg-amber-50 text-amber-700'], route('app.settings.index'), 'fa-solid fa-shield-halved'],
                    ['Fee review', ['0 Necessary' => 'bg-red-50 text-red-600'], route('app.proposals.index'), 'fa-solid fa-chart-line'],
                ] as $w)
                    <a href="{{ $w[2] }}" class="bg-white rounded-[12px] border border-[#E2E8F0] px-4 py-3.5 shadow-sm hover:border-[#0F766E] transition-colors flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-9 h-9 rounded-[8px] bg-[#CCFBF1] text-[#0F766E] flex items-center justify-center text-sm shrink-0"><i class="{{ $w[3] }}"></i></span>
                            <div class="min-w-0">
                                <div class="font-semibold text-[13px] text-[#163A3A] truncate">{{ $w[0] }}</div>
                                <div class="mt-1 flex flex-wrap gap-1.5 text-[11px]">
                                    @foreach($w[1] as $badgeText => $badgeClass)
                                        <span class="px-2 py-0.5 rounded {{ $badgeClass }}">{{ $badgeText }}</span>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        <i class="fa-regular fa-circle-question text-[#94A3A8] text-xs shrink-0"></i>
                    </a>
                @endforeach

                {{-- Jobs needing help --}}
                <a href="{{ route('app.jobs.index') }}" class="bg-white rounded-[12px] border border-[#E2E8F0] px-4 py-3.5 shadow-sm hover:border-[#0F766E] transition-colors flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="w-9 h-9 rounded-[8px] bg-[#CCFBF1] text-[#0F766E] flex items-center justify-center text-sm"><i class="fa-regular fa-life-ring"></i></span>
                        <div>
                            <div class="font-semibold text-[13px] text-[#163A3A]">Jobs needing help <i class="fa-solid fa-chevron-right text-[10px] text-[#94A3A8] ml-0.5"></i></div>
                            <span class="mt-1 inline-block px-2 py-0.5 rounded bg-red-50 text-red-600 text-[11px]">{{ $jobsNeedingHelp['overdue'] }} overdue</span>
                        </div>
                    </div>
                    <div class="flex items-center gap-1.5 text-[11px]">
                        <span class="text-[#94A3A8] hidden sm:inline">next 7 days:</span>
                        <span class="w-6 h-5 rounded-full bg-amber-100 text-amber-800 font-semibold flex items-center justify-center">{{ $jobsNeedingHelp['d1'] }}</span>
                        <span class="w-6 h-5 rounded-full bg-orange-100 text-orange-800 font-semibold flex items-center justify-center">{{ $jobsNeedingHelp['d2'] }}</span>
                        <span class="w-6 h-5 rounded-full bg-[#CCFBF1] text-[#0F766E] font-semibold flex items-center justify-center">{{ $jobsNeedingHelp['d3'] }}</span>
                        <span class="w-6 h-5 rounded-full bg-[#F4F8F8] text-[#526568] border border-[#E2E8F0] font-semibold flex items-center justify-center">{{ $jobsNeedingHelp['d4'] }}</span>
                        <i class="fa-regular fa-circle-question text-[#94A3A8] text-xs ml-0.5"></i>
                    </div>
                </a>
            </div>

            {{-- Right Utility Column: Clock + Countdown + Quick Notes --}}
            <div class="xl:col-span-3 space-y-3.5">
                <div class="relative overflow-hidden bg-gradient-to-br from-[#0F766E] to-[#14B8A6] rounded-[12px] p-5 shadow-md text-white flex items-center gap-4">
                    <div class="w-11 h-11 rounded-full bg-white/15 border border-white/25 flex items-center justify-center shrink-0">
                        <i class="fa-regular fa-clock text-xl"></i>
                    </div>
                    <div>
                        <div class="text-2xl font-bold font-appMono tracking-tight" x-text="nowTime">13:44:45</div>
                        <div class="text-xs text-[#CCFBF1] mt-0.5" x-text="nowDate">07/12/2026</div>
                    </div>
                </div>

                <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-5 text-center shadow-sm space-y-2">
                    @if($practice->countdown_label && $practice->countdown_date)
                        <div class="text-xs font-semibold text-[#163A3A]">{{ $practice->countdown_label }}</div>
                        <div class="text-2xl font-bold text-[#0F766E]">{{ max(0, now()->diffInDays($practice->countdown_date, false)) }} days</div>
                        <div class="text-[11px] text-[#94A3A8]">{{ $practice->countdown_date->format('d/m/Y') }}</div>
                    @else
                        <div class="flex items-center justify-center gap-3">
                            <span class="w-8 h-8 rounded-[8px] bg-[#CCFBF1] text-[#0F766E] flex items-center justify-center text-sm shrink-0">
                                <i class="fa-regular fa-calendar-plus"></i>
                            </span>
                            <div class="text-left">
                                <div class="text-xs font-medium text-[#163A3A]">No countdown defined</div>
                                <button @click="countdownModal = !countdownModal" class="text-xs text-[#0F766E] hover:text-[#0D9488] font-medium underline inline-flex items-center gap-1 mt-0.5">
                                    <i class="fa-regular fa-clock"></i> Set
                                </button>
                            </div>
                        </div>
                    @endif
                    @if($practice->countdown_label && $practice->countdown_date)
                        <button @click="countdownModal = !countdownModal" class="text-xs text-[#0F766E] hover:text-[#0D9488] underline inline-flex items-center gap-1.5">
                            <i class="fa-regular fa-clock"></i> Set
                        </button>
                    @endif

                    <form x-show="countdownModal" method="POST" action="{{ route('app.dashboard.countdown') }}" class="pt-3 space-y-2 text-left text-xs" style="display: none;">
                        @csrf
                        <input type="text" name="countdown_label" value="{{ $practice->countdown_label ?? 'Self Assessment Deadline' }}" required class="w-full px-2.5 py-1.5 rounded border border-[#E2E8F0] focus:border-[#0F766E] focus:outline-none">
                        <input type="date" name="countdown_date" value="{{ $practice->countdown_date?->format('Y-m-d') ?? '2027-01-31' }}" required class="w-full px-2.5 py-1.5 rounded border border-[#E2E8F0] focus:border-[#0F766E] focus:outline-none">
                        <button type="submit" class="w-full py-1.5 rounded bg-[#0F766E] hover:bg-[#0D9488] text-white font-semibold transition-colors">Save Countdown</button>
                    </form>
                </div>

                <div>
                    <button @click="noteModal = !noteModal" class="w-full py-2.5 px-4 rounded-[10px] bg-[#CCFBF1]/60 hover:bg-[#CCFBF1] border border-[#14B8A6]/30 text-xs text-[#0F766E] font-semibold transition-colors inline-flex items-center justify-center gap-1.5">
                        <i class="fa-solid fa-plus text-[10px]"></i> New quick note
                    </button>
                </div>

                <form x-show="noteModal" method="POST" action="{{ route('app.dashboard.notes') }}" class="bg-white rounded-[12px] border border-[#E2E8F0] p-3 space-y-2 text-xs shadow-sm" style="display: none;">
                    @csrf
                    <textarea name="note" rows="2" required placeholder="Type a quick note..." class="w-full px-2.5 py-1.5 rounded border border-[#E2E8F0] focus:border-[#0F766E] focus:outline-none"></textarea>
                    <button type="submit" class="w-full py-1.5 rounded bg-[#0F766E] hover:bg-[#0D9488] text-white font-semibold transition-colors">Save Note</button>
                </form>

                @foreach($practice->quick_notes ?? [] as $qn)
                    <div class="bg-amber-50 border border-amber-200 rounded-[10px] p-3 text-xs text-[#163A3A]">
                        <div>{{ $qn['text'] }}</div>
                        <div class="text-[10px] text-[#94A3A8] font-appMono mt-1">{{ $qn['created_at'] }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Bottom Dark-Teal "My metrics" Section --}}
    <section class="bg-[#073B3A] text-white px-6 py-6 mt-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <h2 class="text-lg font-semibold">My metrics</h2>
                <span class="text-xs text-[#CCFBF1]/70"><i class="fa-solid fa-grip-vertical mr-1"></i> Click and drag to rearrange</span>
            </div>
            <div class="flex items-center gap-2">
                <button @click="metricModal = !metricModal" class="px-3.5 py-1.5 rounded-[6px] border border-white/25 hover:bg-[#0D9488] text-xs font-medium transition-colors inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-plus text-[10px]"></i> Add metric
                </button>
                <span class="px-2.5 py-1.5 rounded border border-white/20 text-xs inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-chevron-left text-[10px]"></i>
                    <i class="fa-solid fa-chevron-right text-[10px]"></i>
                </span>
            </div>
        </div>
        <div class="mt-4 grid sm:grid-cols-4 gap-3 text-xs">
            <div class="bg-white/10 rounded-[10px] p-4 border border-white/10">
                <div class="text-[#CCFBF1]/75 font-appMono">Active Clients</div>
                <div class="text-2xl font-bold mt-1">{{ \App\Models\Client::where('status', 'active')->count() }}</div>
            </div>
            <div class="bg-white/10 rounded-[10px] p-4 border border-white/10">
                <div class="text-[#CCFBF1]/75 font-appMono">Signed Retainers</div>
                <div class="text-2xl font-bold mt-1 text-[#14B8A6]">&pound;{{ number_format(\App\Models\Proposal::where('status', 'signed')->sum('annual_total'), 0) }}/yr</div>
            </div>
            <div class="bg-white/10 rounded-[10px] p-4 border border-white/10">
                <div class="text-[#CCFBF1]/75 font-appMono">Open Jobs</div>
                <div class="text-2xl font-bold mt-1">{{ \App\Models\PracticeJob::where('phase', '!=', 'completed')->count() }}</div>
            </div>
            <div class="bg-white/10 rounded-[10px] p-4 border border-white/10">
                <div class="text-[#CCFBF1]/75 font-appMono">AML Credits</div>
                <div class="text-2xl font-bold mt-1">{{ $practice->aml_credits }}</div>
            </div>
        </div>
    </section>
</div>
@endsection
