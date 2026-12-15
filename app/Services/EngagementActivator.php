<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\Client;
use App\Models\ClientEngagement;
use App\Models\EngagementDeadline;
use App\Models\EngagementDocument;
use App\Models\EngagementLetter;
use App\Models\JobChecklist;
use App\Models\PracticeJob;
use App\Models\Proposal;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EngagementActivator
{
    /**
     * Snapshot selected dynamic services into ClientEngagement records (and optionally proposal/LoE + activation).
     *
     * @return array<int, ClientEngagement>
     */
    public function createFromServices(
        Client $client,
        array $serviceIds,
        array $metrics = [],
        array $overrides = [],
        array $discounts = [],
        bool $generateProposal = true,
        bool $activateImmediately = false
    ): array {
        if (empty($serviceIds)) {
            return [];
        }

        $services = Service::with(['pricingSlabs', 'documentRequirements', 'deadlines', 'workflowStages'])
            ->whereIn('id', $serviceIds)
            ->get();

        if ($services->isEmpty()) {
            return [];
        }

        $calculator = app(ServicePricingCalculator::class);

        $createdEngagements = DB::transaction(function () use ($services, $metrics, $overrides, $discounts, $client, $calculator, $generateProposal) {
            $items = [];
            $annualSum = 0;
            $engagements = [];

            foreach ($services as $svc) {
                $metric = (float) ($metrics[$svc->id] ?? 1);
                $override = isset($overrides[$svc->id]) && $overrides[$svc->id] !== '' ? (float) $overrides[$svc->id] : null;
                $discount = isset($discounts[$svc->id]) && $discounts[$svc->id] !== '' ? (float) $discounts[$svc->id] : null;

                $calc = $calculator->calculate($svc, $metric, $override, 0, $discount);
                $annualSum += $calc['annualized_net_fee'];

                $items[] = [
                    'service_id' => $svc->id,
                    'name' => $svc->name,
                    'annual_fee' => $calc['annualized_net_fee'],
                    'net_fee' => $calc['net_fee'],
                ];

                $snapshot = [
                    'id' => $svc->id,
                    'name' => $svc->name,
                    'code' => $svc->code,
                    'category' => $svc->category,
                    'frequency' => $svc->frequency,
                    'included_activities' => $svc->included_activities ?? [],
                    'excluded_activities' => $svc->excluded_activities ?? [],
                    'deliverables' => $svc->deliverables ?? [],
                    'documents' => $svc->documentRequirements->map(fn ($d) => [
                        'name' => $d->name,
                        'description' => $d->description,
                        'instructions' => $d->instructions,
                        'requirement_type' => $d->requirement_type,
                        'condition_entity_types' => $d->condition_entity_types ?? [],
                        'accepted_formats' => $d->accepted_formats ?? ['pdf', 'xlsx', 'csv'],
                        'max_file_size_mb' => $d->max_file_size_mb,
                        'allow_multiple' => $d->allow_multiple,
                        'requires_verification' => $d->requires_verification,
                        'track_expiry' => $d->track_expiry,
                        'validity_days' => $d->validity_days,
                        'due_offset_days' => $d->due_offset_days,
                    ])->values()->all(),
                    'deadlines' => $svc->deadlines->map(fn ($dl) => [
                        'title' => $dl->title,
                        'deadline_category' => $dl->deadline_category,
                        'day_type' => $dl->day_type,
                        'offset_days' => $dl->offset_days,
                        'is_recurring' => $dl->is_recurring,
                        'recurrence_rule' => $dl->recurrence_rule,
                        'reminder_days_before' => $dl->reminder_days_before,
                    ])->values()->all(),
                    'stages' => $svc->workflowStages->map(fn ($st) => [
                        'name' => $st->name,
                        'description' => $st->description,
                        'default_assignee_id' => $st->default_assignee_id,
                        'due_offset_days' => $st->due_offset_days,
                    ])->values()->all(),
                ];

                $engagements[] = ClientEngagement::create([
                    'tenant_id' => $client->tenant_id,
                    'client_id' => $client->id,
                    'service_id' => $svc->id,
                    'created_by' => auth()->id(),
                    'reference' => 'ENG-' . strtoupper(Str::random(6)),
                    'service_name' => $svc->name,
                    'service_code' => $svc->code,
                    'scope_of_work' => $svc->scope_of_work ?: $svc->description,
                    'pricing_model' => $svc->pricing_model ?: 'fixed',
                    'agreed_fee' => $calc['net_fee'],
                    'billing_frequency' => $svc->frequency ?: 'annually',
                    'tax_rate' => $calc['tax_rate'],
                    'discount_amount' => $calc['discount_amount'],
                    'total_fee' => $calc['total_fee'],
                    'status' => 'draft',
                    'pricing_snapshot' => $calc,
                    'service_snapshot' => $snapshot,
                ]);
            }

            if ($generateProposal) {
                $proposal = Proposal::create([
                    'tenant_id' => $client->tenant_id,
                    'client_id' => $client->id,
                    'created_by' => auth()->id(),
                    'reference' => 'PROP-' . strtoupper(Str::random(6)),
                    'title' => "{$client->company_name} Service Proposal",
                    'client_type' => $client->business_type,
                    'annual_total' => $annualSum,
                    'monthly_total' => round($annualSum / 12, 2),
                    'include_vat' => true,
                    'status' => 'sent',
                    'items' => $items,
                    'sent_at' => now(),
                ]);

                $letter = EngagementLetter::create([
                    'tenant_id' => $client->tenant_id,
                    'proposal_id' => $proposal->id,
                    'client_id' => $client->id,
                    'type' => 'engagement',
                    'reference' => 'LOE-' . strtoupper(Str::random(6)),
                    'title' => "Engagement Letter: {$client->company_name}",
                    'body_html' => '<p>Agreed services: ' . collect($items)->pluck('name')->implode(', ') . '.</p>',
                    'annual_fee' => $annualSum,
                    'monthly_fee' => round($annualSum / 12, 2),
                    'status' => 'sent',
                    'signing_token' => Str::random(40),
                    'sent_at' => now(),
                ]);

                foreach ($engagements as $eng) {
                    $eng->update([
                        'proposal_id' => $proposal->id,
                        'engagement_letter_id' => $letter->id,
                        'status' => 'quoted',
                    ]);
                }
            }

            $client->update(['total_annual_fee' => $client->engagements()->sum('agreed_fee')]);

            return $engagements;
        });

        if ($activateImmediately) {
            foreach ($createdEngagements as $eng) {
                $this->activate($eng);
            }
        }

        return $createdEngagements;
    }
    public function activate(ClientEngagement $engagement): ClientEngagement
    {
        if ($engagement->status === 'active' && $engagement->activated_at) {
            return $engagement;
        }

        return DB::transaction(function () use ($engagement) {
            $client = $engagement->client;
            $snapshot = $engagement->service_snapshot ?? [];
            $baseDate = $engagement->starts_on ? Carbon::parse($engagement->starts_on) : now();

            $engagement->update([
                'status' => 'active',
                'activated_at' => now(),
                'starts_on' => $engagement->starts_on ?? now()->toDateString(),
            ]);

            // 1. Generate Required & Conditional Document Checklist
            foreach ($snapshot['documents'] ?? [] as $doc) {
                if (($doc['requirement_type'] ?? 'mandatory') === 'conditional') {
                    $allowedTypes = $doc['condition_entity_types'] ?? [];
                    if (! empty($allowedTypes) && ! in_array($client->business_type, $allowedTypes, true)) {
                        continue;
                    }
                }

                $dueDate = $baseDate->copy()->addDays((int) ($doc['due_offset_days'] ?? 14));
                EngagementDocument::create([
                    'tenant_id' => $engagement->tenant_id,
                    'client_engagement_id' => $engagement->id,
                    'client_id' => $client->id,
                    'document_name' => $doc['name'],
                    'description' => $doc['description'] ?? null,
                    'instructions' => $doc['instructions'] ?? null,
                    'requirement_type' => $doc['requirement_type'] ?? 'mandatory',
                    'accepted_formats' => $doc['accepted_formats'] ?? ['pdf', 'xlsx', 'csv'],
                    'max_file_size_mb' => (int) ($doc['max_file_size_mb'] ?? 10),
                    'allow_multiple' => ! empty($doc['allow_multiple']),
                    'requires_verification' => ! empty($doc['requires_verification']),
                    'status' => 'requested',
                    'due_date' => $dueDate->toDateString(),
                    'expires_at' => ! empty($doc['track_expiry']) && ! empty($doc['validity_days'])
                        ? $dueDate->copy()->addDays((int) $doc['validity_days'])->toDateString()
                        : null,
                ]);
            }

            // 2. Generate Deadlines (Statutory & Internal kept strictly separated by category)
            foreach ($snapshot['deadlines'] ?? [] as $dl) {
                $offset = (int) ($dl['offset_days'] ?? 30);
                $dueDate = ($dl['day_type'] ?? 'calendar') === 'working'
                    ? $baseDate->copy()->addWeekdays($offset)
                    : $baseDate->copy()->addDays($offset);

                EngagementDeadline::create([
                    'tenant_id' => $engagement->tenant_id,
                    'client_engagement_id' => $engagement->id,
                    'client_id' => $client->id,
                    'assigned_to' => $client->manager_id ?? auth()->id(),
                    'title' => $dl['title'],
                    'deadline_category' => $dl['deadline_category'] ?? 'internal_processing',
                    'due_date' => $dueDate->toDateString(),
                    'status' => 'pending',
                ]);
            }

            // 3. Generate Internal Practice Job & Workflow Stage Checklists
            $stages = $snapshot['stages'] ?? [];
            $primaryAssignee = $stages[0]['default_assignee_id'] ?? $client->manager_id ?? auth()->id();
            $maxOffset = collect($stages)->max('due_offset_days') ?? 28;

            $job = PracticeJob::create([
                'tenant_id' => $engagement->tenant_id,
                'client_id' => $client->id,
                'assigned_to' => $primaryAssignee ?: auth()->id(),
                'title' => "{$engagement->service_name} ({$engagement->reference})",
                'phase' => 'to_do',
                'priority' => 'normal',
                'due_date' => $baseDate->copy()->addDays((int) $maxOffset)->toDateString(),
                'period_label' => ucfirst($engagement->billing_frequency),
                'notes' => "Auto-generated from engagement {$engagement->reference}",
            ]);

            foreach ($stages as $idx => $stage) {
                JobChecklist::create([
                    'practice_job_id' => $job->id,
                    'label' => $stage['name'] . (! empty($stage['due_offset_days']) ? " (+{$stage['due_offset_days']}d)" : ''),
                    'is_completed' => false,
                    'sort_order' => $idx,
                ]);
            }

            // 4. Create Notifications (Firm + Client)
            NotificationService::notifyFirm(
                $engagement->tenant_id,
                $client->id,
                $primaryAssignee ?: auth()->id(),
                'engagement_activated',
                "Engagement Activated: {$client->company_name}",
                "{$engagement->service_name} ({$engagement->reference}) is active with generated documents, deadlines, and tasks.",
                route('app.clients.hub', ['client' => $client->id, 'section' => 'engagements'])
            );

            NotificationService::notifyClient(
                $client,
                'engagement_activated',
                "Service Activated: {$engagement->service_name}",
                "Your {$engagement->service_name} engagement ({$engagement->reference}) is now active. Check your required documents and deadlines.",
                route('portal.documents')
            );

            return $engagement->fresh(['documents', 'deadlines']);
        });
    }
}
