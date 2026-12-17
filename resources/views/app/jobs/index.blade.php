@extends('layouts.app')

@section('page_title', 'Jobs')

@section('content')
<div x-data="{ showNew: false, showFilters: true }" class="space-y-4">
    {{-- Top Engager-style Action Toolbar --}}
    <div class="bg-white rounded-[12px] border border-[#E2E8F0] px-4 py-3 flex flex-wrap items-center justify-between gap-3 shadow-sm text-xs">
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" @click="showFilters = !showFilters"
                    class="px-3 py-1.5 rounded-[6px] border border-[#E2E8F0] hover:border-[#0F766E] text-[#163A3A] font-semibold inline-flex items-center gap-1.5 transition">
                <i class="fa-solid fa-sliders text-[#0F766E]"></i>
                <span x-text="showFilters ? 'Hide Filters & adjustments' : 'Filters & adjustments'"></span>
            </button>
            <a href="{{ url()->full() }}" class="px-3 py-1.5 rounded-[6px] border border-[#E2E8F0] hover:border-[#0F766E] text-[#526568] font-medium inline-flex items-center gap-1.5">
                <i class="fa-solid fa-rotate text-[11px]"></i> Refresh now
            </a>
            <span class="text-[#94A3A8] font-appMono pl-1">{{ $jobs->count() }} job(s)</span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @php
                $toggledView = $viewMode === 'list' ? 'kanban' : 'list';
                $toggleUrl = route('app.jobs.index', array_merge(request()->query(), ['view_mode' => $toggledView]));
                $exportUrl = route('app.jobs.index', array_merge(request()->query(), ['export' => 1]));
            @endphp
            <a href="{{ $toggleUrl }}" class="px-3 py-1.5 rounded-[6px] border border-[#E2E8F0] hover:border-[#0F766E] text-[#163A3A] font-semibold inline-flex items-center gap-1.5">
                <i class="fa-solid {{ $viewMode === 'list' ? 'fa-table-columns' : 'fa-list' }}"></i>
                {{ $viewMode === 'list' ? 'Switch to Kanban' : 'Switch to list' }}
            </a>
            <a href="{{ route('app.jobs.calendar') }}" class="px-3 py-1.5 rounded-[6px] border border-[#0F766E] text-[#0F766E] hover:bg-[#CCFBF1]/30 font-semibold inline-flex items-center gap-1.5">
                <i class="fa-regular fa-calendar"></i> Calendar
            </a>
            <a href="{{ route('app.workflows.index') }}" class="px-3 py-1.5 rounded-[6px] border border-[#E2E8F0] text-[#526568] hover:bg-[#F4F8F8] font-semibold">Workflows</a>
            <a href="{{ $exportUrl }}" class="px-3 py-1.5 rounded-[6px] border border-[#E2E8F0] text-[#526568] hover:border-[#0F766E] font-semibold inline-flex items-center gap-1.5">
                <i class="fa-solid fa-download"></i> Export
            </a>
            <button @click="showNew = !showNew" class="px-3.5 py-1.5 rounded-[6px] bg-[#0F766E] hover:bg-[#0D9488] text-white font-semibold transition-colors inline-flex items-center gap-1.5">
                <i class="fa-solid fa-plus"></i> Add Job
            </button>
        </div>
    </div>

    {{-- Create New Job Drawer --}}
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

    {{-- Main Workspace: Left Filters & Adjustments Panel + Right Board / List --}}
    <div class="flex flex-col lg:flex-row gap-4 items-start">
        {{-- Left Sidebar: Filters & Adjustments --}}
        <aside x-show="showFilters" class="w-full lg:w-64 shrink-0 bg-white rounded-[12px] border border-[#E2E8F0] p-4 shadow-sm text-xs space-y-4">
            <form method="GET" action="{{ route('app.jobs.index') }}" class="space-y-4">
                <input type="hidden" name="view_mode" value="{{ $viewMode }}">

                {{-- Adjustments --}}
                <div class="space-y-2.5">
                    <div class="font-bold text-sm text-[#163A3A] flex items-center gap-1.5">
                        <i class="fa-solid fa-gear text-[#0F766E]"></i> Adjustments
                    </div>

                    <label class="flex items-center gap-2 text-[#163A3A] cursor-pointer">
                        <input type="checkbox" name="ignore_holdups" value="1" @checked(request()->boolean('ignore_holdups')) class="accent-[#0F766E]">
                        <span>Ignore holdups</span>
                    </label>

                    <div>
                        <label class="block font-semibold text-[#526568] mb-1">Order by:</label>
                        <select name="order_by" class="w-full px-2.5 py-1.5 rounded border border-[#E2E8F0] bg-white">
                            <option value="deadline" @selected(request('order_by', 'deadline') === 'deadline')>Deadline</option>
                            <option value="priority" @selected(request('order_by') === 'priority')>Priority</option>
                            <option value="created_at" @selected(request('order_by') === 'created_at')>Created date</option>
                        </select>
                    </div>

                    <div>
                        <label class="block font-semibold text-[#526568] mb-1">Group by:</label>
                        <select name="group_by" class="w-full px-2.5 py-1.5 rounded border border-[#E2E8F0] bg-white">
                            <option value="phase" @selected($groupBy === 'phase')>Phase (Kanban)</option>
                            <option value="staff" @selected($groupBy === 'staff')>Staff member</option>
                            <option value="client" @selected($groupBy === 'client')>Client</option>
                            <option value="priority" @selected($groupBy === 'priority')>Priority</option>
                        </select>
                    </div>
                </div>

                <div class="border-t border-[#E2E8F0] pt-3 space-y-2.5">
                    <div class="font-bold text-sm text-[#163A3A] flex items-center gap-1.5">
                        <i class="fa-solid fa-filter text-[#0F766E]"></i> Filters
                    </div>

                    <div>
                        <label class="block text-[#526568] mb-1">Deadline before or equal to:</label>
                        <input type="date" name="deadline_to" value="{{ request('deadline_to') }}" class="w-full px-2.5 py-1.5 rounded border border-[#E2E8F0] bg-white">
                    </div>

                    <div>
                        <label class="block text-[#526568] mb-1">Search client or task names:</label>
                        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search..." class="w-full px-2.5 py-1.5 rounded border border-[#E2E8F0] bg-white">
                    </div>

                    <div>
                        <label class="block text-[#526568] mb-1">Job types:</label>
                        <select name="workflow_id" class="w-full px-2.5 py-1.5 rounded border border-[#E2E8F0] bg-white">
                            <option value="">All job types</option>
                            @foreach($workflows as $wf)
                                <option value="{{ $wf->id }}" @selected(request('workflow_id') == $wf->id)>{{ $wf->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[#526568] mb-1">Due state:</label>
                        <select name="due_state" class="w-full px-2.5 py-1.5 rounded border border-[#E2E8F0] bg-white">
                            <option value="all" @selected(request('due_state', 'all') === 'all')>All due + on hold</option>
                            <option value="overdue" @selected(request('due_state') === 'overdue')>Overdue only</option>
                            <option value="due_7" @selected(request('due_state') === 'due_7')>Due within 7 days</option>
                            <option value="due_30" @selected(request('due_state') === 'due_30')>Due within 30 days</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[#526568] mb-1">Status:</label>
                        <select name="phase" class="w-full px-2.5 py-1.5 rounded border border-[#E2E8F0] bg-white">
                            <option value="">Any</option>
                            @foreach($phases as $pk => $pl)
                                <option value="{{ $pk }}" @selected(request('phase') === $pk)>{{ $pl }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[#526568] mb-1">Priority:</label>
                        <select name="priority" class="w-full px-2.5 py-1.5 rounded border border-[#E2E8F0] bg-white">
                            <option value="">Any</option>
                            @foreach(['urgent', 'high', 'normal', 'low'] as $pr)
                                <option value="{{ $pr }}" @selected(request('priority') === $pr)>{{ ucfirst($pr) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[#526568] mb-1">Responsible staff:</label>
                        <select name="assigned_to" class="w-full px-2.5 py-1.5 rounded border border-[#E2E8F0] bg-white">
                            <option value="">All staff members</option>
                            @foreach($users as $u)
                                <option value="{{ $u->id }}" @selected(request('assigned_to') == $u->id)>{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[#526568] mb-1">Manager:</label>
                        <select name="manager_id" class="w-full px-2.5 py-1.5 rounded border border-[#E2E8F0] bg-white">
                            <option value="">All staff members</option>
                            @foreach($users as $u)
                                <option value="{{ $u->id }}" @selected(request('manager_id') == $u->id)>{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[#526568] mb-1">Client:</label>
                        <select name="client_id" class="w-full px-2.5 py-1.5 rounded border border-[#E2E8F0] bg-white">
                            <option value="">All clients</option>
                            @foreach($clients as $c)
                                <option value="{{ $c->id }}" @selected(request('client_id') == $c->id)>{{ $c->company_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex items-center gap-2 pt-1">
                        <button type="submit" class="flex-1 py-2 rounded-[6px] bg-[#0F766E] hover:bg-[#0D9488] text-white font-semibold">Apply</button>
                        <a href="{{ route('app.jobs.index') }}" class="px-3 py-2 rounded-[6px] border border-[#E2E8F0] text-[#526568] hover:text-[#163A3A] font-semibold">Reset</a>
                    </div>
                </div>
            </form>
        </aside>

        {{-- Right Main Area: List View OR Grouped Kanban Board --}}
        <div class="flex-1 min-w-0 w-full">
            @if($viewMode === 'list')
                <div class="bg-white rounded-[12px] border border-[#E2E8F0] overflow-x-auto shadow-sm">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-[#F4F8F8] border-b border-[#E2E8F0] font-appMono text-[#526568] uppercase">
                            <tr>
                                <th class="p-3.5">Task / Job</th>
                                <th class="p-3.5">Client</th>
                                <th class="p-3.5">Staff</th>
                                <th class="p-3.5">Due Date</th>
                                <th class="p-3.5">Priority</th>
                                <th class="p-3.5">Phase</th>
                                <th class="p-3.5">Approval</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E2E8F0]">
                            @forelse($jobs as $job)
                                <tr class="hover:bg-[#F4F8F8]/60">
                                    <td class="p-3.5 font-semibold text-[#163A3A]">{{ $job->title }}</td>
                                    <td class="p-3.5 text-[#526568]">{{ $job->client?->company_name ?? 'Practice' }}</td>
                                    <td class="p-3.5">{{ $job->assignee?->name ?? 'Unassigned' }}</td>
                                    <td class="p-3.5 font-appMono {{ $job->due_date && $job->due_date->isPast() && $job->phase !== 'completed' ? 'text-red-600 font-bold' : '' }}">{{ $job->due_date?->format('d M Y') ?? '—' }}</td>
                                    <td class="p-3.5 uppercase font-appMono text-[10px]">{{ $job->priority }}</td>
                                    <td class="p-3.5">
                                        <form method="POST" action="{{ route('app.jobs.phase', $job) }}">
                                            @csrf @method('PATCH')
                                            <select name="phase" onchange="this.form.submit()" class="px-2 py-1 rounded border border-[#E2E8F0] bg-white text-[11px]">
                                                @foreach($phases as $pk => $pl)
                                                    <option value="{{ $pk }}" @selected($job->phase === $pk)>{{ $pl }}</option>
                                                @endforeach
                                            </select>
                                        </form>
                                    </td>
                                    <td class="p-3.5 text-[10px]">
                                        <span class="px-2 py-0.5 rounded font-semibold bg-slate-100 text-slate-700">
                                            {{ $job->approval_status === 'approved' ? 'L2 Approved' : ($job->approval_status === 'l1_approved' ? 'L1 Reviewed' : ($job->approval_status === 'rejected' ? 'Returned' : 'Unreviewed')) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="p-6 text-center text-[#94A3A8]">No jobs match the selected filters.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @else
                <div class="flex gap-4 overflow-x-auto pb-4">
                    @foreach($groupedColumns as $colLabel => $colJobs)
                        <div class="w-72 shrink-0 bg-[#E2E8F0]/55 border border-[#E2E8F0] rounded-[12px] p-3 space-y-3 min-h-[380px]">
                            <div class="flex items-center justify-between text-xs font-semibold text-[#163A3A]">
                                <span class="truncate">{{ $colLabel }}</span>
                                <span class="px-2 py-0.5 rounded-full bg-white text-[#526568] border border-[#E2E8F0]">{{ $colJobs->count() }}</span>
                            </div>

                            @foreach($colJobs as $job)
                                <div class="bg-white rounded-[10px] border border-[#E2E8F0] p-3.5 space-y-2.5 text-xs shadow-sm">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="font-semibold text-[#163A3A] leading-snug">{{ $job->title }}</div>
                                        <span class="px-1.5 py-0.5 rounded font-appMono text-[10px] {{ $job->priority === 'urgent' ? 'bg-red-100 text-red-700' : 'bg-[#F4F8F8] border border-[#E2E8F0] text-[#526568]' }}">{{ strtoupper($job->priority) }}</span>
                                    </div>
                                    <div class="text-[#526568]">{{ $job->client?->company_name ?? 'Practice' }} &middot; {{ $job->assignee?->name ?? 'Unassigned' }} &middot; Due {{ $job->due_date?->format('d M') ?? 'TBD' }}</div>
                                    <div class="text-[11px] font-appMono text-[#94A3A8]">Time: {{ $job->logged_minutes }}/{{ $job->budget_minutes }}m</div>

                                    @if($job->checklists->count())
                                        <div class="space-y-1 pt-1 border-t border-[#E2E8F0]">
                                            @foreach($job->checklists as $chk)
                                                <form method="POST" action="{{ route('app.checklists.toggle', $chk) }}">
                                                    @csrf
                                                    <button type="submit" class="w-full text-left flex items-center gap-2 text-[11px] {{ $chk->is_completed ? 'line-through text-[#94A3A8]' : 'text-[#526568]' }}">
                                                        <i class="fa-regular {{ $chk->is_completed ? 'fa-square-check text-[#0F766E]' : 'fa-square text-[#94A3A8]' }}"></i>
                                                        <span>{{ $chk->label }}</span>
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
                                            @if(in_array($job->approval_status, ['none', 'rejected', null, ''], true) && auth()->user()->canApproveLevel(1))
                                                <form method="POST" action="{{ route('app.jobs.approve', $job) }}">
                                                    @csrf @method('PATCH')
                                                    <input type="hidden" name="decision" value="l1_approve">
                                                    <button type="submit" style="background:#1D4ED8;color:#FFFFFF;" class="px-2 py-0.5 rounded font-semibold hover:opacity-90">L1 Review</button>
                                                </form>
                                            @elseif($job->approval_status === 'l1_approved' && auth()->user()->canApproveLevel(2))
                                                <form method="POST" action="{{ route('app.jobs.approve', $job) }}">
                                                    @csrf @method('PATCH')
                                                    <input type="hidden" name="decision" value="l2_approve">
                                                    <button type="submit" style="background:#0F766E;color:#FFFFFF;" class="px-2 py-0.5 rounded font-semibold hover:opacity-90">L2 Approve</button>
                                                </form>
                                                <form method="POST" action="{{ route('app.jobs.approve', $job) }}">
                                                    @csrf @method('PATCH')
                                                    <input type="hidden" name="decision" value="reject">
                                                    <button type="submit" style="background:#DC2626;color:#FFFFFF;" class="px-2 py-0.5 rounded font-semibold hover:opacity-90">Return</button>
                                                </form>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
