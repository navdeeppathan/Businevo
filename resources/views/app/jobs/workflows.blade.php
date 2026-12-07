@extends('layouts.app')

@section('page_title', 'Recurring Workflows')

@section('content')
<div class="grid lg:grid-cols-12 gap-6">
    <div class="lg:col-span-5 bg-white rounded-[12px] border border-[#E2E8F0] p-6 space-y-4 shadow-sm">
        <h2 class="font-semibold text-[#163A3A]">Create Workflow Template</h2>
        <form method="POST" action="{{ route('app.workflows.store') }}" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-[#163A3A] mb-1">Workflow Name</label>
                <input type="text" name="name" required placeholder="Monthly Payroll Run" class="w-full px-3 py-2 rounded border border-[#E2E8F0]">
            </div>
            <div>
                <label class="block font-semibold text-[#163A3A] mb-1">Linked Service</label>
                <select name="service_id" class="w-full px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                    @foreach($services as $svc)<option value="{{ $svc->id }}">{{ $svc->name }}</option>@endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-[#163A3A] mb-1">Frequency</label>
                    <select name="frequency" class="w-full px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                        <option value="monthly">Monthly</option>
                        <option value="quarterly">Quarterly</option>
                        <option value="annual">Annual</option>
                        <option value="one_off">One-off</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-[#163A3A] mb-1">Due Offset (Days)</label>
                    <input type="number" name="due_offset_days" value="30" required class="w-full px-3 py-2 rounded border border-[#E2E8F0]">
                </div>
            </div>
            <div>
                <label class="block font-semibold text-[#163A3A] mb-1">Default Checklist Steps (1 per line)</label>
                <textarea name="checklist_lines" rows="4" class="w-full px-3 py-2 rounded border border-[#E2E8F0]" placeholder="Collect hours&#10;Run payroll&#10;Submit FPS to HMRC"></textarea>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-[8px] bg-[#0F766E] hover:bg-[#0D9488] text-white font-semibold transition-colors">Save Workflow</button>
        </form>
    </div>

    <div class="lg:col-span-7 space-y-4">
        @foreach($workflows as $wf)
            <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-5 flex flex-wrap items-center justify-between gap-4 shadow-sm">
                <div>
                    <div class="font-semibold text-[#163A3A]">{{ $wf->name }}</div>
                    <div class="text-xs font-appMono text-[#526568]">
                        {{ ucfirst($wf->frequency) }} &middot; Due +{{ $wf->due_offset_days }}d &middot; {{ $wf->jobs_count }} jobs created &middot; {{ count($wf->default_checklists ?? []) }} checklist steps
                    </div>
                </div>
                <form method="POST" action="{{ route('app.workflows.spawn', $wf) }}">
                    @csrf
                    <button type="submit" class="px-4 py-2 rounded-[8px] bg-[#073B3A] hover:bg-[#0F766E] text-white text-xs font-semibold transition-colors">
                        Generate Jobs for Active Clients
                    </button>
                </form>
            </div>
        @endforeach
    </div>
</div>
@endsection
