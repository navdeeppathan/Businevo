<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use App\Services\ServicePricingCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

class ServiceController extends Controller
{
    public function index(): View
    {
        $services = Service::with(['parent', 'pricingSlabs', 'documentRequirements', 'deadlines', 'workflowStages'])
            ->orderBy('category')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('app.services.index', [
            'services' => $services,
            'tenant' => Tenant::find(auth()->user()->tenant_id),
        ]);
    }

    public function create(): View
    {
        return view('app.services.form', [
            'service' => new Service([
                'frequency' => 'annually',
                'pricing_model' => 'fixed',
                'tax_rate' => 20,
                'currency' => Tenant::find(auth()->user()->tenant_id)?->currency ?? 'GBP',
                'allow_client_override' => true,
                'is_active' => true,
            ]),
            'parentServices' => Service::whereNull('parent_id')->orderBy('name')->get(),
            'staff' => User::where('tenant_id', auth()->user()->tenant_id)->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $service = $this->saveService($request, new Service());

        return redirect()->route('app.services.edit', $service)
            ->with('success', "Service \"{$service->name}\" created. You can assign it to clients anytime.");
    }

    public function edit(Service $service): View
    {
        $service->load(['pricingSlabs', 'documentRequirements', 'deadlines', 'workflowStages']);

        return view('app.services.form', [
            'service' => $service,
            'parentServices' => Service::whereNull('parent_id')->where('id', '!=', $service->id)->orderBy('name')->get(),
            'staff' => User::where('tenant_id', auth()->user()->tenant_id)->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Service $service): RedirectResponse
    {
        $this->saveService($request, $service);

        return redirect()->route('app.services.edit', $service)
            ->with('success', "Service template \"{$service->name}\" updated. Existing client engagements remain untouched.");
    }

    public function destroy(Service $service): RedirectResponse
    {
        $service->delete();

        return redirect()->route('app.services.index')->with('success', 'Service template deleted.');
    }

    public function calculatePreview(Request $request, Service $service, ServicePricingCalculator $calculator): JsonResponse
    {
        $metric = (float) $request->input('metric', 1);
        $override = $request->filled('override_fee') ? (float) $request->input('override_fee') : null;
        $additional = (float) $request->input('additional_charges', 0);
        $discount = $request->filled('discount_pct') ? (float) $request->input('discount_pct') : null;

        return response()->json($calculator->calculate($service, $metric, $override, $additional, $discount));
    }

    private function saveService(Request $request, Service $service): Service
    {
        $tenantId = auth()->user()->tenant_id;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => [
                'required', 'string', 'max:40',
                Rule::unique('services', 'code')
                    ->where(fn ($q) => $q->where('tenant_id', $tenantId))
                    ->ignore($service->id),
            ],
            'category' => ['required', 'string', 'max:80'],
            'subcategory' => ['nullable', 'string', 'max:80'],
            'parent_id' => ['nullable', 'exists:services,id'],
            'description' => ['nullable', 'string', 'max:2000'],
            'scope_of_work' => ['nullable', 'string', 'max:5000'],
            'included_text' => ['nullable', 'string'],
            'excluded_text' => ['nullable', 'string'],
            'deliverables_text' => ['nullable', 'string'],
            'frequency' => ['required', Rule::in(array_keys(Service::FREQUENCIES))],
            'additional_chargeable_work' => ['nullable', 'string', 'max:2000'],
            'pricing_model' => ['required', Rule::in(array_keys(Service::PRICING_MODELS))],
            'unit_name' => ['nullable', 'string', 'max:40'],
            'base_price' => ['nullable', 'numeric', 'min:0'],
            'hourly_rate' => ['nullable', 'numeric', 'min:0'],
            'percentage_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'min_charge' => ['nullable', 'numeric', 'min:0'],
            'max_charge' => ['nullable', 'numeric', 'min:0'],
            'default_discount_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'currency' => ['required', 'string', 'max:10'],
            'allow_client_override' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'slabs' => ['nullable', 'array'],
            'documents' => ['nullable', 'array'],
            'deadlines' => ['nullable', 'array'],
            'stages' => ['nullable', 'array'],
        ]);

        if (! empty($validated['min_charge']) && ! empty($validated['max_charge']) && $validated['min_charge'] > $validated['max_charge']) {
            throw ValidationException::withMessages(['max_charge' => 'Maximum charge must be greater than or equal to minimum charge.']);
        }

        $slabs = collect($request->input('slabs', []))
            ->filter(fn ($s) => isset($s['min_value']) && $s['min_value'] !== '')
            ->values()
            ->all();

        try {
            ServicePricingCalculator::validateSlabs($slabs);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['slabs' => $e->getMessage()]);
        }

        $splitLines = fn (?string $txt) => collect(preg_split('/\r\n|\r|\n/', $txt ?? ''))
            ->map(fn ($v) => trim($v))->filter()->values()->all();

        return DB::transaction(function () use ($validated, $service, $slabs, $request, $splitLines, $tenantId) {
            $service->fill([
                'tenant_id' => $tenantId,
                'parent_id' => $validated['parent_id'] ?? null,
                'name' => $validated['name'],
                'code' => strtoupper(trim($validated['code'])),
                'category' => $validated['category'],
                'subcategory' => $validated['subcategory'] ?? null,
                'description' => $validated['description'] ?? null,
                'scope_of_work' => $validated['scope_of_work'] ?? null,
                'included_activities' => $splitLines($validated['included_text'] ?? null),
                'excluded_activities' => $splitLines($validated['excluded_text'] ?? null),
                'deliverables' => $splitLines($validated['deliverables_text'] ?? null),
                'frequency' => $validated['frequency'],
                'additional_chargeable_work' => $validated['additional_chargeable_work'] ?? null,
                'pricing_model' => $validated['pricing_model'],
                'pricing_type' => $validated['pricing_model'],
                'unit_name' => $validated['unit_name'] ?? null,
                'base_price' => $validated['base_price'] ?? 0,
                'default_annual_fee' => $validated['base_price'] ?? 0,
                'hourly_rate' => $validated['hourly_rate'] ?? 0,
                'percentage_rate' => $validated['percentage_rate'] ?? 0,
                'min_charge' => $validated['min_charge'] ?? null,
                'max_charge' => $validated['max_charge'] ?? null,
                'default_discount_pct' => $validated['default_discount_pct'] ?? 0,
                'tax_rate' => $validated['tax_rate'] ?? 20,
                'currency' => $validated['currency'],
                'allow_client_override' => $request->boolean('allow_client_override', true),
                'is_active' => $request->boolean('is_active', true),
                'is_custom' => true,
            ]);
            $service->save();

            // Replace child template rows cleanly (existing ClientEngagements use snapshots and are never affected)
            $service->pricingSlabs()->delete();
            foreach ($slabs as $idx => $s) {
                $service->pricingSlabs()->create([
                    'min_value' => (float) $s['min_value'],
                    'max_value' => isset($s['max_value']) && $s['max_value'] !== '' ? (float) $s['max_value'] : null,
                    'unit_price' => (float) ($s['unit_price'] ?? 0),
                    'flat_fee' => (float) ($s['flat_fee'] ?? 0),
                    'sort_order' => $idx,
                ]);
            }

            $service->documentRequirements()->delete();
            foreach ($request->input('documents', []) as $idx => $doc) {
                if (empty(trim((string) ($doc['name'] ?? '')))) {
                    continue;
                }
                $formats = collect(explode(',', (string) ($doc['accepted_formats_text'] ?? 'pdf,xlsx,csv,jpg,png')))
                    ->map(fn ($f) => strtolower(trim($f)))->filter()->values()->all();
                $entities = collect($doc['condition_entity_types'] ?? [])->filter()->values()->all();

                $service->documentRequirements()->create([
                    'name' => trim($doc['name']),
                    'description' => $doc['description'] ?? null,
                    'instructions' => $doc['instructions'] ?? null,
                    'requirement_type' => $doc['requirement_type'] ?? 'mandatory',
                    'condition_entity_types' => $entities,
                    'accepted_formats' => $formats,
                    'max_file_size_mb' => min(2, max(1, (int) ($doc['max_file_size_mb'] ?? 2))),
                    'allow_multiple' => ! empty($doc['allow_multiple']),
                    'requires_verification' => ! empty($doc['requires_verification']),
                    'track_expiry' => ! empty($doc['track_expiry']),
                    'validity_days' => ! empty($doc['validity_days']) ? (int) $doc['validity_days'] : null,
                    'due_offset_days' => (int) ($doc['due_offset_days'] ?? 14),
                    'sort_order' => $idx,
                ]);
            }

            $service->deadlines()->delete();
            foreach ($request->input('deadlines', []) as $idx => $dl) {
                if (empty(trim((string) ($dl['title'] ?? '')))) {
                    continue;
                }
                $service->deadlines()->create([
                    'title' => trim($dl['title']),
                    'deadline_category' => $dl['deadline_category'] ?? 'internal_processing',
                    'day_type' => $dl['day_type'] ?? 'calendar',
                    'offset_days' => (int) ($dl['offset_days'] ?? 30),
                    'is_recurring' => ! empty($dl['is_recurring']),
                    'recurrence_rule' => $dl['recurrence_rule'] ?? null,
                    'reminder_days_before' => (int) ($dl['reminder_days_before'] ?? 7),
                    'sort_order' => $idx,
                ]);
            }

            $service->workflowStages()->delete();
            foreach ($request->input('stages', []) as $idx => $st) {
                if (empty(trim((string) ($st['name'] ?? '')))) {
                    continue;
                }
                $service->workflowStages()->create([
                    'name' => trim($st['name']),
                    'description' => $st['description'] ?? null,
                    'default_assignee_id' => ! empty($st['default_assignee_id']) ? (int) $st['default_assignee_id'] : null,
                    'due_offset_days' => (int) ($st['due_offset_days'] ?? 7),
                    'sort_order' => $idx,
                ]);
            }

            return $service;
        });
    }
}
