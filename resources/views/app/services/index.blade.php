@extends('layouts.app')

@section('page_title', 'Service Management')

@section('page_header_left')
    <div class="flex items-center gap-2 text-[15px]">
        <span class="font-bold text-[#172B4D]">Service Management</span>
        <span class="text-[#64748B] text-xs">&middot; {{ $services->count() }} custom templates</span>
    </div>
@endsection

@section('content')
<div class="space-y-5">
    <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-5 flex flex-wrap items-center justify-between gap-4 shadow-sm">
        <div>
            <h1 class="text-lg font-bold text-[#172B4D]">{{ $tenant?->name ?? 'Practice' }} Service Catalogue</h1>
            <p class="text-xs text-[#64748B] mt-0.5">Define your firm's individual services, dynamic pricing rules, required documents, deadlines, and workflows. Client engagements snapshot these templates independently.</p>
        </div>
        <a href="{{ route('app.services.create') }}" class="px-4 py-2 rounded-[8px] bg-[#0F8B8D] hover:bg-[#0c7476] text-white text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
            <i class="fa-solid fa-plus"></i> Create Service
        </a>
    </div>

    @if($services->isEmpty())
        <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-14 text-center space-y-3 shadow-sm">
            <div class="w-12 h-12 rounded-full bg-[#0F8B8D]/10 text-[#0F8B8D] mx-auto flex items-center justify-center text-lg">
                <i class="fa-solid fa-sliders"></i>
            </div>
            <h2 class="text-base font-bold text-[#172B4D]">No services defined yet</h2>
            <p class="text-xs text-[#64748B] max-w-md mx-auto">
                Every accounting firm on Businevo defines its own services, pricing models, required client documents, statutory/internal deadlines, and workflow stages.
            </p>
            <a href="{{ route('app.services.create') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-[8px] bg-[#0F8B8D] hover:bg-[#0c7476] text-white text-xs font-semibold">
                <i class="fa-solid fa-plus"></i> Create Your First Service
            </a>
        </div>
    @else
        <div class="bg-white rounded-[12px] border border-[#E2E8F0] overflow-x-auto shadow-sm">
            <table class="w-full text-left text-xs">
                <thead class="bg-[#F7F9FC] border-b border-[#E2E8F0] text-[#64748B] font-semibold uppercase tracking-wider text-[11px]">
                    <tr>
                        <th class="p-3.5">Code &amp; Service</th>
                        <th class="p-3.5">Category</th>
                        <th class="p-3.5">Frequency</th>
                        <th class="p-3.5">Pricing Model</th>
                        <th class="p-3.5">Docs / Deadlines / Stages</th>
                        <th class="p-3.5">Status</th>
                        <th class="p-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    @foreach($services as $svc)
                        <tr class="hover:bg-[#F7F9FC]/70 transition-colors">
                            <td class="p-3.5">
                                <div class="font-bold text-[#172B4D]">{{ $svc->name }}</div>
                                <div class="font-mono text-[11px] text-[#64748B]">{{ $svc->code ?: 'NO-CODE' }}@if($svc->parent) &middot; Sub-service of {{ $svc->parent->name }}@endif</div>
                            </td>
                            <td class="p-3.5 text-[#64748B]">
                                {{ $svc->category }}@if($svc->subcategory) / {{ $svc->subcategory }}@endif
                            </td>
                            <td class="p-3.5 text-[#172B4D] capitalize">{{ \App\Models\Service::FREQUENCIES[$svc->frequency] ?? $svc->frequency }}</td>
                            <td class="p-3.5">
                                <div class="font-semibold text-[#172B4D]">{{ \App\Models\Service::PRICING_MODELS[$svc->pricing_model] ?? ucfirst($svc->pricing_model ?? 'fixed') }}</div>
                                <div class="font-mono text-[11px] text-[#0F8B8D]">
                                    @if($svc->pricing_model === 'hourly')
                                        {{ $svc->currency }} {{ number_format($svc->hourly_rate, 2) }}/hr
                                    @elseif($svc->pricing_model === 'percentage')
                                        {{ number_format($svc->percentage_rate, 2) }}%
                                    @else
                                        Base: {{ $svc->currency }} {{ number_format($svc->base_price ?: $svc->default_annual_fee, 2) }}
                                    @endif
                                </div>
                            </td>
                            <td class="p-3.5 font-mono text-[11px] text-[#64748B]">
                                {{ $svc->documentRequirements->count() }} docs &middot;
                                {{ $svc->deadlines->count() }} deadlines &middot;
                                {{ $svc->workflowStages->count() }} stages
                            </td>
                            <td class="p-3.5">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $svc->is_active ? 'bg-[#0F8B8D]/10 text-[#0F8B8D]' : 'bg-[#F7F9FC] text-[#64748B] border border-[#E2E8F0]' }}">
                                    {{ $svc->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="p-3.5 text-right whitespace-nowrap space-x-2">
                                <a href="{{ route('app.services.edit', $svc) }}" class="px-3 py-1.5 rounded-[6px] border border-[#E2E8F0] text-[#172B4D] hover:border-[#0F8B8D] hover:text-[#0F8B8D] font-semibold">Edit</a>
                                <form method="POST" action="{{ route('app.services.destroy', $svc) }}" class="inline" onsubmit="return confirm('Delete this service template? Existing client engagements remain untouched.')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1.5 rounded-[6px] border border-red-200 text-red-600 hover:bg-red-50"><i class="fa-regular fa-trash-can"></i></button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
