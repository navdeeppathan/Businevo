<?php

namespace App\Console\Commands;

use App\Models\AutomationRule;
use App\Models\ClientEngagement;
use App\Models\EngagementDeadline;
use App\Models\EngagementDocument;
use App\Models\EngagementLetter;
use App\Models\Message;
use App\Models\PracticeJob;
use App\Models\Tenant;
use App\Services\NotificationService;
use Illuminate\Console\Command;

class RunPracticeAutomations extends Command
{
    protected $signature = 'practice:run-automations';
    protected $description = 'Run automated client/staff reminders and recurring job generation across all active tenants.';

    public function handle(): int
    {
        $remindersSent = 0;
        $jobsSpawned = 0;

        $tenants = Tenant::all();

        foreach ($tenants as $tenant) {
            $activeRules = AutomationRule::withoutGlobalScope('tenant')
                ->where('tenant_id', $tenant->id)
                ->where('is_active', true)
                ->count();

            if ($activeRules > 0) {
                // 1. Deadline reminders (due within 7 days or overdue)
                $deadlines = EngagementDeadline::withoutGlobalScope('tenant')
                    ->with('client')
                    ->where('tenant_id', $tenant->id)
                    ->where('status', '!=', 'completed')
                    ->whereDate('due_date', '<=', now()->addDays(7)->toDateString())
                    ->get();

                foreach ($deadlines as $dl) {
                    if (! $dl->client) {
                        continue;
                    }
                    $alreadyToday = Message::withoutGlobalScope('tenant')
                        ->where('tenant_id', $tenant->id)
                        ->where('client_id', $dl->client_id)
                        ->where('subject', 'like', "%{$dl->title}%")
                        ->whereDate('created_at', now()->toDateString())
                        ->exists();

                    if ($alreadyToday) {
                        continue;
                    }

                    $dueStr = $dl->due_date->format('d M Y');
                    NotificationService::notifyClient(
                        $dl->client,
                        'deadline_reminder',
                        "Deadline Reminder: {$dl->title}",
                        "Your deadline \"{$dl->title}\" is due on {$dueStr}.",
                        route('portal.deadlines')
                    );
                    NotificationService::notifyFirm(
                        $tenant->id,
                        $dl->client_id,
                        $dl->assigned_to ?: $dl->client->manager_id,
                        'deadline_reminder',
                        "Deadline Due: {$dl->client->company_name}",
                        "{$dl->title} is due on {$dueStr}.",
                        route('app.clients.hub', ['client' => $dl->client_id, 'section' => 'engagements'])
                    );
                    Message::withoutGlobalScope('tenant')->create([
                        'tenant_id' => $tenant->id,
                        'client_id' => $dl->client_id,
                        'user_id' => $dl->client->manager_id,
                        'channel' => 'email',
                        'subject' => "Automated Reminder: {$dl->title} ({$dueStr})",
                        'body' => "Reminder sent for deadline {$dl->title} due {$dueStr}.",
                        'status' => 'sent',
                        'sent_at' => now(),
                    ]);
                    $remindersSent++;
                }

                // 2. Pending document & unsigned engagement letter reminders
                $pendingDocs = EngagementDocument::withoutGlobalScope('tenant')
                    ->with('client')
                    ->where('tenant_id', $tenant->id)
                    ->where('status', 'requested')
                    ->whereDate('due_date', '<=', now()->addDays(5)->toDateString())
                    ->get();

                foreach ($pendingDocs as $doc) {
                    if (! $doc->client) {
                        continue;
                    }
                    NotificationService::notifyClient(
                        $doc->client,
                        'document_reminder',
                        "Missing Document: {$doc->document_name}",
                        "Please upload \"{$doc->document_name}\" in your Client Portal.",
                        route('portal.documents')
                    );
                    $remindersSent++;
                }

                $unsignedLetters = EngagementLetter::withoutGlobalScope('tenant')
                    ->with('client')
                    ->where('tenant_id', $tenant->id)
                    ->where('status', 'sent')
                    ->whereDate('sent_at', '<=', now()->subDays(3)->toDateString())
                    ->get();

                foreach ($unsignedLetters as $letter) {
                    if (! $letter->client) {
                        continue;
                    }
                    NotificationService::notifyClient(
                        $letter->client,
                        'signature_reminder',
                        "Signature Pending: {$letter->reference}",
                        "Please review and sign {$letter->title} in your Client Portal.",
                        route('portal.agreements')
                    );
                    $remindersSent++;
                }
            }

            // 3. Recurring Job Scheduling for active engagements
            $engagements = ClientEngagement::withoutGlobalScope('tenant')
                ->with('client')
                ->where('tenant_id', $tenant->id)
                ->where('status', 'active')
                ->whereIn('billing_frequency', ['monthly', 'quarterly', 'annually'])
                ->get();

            $periodLabel = now()->format('Y-m');

            foreach ($engagements as $eng) {
                $engPeriod = match ($eng->billing_frequency) {
                    'monthly' => now()->format('M Y'),
                    'quarterly' => 'Q' . now()->quarter . ' ' . now()->year,
                    'annually' => 'FY ' . now()->year,
                    default => $periodLabel,
                };

                $exists = PracticeJob::withoutGlobalScope('tenant')
                    ->where('tenant_id', $tenant->id)
                    ->where('client_id', $eng->client_id)
                    ->where('title', 'like', "{$eng->service_name}%")
                    ->where('period_label', $engPeriod)
                    ->exists();

                if (! $exists) {
                    PracticeJob::withoutGlobalScope('tenant')->create([
                        'tenant_id' => $tenant->id,
                        'client_id' => $eng->client_id,
                        'assigned_to' => $eng->client?->manager_id,
                        'title' => "{$eng->service_name} ({$engPeriod})",
                        'phase' => 'to_do',
                        'priority' => 'normal',
                        'due_date' => now()->addDays(14)->toDateString(),
                        'period_label' => $engPeriod,
                    ]);
                    $jobsSpawned++;
                }
            }
        }

        $this->info("Practice automations complete: {$remindersSent} reminder(s), {$jobsSpawned} recurring job(s).");

        return self::SUCCESS;
    }
}
