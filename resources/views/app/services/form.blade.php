@extends('layouts.app')

@section('page_title', $service->exists ? 'Edit Service: ' . $service->name : 'Create Service')

@section('page_header_left')
    <div class="flex items-center gap-2 text-[15px]">
        <a href="{{ route('app.services.index') }}" class="text-[#64748B] hover:text-[#0F8B8D]"><i class="fa-solid fa-arrow-left"></i></a>
        <span class="font-bold text-[#172B4D]">{{ $service->exists ? 'Edit Service Template: ' . $service->name : 'Create Dynamic Service Template' }}</span>
    </div>
@endsection

@php
    $slabsInit = $service->exists && $service->pricingSlabs->isNotEmpty()
        ? $service->pricingSlabs->map(fn($s) => [
            'min_value' => (string) $s->min_value,
            'max_value' => $s->max_value !== null ? (string) $s->max_value : '',
            'unit_price' => (string) $s->unit_price,
            'flat_fee' => (string) $s->flat_fee,
        ])->values()->all()
        : [];

    $docsInit = $service->exists && $service->documentRequirements->isNotEmpty()
        ? $service->documentRequirements->map(fn($d) => [
            'name' => $d->name,
            'description' => $d->description ?? '',
            'instructions' => $d->instructions ?? '',
            'requirement_type' => $d->requirement_type,
            'condition_entity_types' => $d->condition_entity_types ?? [],
            'accepted_formats_text' => implode(', ', $d->accepted_formats ?? ['pdf', 'xlsx', 'csv']),
            'max_file_size_mb' => $d->max_file_size_mb,
            'allow_multiple' => $d->allow_multiple,
            'requires_verification' => $d->requires_verification,
            'track_expiry' => $d->track_expiry,
            'validity_days' => $d->validity_days ?? '',
            'due_offset_days' => $d->due_offset_days,
        ])->values()->all()
        : [];

    $deadlinesInit = $service->exists && $service->deadlines->isNotEmpty()
        ? $service->deadlines->map(fn($dl) => [
            'title' => $dl->title,
            'deadline_category' => $dl->deadline_category,
            'day_type' => $dl->day_type,
            'offset_days' => $dl->offset_days,
            'is_recurring' => $dl->is_recurring,
            'recurrence_rule' => $dl->recurrence_rule ?? 'annual',
            'reminder_days_before' => $dl->reminder_days_before,
        ])->values()->all()
        : [];

    $stagesInit = $service->exists && $service->workflowStages->isNotEmpty()
        ? $service->workflowStages->map(fn($st) => [
            'name' => $st->name,
            'description' => $st->description ?? '',
            'default_assignee_id' => $st->default_assignee_id ?? '',
            'due_offset_days' => $st->due_offset_days,
        ])->values()->all()
        : [
            ['name' => 'Document Collection', 'description' => 'Collect and validate required client files', 'default_assignee_id' => '', 'due_offset_days' => 7],
            ['name' => 'Processing', 'description' => 'Prepare working papers and computations', 'default_assignee_id' => '', 'due_offset_days' => 14],
            ['name' => 'Review & Client Approval', 'description' => 'Partner review and client sign-off', 'default_assignee_id' => '', 'due_offset_days' => 21],
            ['name' => 'Final Delivery', 'description' => 'File submission and deliver final copy', 'default_assignee_id' => '', 'due_offset_days' => 28],
        ];
@endphp

