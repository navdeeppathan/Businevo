<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\JobChecklist;
use App\Models\PracticeJob;
use App\Models\Service;
use App\Models\User;
use App\Models\Workflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JobController extends Controller
{
    public function index(Request $request)
    {
        $query = PracticeJob::with(['client.manager', 'assignee', 'checklists', 'workflow']);

        // Adjustments
        if ($request->boolean('ignore_holdups')) {
            $query->whereNotIn('phase', ['help_needed', 'waiting_on_client']);
        }

        // Filters
        if ($deadlineTo = $request->get('deadline_to')) {
            $query->whereDate('due_date', '<=', $deadlineTo);
        }
        if ($search = trim((string) $request->get('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhereHas('client', fn ($cq) => $cq->where('company_name', 'like', "%{$search}%"));
            });
        }
        if ($workflowId = $request->get('workflow_id')) {
            $query->where('workflow_id', $workflowId);
        }
        if ($dueState = $request->get('due_state')) {
            match ($dueState) {
                'overdue' => $query->where('phase', '!=', 'completed')->whereDate('due_date', '<', now()->toDateString()),
                'due_7' => $query->where('phase', '!=', 'completed')->whereBetween('due_date', [now()->toDateString(), now()->addDays(7)->toDateString()]),
                'due_30' => $query->where('phase', '!=', 'completed')->whereBetween('due_date', [now()->toDateString(), now()->addDays(30)->toDateString()]),
                default => null,
            };
        }
        if ($phase = $request->get('phase')) {
            $query->where('phase', $phase);
        }
        if ($priority = $request->get('priority')) {
            $query->where('priority', $priority);
        }
        if ($assigneeId = $request->get('assigned_to')) {
            $query->where('assigned_to', $assigneeId);
        }
        if ($managerId = $request->get('manager_id')) {
            $query->whereHas('client', fn ($cq) => $cq->where('manager_id', $managerId));
        }
        if ($clientId = $request->get('client_id')) {
            $query->where('client_id', $clientId);
        }

        $orderBy = $request->get('order_by', 'deadline');
        if ($orderBy === 'priority') {
            $query->orderByRaw("FIELD(priority, 'urgent', 'high', 'normal', 'low')")->orderBy('due_date');
        } elseif ($orderBy === 'created_at') {
            $query->latest();
        } else {
            $query->orderByRaw('due_date IS NULL')->orderBy('due_date');
        }

        $jobs = $query->get();

        if ($request->boolean('export')) {
            return response()->streamDownload(function () use ($jobs) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Title', 'Client', 'Phase', 'Priority', 'Assignee', 'Due Date', 'Approval Status', 'Logged Mins', 'Budget Mins']);
                foreach ($jobs as $j) {
                    fputcsv($out, [
                        $j->title,
                        $j->client?->company_name ?? '',
                        PracticeJob::PHASES[$j->phase] ?? $j->phase,
                        ucfirst($j->priority),
                        $j->assignee?->name ?? 'Unassigned',
                        $j->due_date?->format('Y-m-d') ?? '',
                        $j->approval_status ?? 'none',
                        $j->logged_minutes,
                        $j->budget_minutes,
                    ]);
                }
                fclose($out);
            }, 'businevo-jobs-export.csv', ['Content-Type' => 'text/csv']);
        }

        $groupBy = $request->get('group_by', 'phase');
        $viewMode = $request->get('view_mode', 'kanban');

        $groupedColumns = match ($groupBy) {
            'staff' => $jobs->groupBy(fn ($j) => $j->assignee?->name ?? 'Unassigned'),
            'client' => $jobs->groupBy(fn ($j) => $j->client?->company_name ?? 'Practice'),
            'priority' => collect(['urgent' => 'Urgent', 'high' => 'High', 'normal' => 'Normal', 'low' => 'Low'])
                ->mapWithKeys(fn ($label, $key) => [$label => $jobs->where('priority', $key)->values()]),
            default => collect(PracticeJob::PHASES)
                ->mapWithKeys(fn ($label, $key) => [$label => $jobs->where('phase', $key)->values()]),
        };

        return view('app.jobs.index', [
            'phases' => PracticeJob::PHASES,
            'jobs' => $jobs,
            'jobsByPhase' => $jobs->groupBy('phase'),
            'groupedColumns' => $groupedColumns,
            'groupBy' => $groupBy,
            'viewMode' => $viewMode,
            'clients' => Client::orderBy('company_name')->get(),
            'users' => User::where('tenant_id', auth()->user()->tenant_id)->where('is_active', true)->orderBy('name')->get(),
            'workflows' => Workflow::where('is_active', true)->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'workflow_id' => ['nullable', 'exists:workflows,id'],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'title' => ['required', 'string', 'max:180'],
            'phase' => ['required', 'in:' . implode(',', array_keys(PracticeJob::PHASES))],
            'priority' => ['required', 'in:low,normal,high,urgent'],
            'due_date' => ['nullable', 'date'],
            'budget_minutes' => ['nullable', 'integer', 'min:15'],
            'period_label' => ['nullable', 'string', 'max:60'],
        ]);

        $job = PracticeJob::create($validated);

        if ($job->client) {
            \App\Services\NotificationService::notifyClient(
                $job->client,
                'job_created',
                "Work Scheduled: {$job->title}",
                "Your accounting team created task \"{$job->title}\".",
                route('portal.services')
            );
        }

        if ($job->workflow_id) {
            $workflow = Workflow::find($job->workflow_id);
            foreach ($workflow->default_checklists ?? [] as $idx => $label) {
                JobChecklist::create([
                    'practice_job_id' => $job->id,
                    'label' => $label,
                    'sort_order' => $idx + 1,
                ]);
            }
        }

        return back()->with('success', "Job '{$job->title}' created.");
    }

    public function updatePhase(Request $request, PracticeJob $job): RedirectResponse
    {
        $validated = $request->validate([
            'phase' => ['required', 'in:' . implode(',', array_keys(PracticeJob::PHASES))],
        ]);

        $job->update([
            'phase' => $validated['phase'],
            'completed_at' => $validated['phase'] === 'completed' ? now() : null,
        ]);

        if ($job->client) {
            $phaseLabel = PracticeJob::PHASES[$job->phase] ?? ucfirst($job->phase);
            \App\Services\NotificationService::notifyClient(
                $job->client,
                'job_updated',
                "Work Update: {$job->title}",
                "Status updated to {$phaseLabel}.",
                route('portal.services')
            );
        }

        return back()->with('success', 'Job phase updated.');
    }

    public function approve(Request $request, PracticeJob $job): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:l1_approve,l2_approve,reject'],
        ]);

        $user = auth()->user();

        if ($validated['decision'] === 'l1_approve') {
            abort_unless($user->canApproveLevel(1), 403);
            $job->update([
                'approval_status' => 'l1_approved',
                'l1_approved_by' => $user->id,
                'l1_approved_at' => now(),
            ]);
            $msg = "Job '{$job->title}' passed Level 1 (Manager) review.";
        } elseif ($validated['decision'] === 'l2_approve') {
            abort_unless($user->canApproveLevel(2), 403);
            $job->update([
                'approval_status' => 'approved',
                'l2_approved_by' => $user->id,
                'l2_approved_at' => now(),
                'phase' => $job->phase === 'ready_to_file' ? 'sent_to_client' : $job->phase,
            ]);
            if ($job->client) {
                \App\Services\NotificationService::notifyClient(
                    $job->client,
                    'job_approved',
                    "Work Approved: {$job->title}",
                    "{$job->title} has passed final partner review and is ready.",
                    route('portal.services')
                );
            }
            $msg = "Job '{$job->title}' passed Level 2 (Partner) final approval.";
        } else {
            abort_unless($user->canApproveLevel(1), 403);
            $job->update([
                'approval_status' => 'rejected',
                'phase' => 'in_progress',
            ]);
            $msg = "Job '{$job->title}' returned for revision.";
        }

        return back()->with('success', $msg);
    }

    public function calendar(Request $request): View
    {
        $monthParam = $request->get('month', now()->format('Y-m'));
        $monthStart = \Carbon\Carbon::createFromFormat('Y-m', $monthParam)->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();

        $jobsByDate = PracticeJob::whereBetween('due_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->get()
            ->groupBy(fn ($j) => $j->due_date->toDateString());

        $deadlinesByDate = \App\Models\EngagementDeadline::whereBetween('due_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->get()
            ->groupBy(fn ($d) => $d->due_date->toDateString());

        return view('app.jobs.calendar', compact('monthStart', 'jobsByDate', 'deadlinesByDate'));
    }

    public function toggleChecklist(JobChecklist $checklist): RedirectResponse
    {
        $next = ! $checklist->is_completed;
        $checklist->update([
            'is_completed' => $next,
            'completed_by' => $next ? auth()->id() : null,
            'completed_at' => $next ? now() : null,
        ]);

        return back();
    }

    public function workflows(): View
    {
        return view('app.jobs.workflows', [
            'workflows' => Workflow::with('service')->withCount('jobs')->get(),
            'services' => Service::where('is_active', true)->get(),
        ]);
    }

    public function storeWorkflow(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'service_id' => ['nullable', 'exists:services,id'],
            'frequency' => ['required', 'in:monthly,quarterly,annual,one_off'],
            'due_offset_days' => ['required', 'integer', 'min:1', 'max:365'],
            'checklist_lines' => ['nullable', 'string'],
        ]);

        $checklists = collect(preg_split('/\r\n|\r|\n/', $validated['checklist_lines'] ?? ''))
            ->map(fn ($line) => trim($line))
            ->filter()
            ->values()
            ->all();

        Workflow::create([
            'name' => $validated['name'],
            'service_id' => $validated['service_id'] ?? null,
            'frequency' => $validated['frequency'],
            'due_offset_days' => $validated['due_offset_days'],
            'phases' => array_keys(PracticeJob::PHASES),
            'default_checklists' => $checklists,
        ]);

        return back()->with('success', 'Recurring workflow template created.');
    }

    public function spawnFromWorkflow(Workflow $workflow): RedirectResponse
    {
        $activeClients = Client::where('status', 'active')->get();
        $created = 0;

        foreach ($activeClients as $client) {
            $job = PracticeJob::create([
                'client_id' => $client->id,
                'workflow_id' => $workflow->id,
                'assigned_to' => $client->manager_id ?? auth()->id(),
                'title' => "{$client->company_name} — {$workflow->name}",
                'phase' => 'to_do',
                'priority' => 'normal',
                'due_date' => now()->addDays($workflow->due_offset_days),
                'budget_minutes' => 120,
                'period_label' => now()->format('M Y'),
            ]);

            foreach ($workflow->default_checklists ?? [] as $idx => $label) {
                JobChecklist::create([
                    'practice_job_id' => $job->id,
                    'label' => $label,
                    'sort_order' => $idx + 1,
                ]);
            }
            $created++;
        }

        return back()->with('success', "Generated {$created} jobs from '{$workflow->name}' for active clients.");
    }
}
