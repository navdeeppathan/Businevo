@extends('layouts.app')

@section('page_title', 'Jobs Kanban Board')

@section('content')
<div x-data="{ showNew: false }" class="space-y-5">
    <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-4 flex flex-wrap items-center justify-between gap-3 shadow-sm">
        <form method="GET" action="{{ route('app.jobs.index') }}" class="flex flex-wrap items-center gap-2 text-xs">
            <select name="assigned_to" class="px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                <option value="">All staff</option>
                @foreach($users as $u)
                    <option value="{{ $u->id }}" @selected(request('assigned_to') == $u->id)>{{ $u->name }}</option>
                @endforeach
            </select>
            <select name="priority" class="px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                <option value="">All priorities</option>
                @foreach(['low', 'normal', 'high', 'urgent'] as $pr)
                    <option value="{{ $pr }}" @selected(request('priority') === $pr)>{{ ucfirst($pr) }}</option>
                @endforeach
            </select>
            <select name="client_id" class="px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                <option value="">All clients</option>
                @foreach($clients as $c)
                    <option value="{{ $c->id }}" @selected(request('client_id') == $c->id)>{{ $c->company_name }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-3.5 py-2 rounded-[8px] bg-[#0F766E] hover:bg-[#0D9488] text-white font-semibold transition-colors">Filter</button>
            <a href="{{ route('app.jobs.index') }}" class="px-2 text-[#526568] hover:text-[#163A3A]">Reset</a>
        </form>
        <div class="flex gap-2">
            <a href="{{ route('app.jobs.calendar') }}" class="px-3.5 py-2 rounded-[8px] border border-[#0F766E] text-[#0F766E] hover:bg-[#CCFBF1]/30 font-semibold text-xs transition-colors inline-flex items-center gap-1.5">
                <i class="fa-regular fa-calendar"></i> Calendar
            </a>
            <a href="{{ route('app.workflows.index') }}" class="px-3.5 py-2 rounded-[8px] border border-[#E2E8F0] text-[#526568] hover:bg-[#F4F8F8] text-xs font-semibold transition-colors">Workflows</a>
            <button @click="showNew = !showNew" class="px-4 py-2 rounded-[8px] bg-[#0F766E] hover:bg-[#0D9488] text-white text-xs font-semibold transition-colors inline-flex items-center gap-1.5">
                <i class="fa-solid fa-plus"></i> Add Job
            </button>
        </div>
    </div>

    <div x-show="showNew" class="bg-white rounded-[12px] border border-[#E2E8F0] p-5 shadow-sm" style="display: none;">
        <form method="POST" action="{{ route('app.jobs.store') }}" class="grid sm:grid-cols-4 gap-3 text-xs items-end">
            @csrf
            <div>
                <label class="block font-semibold text-[#163A3A] mb-1">Client</label>
                <select name="client_id" required class="w-full px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                    @foreach($clients as $c)<option value="{{ $c->id }}">{{ $c->company_name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-[#163A3A] mb-1">Job Title</label>
                <input type="text" name="title" required placeholder="Year-End Accounts" class="w-full px-3 py-2 rounded border border-[#E2E8F0]">
            </div>
            <div>
                <label class="block font-semibold text-[#163A3A] mb-1">Workflow Template</label>
                <select name="workflow_id" class="w-full px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                    <option value="">None (ad-hoc)</option>
                    @foreach($workflows as $wf)<option value="{{ $wf->id }}">{{ $wf->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-[#163A3A] mb-1">Assignee</label>
                <select name="assigned_to" class="w-full px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                    @foreach($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-[#163A3A] mb-1">Phase</label>
                <select name="phase" class="w-full px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                    @foreach($phases as $pk => $pl)<option value="{{ $pk }}">{{ $pl }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-[#163A3A] mb-1">Priority</label>
                <select name="priority" class="w-full px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                    <option value="normal">Normal</option>
                    <option value="high">High</option>
                    <option value="urgent">Urgent</option>
                    <option value="low">Low</option>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-[#163A3A] mb-1">Due Date</label>
                <input type="date" name="due_date" value="{{ now()->addDays(14)->format('Y-m-d') }}" class="w-full px-3 py-2 rounded border border-[#E2E8F0]">
            </div>
            <button type="submit" class="px-4 py-2 rounded-[8px] bg-[#0F766E] hover:bg-[#0D9488] text-white font-semibold transition-colors">Create Job</button>
        </form>
    </div>

    {{-- Horizontal Scrollable 7-Phase Kanban Board --}}
    <div class="flex gap-4 overflow-x-auto pb-4">
        @foreach($phases as $phaseKey => $phaseLabel)
            @php $colJobs = $jobsByPhase->get($phaseKey, collect()); @endphp
            <div class="w-72 shrink-0 bg-[#E2E8F0]/55 border border-[#E2E8F0] rounded-[12px] p-3 space-y-3 min-h-[380px]">
                <div class="flex items-center justify-between text-xs font-semibold text-[#163A3A]">
                    <span>{{ $phaseLabel }}</span>
                    <span class="px-2 py-0.5 rounded bg-white border border-[#E2E8F0] font-appMono text-[#0F766E]">{{ $colJobs->count() }}</span>
                </div>

                @foreach($colJobs as $job)
                    <div class="bg-white rounded-[10px] p-3.5 border border-[#E2E8F0] shadow-sm space-y-2.5 text-xs hover:border-[#14B8A6] transition-colors">
                        <div class="flex items-start justify-between gap-2">
                            <span class="font-semibold text-[#163A3A]">{{ $job->title }}</span>
                            <span class="px-1.5 py-0.5 rounded text-[10px] font-appMono uppercase {{ $job->priority === 'urgent' ? 'bg-red-100 text-red-700' : ($job->priority === 'high' ? 'bg-amber-100 text-amber-700' : 'bg-[#F4F8F8] text-[#526568]') }}">
                                {{ $job->priority }}
                            </span>
                        </div>
                        <div class="text-[#526568]">{{ $job->assignee?->name ?? 'Unassigned' }} &middot; Due {{ $job->due_date?->format('d M') ?? '—' }}</div>
                        <div class="font-appMono text-[11px] text-[#94A3A8]">Time: {{ $job->logged_minutes }}/{{ $job->budget_minutes }}m</div>

                        @if($job->checklists->count())
                            <div class="space-y-1 pt-1 border-t border-[#E2E8F0]">
                                @foreach($job->checklists as $item)
                                    <form method="POST" action="{{ route('app.checklists.toggle', $item) }}">
                                        @csrf
                                        <button type="submit" class="flex items-center gap-1.5 text-left w-full {{ $item->is_completed ? 'line-through text-[#94A3A8]' : 'text-[#526568]' }}">
                                            <i class="fa-regular {{ $item->is_completed ? 'fa-square-check text-[#0F766E]' : 'fa-square text-[#94A3A8]' }}"></i>
                                            <span>{{ $item->label }}</span>
                                        </button>
                                    </form>
                                @endforeach
                            </div>
                        @endif

                        <form method="POST" action="{{ route('app.jobs.phase', $job) }}">
                            @csrf @method('PATCH')
                            <select name="phase" onchange="this.form.submit()" class="w-full px-2 py-1 rounded border border-[#E2E8F0] bg-[#F4F8F8] text-[#163A3A] text-[11px]">
                                @foreach($phases as $pk => $pl)
                                    <option value="{{ $pk }}" @selected($job->phase === $pk)>Phase: {{ $pl }}</option>
                                @endforeach
                            </select>
                        </form>

                        <div class="pt-1 border-t border-[#E2E8F0] flex flex-wrap items-center justify-between gap-1 text-[10px]">
                            <span class="px-1.5 py-0.5 rounded font-semibold {{ $job->approval_status === 'approved' ? 'bg-[#0F766E]/10 text-[#0F766E]' : ($job->approval_status === 'l1_approved' ? 'bg-blue-50 text-blue-700' : ($job->approval_status === 'rejected' ? 'bg-red-50 text-red-700' : 'bg-slate-100 text-slate-600')) }}">
                                {{ $job->approval_status === 'approved' ? 'L2 Approved' : ($job->approval_status === 'l1_approved' ? 'L1 Reviewed' : ($job->approval_status === 'rejected' ? 'Returned' : 'Unreviewed')) }}
                            </span>
                            <div class="flex items-center gap-1">
                                @if(in_array($job->approval_status, ['none', 'rejected', null], true) && auth()->user()->canApproveLevel(1))
                                    <form method="POST" action="{{ route('app.jobs.approve', $job) }}">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="decision" value="l1_approve">
                                        <button type="submit" class="px-1.5 py-0.5 rounded bg-blue-600 text-white font-semibold">L1 Review</button>
                                    </form>
                                @elseif($job->approval_status === 'l1_approved' && auth()->user()->canApproveLevel(2))
                                    <form method="POST" action="{{ route('app.jobs.approve', $job) }}">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="decision" value="l2_approve">
                                        <button type="submit" class="px-1.5 py-0.5 rounded bg-[#0F766E] text-white font-semibold">L2 Approve</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>
</div>
@endsection