@section('content')
<div x-data='{
    tab: "info",
    pricingModel: "{{ old("pricing_model", $service->pricing_model ?: "fixed") }}",
    slabs: @json(old("slabs", $slabsInit)),
    documents: @json(old("documents", $docsInit)),
    deadlines: @json(old("deadlines", $deadlinesInit)),
    stages: @json(old("stages", $stagesInit)),
    addSlab() { this.slabs.push({ min_value: 0, max_value: "", unit_price: 0, flat_fee: 0 }); },
    addDoc() { this.documents.push({ name: "", description: "", instructions: "", requirement_type: "mandatory", condition_entity_types: [], accepted_formats_text: "pdf, xlsx, csv, jpg, png", max_file_size_mb: 10, allow_multiple: false, requires_verification: true, track_expiry: false, validity_days: "", due_offset_days: 14 }); },
    addDeadline() { this.deadlines.push({ title: "", deadline_category: "internal_processing", day_type: "calendar", offset_days: 30, is_recurring: true, recurrence_rule: "annual", reminder_days_before: 7 }); },
    addStage() { this.stages.push({ name: "", description: "", default_assignee_id: "", due_offset_days: 7 }); }
}' class="max-w-6xl mx-auto space-y-5 text-xs">

    @if($errors->any())
        <div class="p-4 rounded-[10px] bg-red-50 border border-red-200 text-red-700">
            <div class="font-bold mb-1">Please fix the following validation issues:</div>
            <ul class="list-disc pl-4 space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Section Tabs --}}
    <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-2 flex flex-wrap gap-1.5 shadow-sm">
        @foreach([
            'info' => ['Service Info & Scope', 'fa-solid fa-circle-info'],
            'pricing' => ['Dynamic Pricing & Slabs', 'fa-solid fa-sterling-sign'],
            'documents' => ['Required Documents', 'fa-regular fa-folder-open'],
            'deadlines' => ['Deadlines (Internal & Statutory)', 'fa-regular fa-calendar-check'],
            'workflow' => ['Workflow Stages', 'fa-solid fa-diagram-project'],
        ] as $tKey => $tMeta)
            <button type="button" @click="tab = '{{ $tKey }}'"
                    :class="tab === '{{ $tKey }}' ? 'bg-[#172B4D] text-white' : 'text-[#64748B] hover:bg-[#F7F9FC] hover:text-[#172B4D]'"
                    class="px-3.5 py-2 rounded-[8px] font-semibold inline-flex items-center gap-2 transition-colors">
                <i class="{{ $tMeta[1] }}"></i>
                <span>{{ $tMeta[0] }}</span>
            </button>
        @endforeach
    </div>

    <form method="POST" action="{{ $service->exists ? route('app.services.update', $service) : route('app.services.store') }}" class="space-y-6">
        @csrf
        @if($service->exists) @method('PUT') @endif

        {{-- TAB 1: SERVICE INFO & SCOPE --}}
        <div x-show="tab === 'info'" class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-4">
            <h2 class="text-base font-bold text-[#172B4D] border-b border-[#E2E8F0] pb-2">Service Definition &amp; Scope</h2>
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Service Name <span class="text-red-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $service->name) }}" required placeholder="e.g. Statutory Year-End Accounts" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">
                </div>
                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Unique Service Code <span class="text-red-500">*</span></label>
                    <input type="text" name="code" value="{{ old('code', $service->code) }}" required placeholder="e.g. ACC-LTD-YR" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0] font-mono uppercase">
                </div>
                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Frequency <span class="text-red-500">*</span></label>
                    <select name="frequency" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0] bg-white">
                        @foreach(\App\Models\Service::FREQUENCIES as $fk => $fl)
                            <option value="{{ $fk }}" @selected(old('frequency', $service->frequency) === $fk)>{{ $fl }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Category <span class="text-red-500">*</span></label>
                    <input type="text" name="category" value="{{ old('category', $service->category) }}" required placeholder="e.g. Accounts & Tax" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">
                </div>
                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Subcategory</label>
                    <input type="text" name="subcategory" value="{{ old('subcategory', $service->subcategory) }}" placeholder="e.g. Statutory Filings" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">
                </div>
                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Parent Service (Optional Sub-Service)</label>
                    <select name="parent_id" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0] bg-white">
                        <option value="">Top-level service</option>
                        @foreach($parentServices as $ps)
                            <option value="{{ $ps->id }}" @selected(old('parent_id', $service->parent_id) == $ps->id)>{{ $ps->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Description</label>
                    <textarea name="description" rows="2" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">{{ old('description', $service->description) }}</textarea>
                </div>
                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Scope of Work</label>
                    <textarea name="scope_of_work" rows="2" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">{{ old('scope_of_work', $service->scope_of_work) }}</textarea>
                </div>
            </div>

            <div class="grid sm:grid-cols-3 gap-4">
                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Included Activities (1 per line)</label>
                    <textarea name="included_text" rows="3" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">{{ old('included_text', implode("\n", $service->included_activities ?? [])) }}</textarea>
                </div>
                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Excluded Activities (1 per line)</label>
                    <textarea name="excluded_text" rows="3" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">{{ old('excluded_text', implode("\n", $service->excluded_activities ?? [])) }}</textarea>
                </div>
                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Deliverables (1 per line)</label>
                    <textarea name="deliverables_text" rows="3" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">{{ old('deliverables_text', implode("\n", $service->deliverables ?? [])) }}</textarea>
                </div>
            </div>

            <div class="grid sm:grid-cols-2 gap-4 items-center">
                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Additional Chargeable Work</label>
                    <input type="text" name="additional_chargeable_work" value="{{ old('additional_chargeable_work', $service->additional_chargeable_work) }}" placeholder="e.g. HMRC enquiry representation billed separately" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">
                </div>
                <div class="pt-4">
                    <label class="inline-flex items-center gap-2 font-semibold text-[#172B4D] cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $service->is_active ?? true)) class="accent-[#0F8B8D]">
                        <span>Service template active &amp; selectable for clients</span>
                    </label>
                </div>
            </div>
        </div>

        {{-- TAB 2: DYNAMIC PRICING & SLABS --}}
        <div x-show="tab === 'pricing'" class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-5" style="display: none;">
            <h2 class="text-base font-bold text-[#172B4D] border-b border-[#E2E8F0] pb-2">Dynamic Pricing Rules</h2>
            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Pricing Model <span class="text-red-500">*</span></label>
                    <select name="pricing_model" x-model="pricingModel" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0] bg-white">
                        @foreach(\App\Models\Service::PRICING_MODELS as $pk => $pl)
                            <option value="{{ $pk }}">{{ $pl }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Measurement Unit</label>
                    <input type="text" name="unit_name" value="{{ old('unit_name', $service->unit_name) }}" placeholder="e.g. employee / transaction / hour" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">
                </div>
                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Base / Fixed Price</label>
                    <input type="number" step="0.01" min="0" name="base_price" value="{{ old('base_price', $service->base_price) }}" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">
                </div>
                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Hourly Rate</label>
                    <input type="number" step="0.01" min="0" name="hourly_rate" value="{{ old('hourly_rate', $service->hourly_rate) }}" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">
                </div>
                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Percentage Rate (%)</label>
                    <input type="number" step="0.001" min="0" max="100" name="percentage_rate" value="{{ old('percentage_rate', $service->percentage_rate) }}" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">
                </div>
                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Minimum Charge</label>
                    <input type="number" step="0.01" min="0" name="min_charge" value="{{ old('min_charge', $service->min_charge) }}" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">
                </div>
                <div>
                    <label class="block font-semibold text-[#172B4D] mb-1">Maximum Charge</label>
                    <input type="number" step="0.01" min="0" name="max_charge" value="{{ old('max_charge', $service->max_charge) }}" class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <label class="block font-semibold text-[#172B4D] mb-1">Disc %</label>
                        <input type="number" step="0.01" min="0" max="100" name="default_discount_pct" value="{{ old('default_discount_pct', $service->default_discount_pct) }}" class="w-full px-2 py-2 rounded-[8px] border border-[#E2E8F0]">
                    </div>
                    <div>
                        <label class="block font-semibold text-[#172B4D] mb-1">Tax %</label>
                        <input type="number" step="0.01" min="0" max="100" name="tax_rate" value="{{ old('tax_rate', $service->tax_rate) }}" class="w-full px-2 py-2 rounded-[8px] border border-[#E2E8F0]">
                    </div>
                    <div>
                        <label class="block font-semibold text-[#172B4D] mb-1">Curr</label>
                        <input type="text" name="currency" value="{{ old('currency', $service->currency ?: 'GBP') }}" class="w-full px-2 py-2 rounded-[8px] border border-[#E2E8F0]">
                    </div>
                </div>
            </div>

            <label class="inline-flex items-center gap-2 font-semibold text-[#172B4D] cursor-pointer">
                <input type="checkbox" name="allow_client_override" value="1" @checked(old('allow_client_override', $service->allow_client_override ?? true)) class="accent-[#0F8B8D]">
                <span>Allow client-specific negotiated pricing override during engagement</span>
            </label>

            {{-- Pricing Slabs Repeater --}}
            <div class="pt-4 border-t border-[#E2E8F0] space-y-3">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="font-bold text-[#172B4D]">Range / Progressive Pricing Slabs</h3>
                        <p class="text-[#64748B]">Ranges are validated on save to prevent overlaps or invalid min/max bounds.</p>
                    </div>
                    <button type="button" @click="addSlab()" class="px-3 py-1.5 rounded-[8px] border border-[#0F8B8D] text-[#0F8B8D] font-semibold hover:bg-[#0F8B8D]/5">+ Add Slab</button>
                </div>

                <template x-for="(slab, i) in slabs" :key="i">
                    <div class="grid sm:grid-cols-5 gap-3 p-3 rounded-[8px] bg-[#F7F9FC] border border-[#E2E8F0] items-end">
                        <div>
                            <label class="block text-[11px] font-semibold text-[#64748B] mb-1">Min Value</label>
                            <input type="number" step="0.01" :name="`slabs[${i}][min_value]`" x-model="slab.min_value" class="w-full px-2.5 py-1.5 rounded border border-[#E2E8F0] bg-white">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-[#64748B] mb-1">Max Value (blank = &infin;)</label>
                            <input type="number" step="0.01" :name="`slabs[${i}][max_value]`" x-model="slab.max_value" class="w-full px-2.5 py-1.5 rounded border border-[#E2E8F0] bg-white">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-[#64748B] mb-1">Flat Fee</label>
                            <input type="number" step="0.01" :name="`slabs[${i}][flat_fee]`" x-model="slab.flat_fee" class="w-full px-2.5 py-1.5 rounded border border-[#E2E8F0] bg-white">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-[#64748B] mb-1">Per-Unit Price</label>
                            <input type="number" step="0.01" :name="`slabs[${i}][unit_price]`" x-model="slab.unit_price" class="w-full px-2.5 py-1.5 rounded border border-[#E2E8F0] bg-white">
                        </div>
                        <button type="button" @click="slabs.splice(i, 1)" class="px-3 py-1.5 rounded border border-red-200 text-red-600 hover:bg-red-50 font-semibold">Remove</button>
                    </div>
                </template>
            </div>
        </div>

        {{-- TAB 3: REQUIRED DOCUMENTS --}}
        <div x-show="tab === 'documents'" class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-4" style="display: none;">
            <div class="flex items-center justify-between border-b border-[#E2E8F0] pb-2">
                <div>
                    <h2 class="text-base font-bold text-[#172B4D]">Service Document Requirements</h2>
                    <p class="text-[#64748B]">Configure mandatory, optional, and conditional client document checklists.</p>
                </div>
                <button type="button" @click="addDoc()" class="px-3.5 py-1.5 rounded-[8px] bg-[#0F8B8D] text-white font-semibold">+ Add Document Requirement</button>
            </div>

            <template x-for="(doc, i) in documents" :key="i">
                <div class="p-4 rounded-[10px] bg-[#F7F9FC] border border-[#E2E8F0] space-y-3">
                    <div class="grid sm:grid-cols-4 gap-3">
                        <div class="sm:col-span-2">
                            <label class="block font-semibold text-[#172B4D] mb-1">Document Name</label>
                            <input type="text" :name="`documents[${i}][name]`" x-model="doc.name" placeholder="e.g. Prior Year Trial Balance" class="w-full px-3 py-1.5 rounded border border-[#E2E8F0] bg-white">
                        </div>
                        <div>
                            <label class="block font-semibold text-[#172B4D] mb-1">Requirement Type</label>
                            <select :name="`documents[${i}][requirement_type]`" x-model="doc.requirement_type" class="w-full px-3 py-1.5 rounded border border-[#E2E8F0] bg-white">
                                <option value="mandatory">Mandatory</option>
                                <option value="optional">Optional</option>
                                <option value="conditional">Conditional (by Client Type)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-[#172B4D] mb-1">Due Offset (Days)</label>
                            <input type="number" :name="`documents[${i}][due_offset_days]`" x-model="doc.due_offset_days" class="w-full px-3 py-1.5 rounded border border-[#E2E8F0] bg-white">
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block font-semibold text-[#172B4D] mb-1">Accepted Formats</label>
                            <input type="text" :name="`documents[${i}][accepted_formats_text]`" x-model="doc.accepted_formats_text" class="w-full px-3 py-1.5 rounded border border-[#E2E8F0] bg-white">
                        </div>
                        <div>
                            <label class="block font-semibold text-[#172B4D] mb-1">Max File Size (MB)</label>
                            <input type="number" min="1" :name="`documents[${i}][max_file_size_mb]`" x-model="doc.max_file_size_mb" class="w-full px-3 py-1.5 rounded border border-[#E2E8F0] bg-white">
                        </div>
                        <div>
                            <label class="block font-semibold text-[#172B4D] mb-1">Validity Days (if expiring)</label>
                            <input type="number" :name="`documents[${i}][validity_days]`" x-model="doc.validity_days" placeholder="Optional" class="w-full px-3 py-1.5 rounded border border-[#E2E8F0] bg-white">
                        </div>
                    </div>

                    <div x-show="doc.requirement_type === 'conditional'" class="flex flex-wrap gap-3 pt-1">
                        <span class="font-semibold text-[#172B4D]">Apply when client type is:</span>
                        @foreach(['Limited Company', 'Sole Trader', 'Partnership', 'Limited Liability Partnership', 'Individual'] as $ct)
                            <label class="inline-flex items-center gap-1.5">
                                <input type="checkbox" :name="`documents[${i}][condition_entity_types][]`" value="{{ $ct }}" x-model="doc.condition_entity_types" class="accent-[#0F8B8D]">
                                <span>{{ $ct }}</span>
                            </label>
                        @endforeach
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                        <div class="flex flex-wrap gap-4">
                            <label class="inline-flex items-center gap-1.5"><input type="checkbox" :name="`documents[${i}][allow_multiple]`" value="1" x-model="doc.allow_multiple" class="accent-[#0F8B8D]"> Multiple uploads</label>
                            <label class="inline-flex items-center gap-1.5"><input type="checkbox" :name="`documents[${i}][requires_verification]`" value="1" x-model="doc.requires_verification" class="accent-[#0F8B8D]"> Verification required</label>
                            <label class="inline-flex items-center gap-1.5"><input type="checkbox" :name="`documents[${i}][track_expiry]`" value="1" x-model="doc.track_expiry" class="accent-[#0F8B8D]"> Track expiry</label>
                        </div>
                        <button type="button" @click="documents.splice(i, 1)" class="text-red-600 font-semibold hover:underline">Remove</button>
                    </div>
                </div>
            </template>
        </div>

        {{-- TAB 4: DEADLINES --}}
        <div x-show="tab === 'deadlines'" class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-4" style="display: none;">
            <div class="flex items-center justify-between border-b border-[#E2E8F0] pb-2">
                <div>
                    <h2 class="text-base font-bold text-[#172B4D]">Service Deadlines (Internal vs Statutory Separated)</h2>
                    <p class="text-[#64748B]">Statutory deadlines are tracked separately from internal processing and client document submission dates.</p>
                </div>
                <button type="button" @click="addDeadline()" class="px-3.5 py-1.5 rounded-[8px] bg-[#0F8B8D] text-white font-semibold">+ Add Deadline Rule</button>
            </div>

            <template x-for="(dl, i) in deadlines" :key="i">
                <div class="grid sm:grid-cols-6 gap-3 p-3.5 rounded-[8px] bg-[#F7F9FC] border border-[#E2E8F0] items-end">
                    <div class="sm:col-span-2">
                        <label class="block font-semibold text-[#172B4D] mb-1">Deadline Title</label>
                        <input type="text" :name="`deadlines[${i}][title]`" x-model="dl.title" placeholder="e.g. Statutory Accounts Filing" class="w-full px-2.5 py-1.5 rounded border border-[#E2E8F0] bg-white">
                    </div>
                    <div>
                        <label class="block font-semibold text-[#172B4D] mb-1">Category</label>
                        <select :name="`deadlines[${i}][deadline_category]`" x-model="dl.deadline_category" class="w-full px-2.5 py-1.5 rounded border border-[#E2E8F0] bg-white">
                            @foreach(\App\Models\ServiceDeadline::CATEGORIES as $dk => $dlbl)
                                <option value="{{ $dk }}">{{ $dlbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-[#172B4D] mb-1">Day Type</label>
                        <select :name="`deadlines[${i}][day_type]`" x-model="dl.day_type" class="w-full px-2.5 py-1.5 rounded border border-[#E2E8F0] bg-white">
                            <option value="calendar">Calendar Days</option>
                            <option value="working">Working Days</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-[#172B4D] mb-1">Offset Days</label>
                        <input type="number" :name="`deadlines[${i}][offset_days]`" x-model="dl.offset_days" class="w-full px-2.5 py-1.5 rounded border border-[#E2E8F0] bg-white">
                    </div>
                    <div class="flex items-center gap-2">
                        <label class="inline-flex items-center gap-1"><input type="checkbox" :name="`deadlines[${i}][is_recurring]`" value="1" x-model="dl.is_recurring" class="accent-[#0F8B8D]"> Recur</label>
                        <button type="button" @click="deadlines.splice(i, 1)" class="ml-auto px-2.5 py-1.5 rounded border border-red-200 text-red-600"><i class="fa-regular fa-trash-can"></i></button>
                    </div>
                </div>
            </template>
        </div>

        {{-- TAB 5: WORKFLOW STAGES --}}
        <div x-show="tab === 'workflow'" class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-4" style="display: none;">
            <div class="flex items-center justify-between border-b border-[#E2E8F0] pb-2">
                <div>
                    <h2 class="text-base font-bold text-[#172B4D]">Service Workflow Stages</h2>
                    <p class="text-[#64748B]">Define the ordered processing stages and default staff assignments generated when a client activates this service.</p>
                </div>
                <button type="button" @click="addStage()" class="px-3.5 py-1.5 rounded-[8px] bg-[#0F8B8D] text-white font-semibold">+ Add Stage</button>
            </div>

            <template x-for="(st, i) in stages" :key="i">
                <div class="grid sm:grid-cols-5 gap-3 p-3.5 rounded-[8px] bg-[#F7F9FC] border border-[#E2E8F0] items-end">
                    <div>
                        <label class="block font-semibold text-[#172B4D] mb-1">Stage Name</label>
                        <input type="text" :name="`stages[${i}][name]`" x-model="st.name" class="w-full px-2.5 py-1.5 rounded border border-[#E2E8F0] bg-white">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block font-semibold text-[#172B4D] mb-1">Description</label>
                        <input type="text" :name="`stages[${i}][description]`" x-model="st.description" class="w-full px-2.5 py-1.5 rounded border border-[#E2E8F0] bg-white">
                    </div>
                    <div>
                        <label class="block font-semibold text-[#172B4D] mb-1">Default Staff</label>
                        <select :name="`stages[${i}][default_assignee_id]`" x-model="st.default_assignee_id" class="w-full px-2.5 py-1.5 rounded border border-[#E2E8F0] bg-white">
                            <option value="">Unassigned</option>
                            @foreach($staff as $u)
                                <option value="{{ $u->id }}">{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-end gap-2">
                        <div class="flex-1">
                            <label class="block font-semibold text-[#172B4D] mb-1">Offset (d)</label>
                            <input type="number" :name="`stages[${i}][due_offset_days]`" x-model="st.due_offset_days" class="w-full px-2 py-1.5 rounded border border-[#E2E8F0] bg-white">
                        </div>
                        <button type="button" @click="stages.splice(i, 1)" class="px-2.5 py-1.5 rounded border border-red-200 text-red-600"><i class="fa-regular fa-trash-can"></i></button>
                    </div>
                </div>
            </template>
        </div>

        <div class="flex items-center justify-between pt-2">
            <a href="{{ route('app.services.index') }}" class="px-4 py-2 rounded-[8px] border border-[#E2E8F0] bg-white text-[#64748B] font-semibold">Back to Services</a>
            <button type="submit" class="px-6 py-2.5 rounded-[8px] bg-[#0F8B8D] hover:bg-[#0c7476] text-white font-semibold inline-flex items-center gap-2">
                <i class="fa-regular fa-floppy-disk"></i>
                <span>{{ $service->exists ? 'Save Service Template' : 'Create Service Template' }}</span>
            </button>
        </div>
    </form>
</div>
@endsection
