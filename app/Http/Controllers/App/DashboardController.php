<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\AmlCheck;
use App\Models\Client;
use App\Models\ClientEngagement;
use App\Models\Deal;
use App\Models\EngagementDeadline;
use App\Models\EngagementDocument;
use App\Models\EngagementLetter;
use App\Models\Integration;
use App\Models\Invoice;
use App\Models\PracticeJob;
use App\Models\PracticeSetting;
use App\Models\Service;
use App\Models\TimeLog;
use App\Services\PracticeAiInsightsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(PracticeAiInsightsService $ai): View
    {
        $practice = PracticeSetting::current();
        $userId = auth()->id();

        $myOverdue = PracticeJob::where('assigned_to', $userId)
            ->where('phase', '!=', 'completed')
            ->whereDate('due_date', '<', now()->toDateString())
            ->count();

        $allOpenJobs = PracticeJob::with('workflow.service')
            ->where('phase', '!=', 'completed')
            ->get();

        $jobStats = fn (callable $filter) => [
            'overdue' => $allOpenJobs->filter($filter)->filter(fn ($j) => $j->due_date && $j->due_date->isPast())->count(),
            'd1' => $allOpenJobs->filter($filter)->filter(fn ($j) => $j->due_date && $j->due_date->isBetween(now(), now()->addDays(2)))->count(),
            'd2' => $allOpenJobs->filter($filter)->filter(fn ($j) => $j->due_date && $j->due_date->isBetween(now()->addDays(2), now()->addDays(4)))->count(),
            'd3' => $allOpenJobs->filter($filter)->filter(fn ($j) => $j->due_date && $j->due_date->isBetween(now()->addDays(4), now()->addDays(7)))->count(),
            'd4' => $allOpenJobs->filter($filter)->count(),
        ];

        $hasService = fn (string $needle) => fn ($j) => str_contains(
            strtolower($j->title . ' ' . ($j->workflow?->name ?? '') . ' ' . ($j->workflow?->service?->name ?? '')),
            strtolower($needle)
        );

        // Dynamic Work by Firm Services (zero hardcoding)
        $jobWidgets = [
            ['title' => 'My Work', 'stats' => $jobStats(fn ($j) => $j->assigned_to === $userId), 'sub' => '(assigned to you)', 'filter' => ['assigned_to' => $userId]],
        ];

        $firmServices = Service::where('is_active', true)->orderBy('name')->get();
        foreach ($firmServices as $svc) {
            $jobWidgets[] = [
                'title' => $svc->name,
                'stats' => $jobStats($hasService($svc->name)),
                'sub' => ucfirst($svc->frequency ?? 'custom'),
                'filter' => ['q' => $svc->name],
            ];
        }

        $jobWidgets[] = ['title' => 'All Open Tasks', 'stats' => $jobStats(fn () => true), 'sub' => 'entire practice', 'filter' => []];

        // Executive KPIs
        $unbilledLogs = TimeLog::where('is_billable', true)->where('is_invoiced', false)->where('duration_minutes', '>', 0)->get();
        $unbilledMinutes = (int) $unbilledLogs->sum('duration_minutes');
        $unbilledAmount = round($unbilledLogs->sum(fn ($t) => ($t->duration_minutes / 60) * (float) $t->hourly_rate), 2);

        $kpis = [
            'active_clients' => Client::where('status', 'active')->count(),
            'total_clients' => Client::count(),
            'onboarding_clients' => Client::whereIn('status', ['onboarding', 'prospect'])->count(),
            'recurring_revenue' => (float) ClientEngagement::where('status', 'active')->sum('total_fee'),
            'paid_invoices' => (float) Invoice::where('status', 'paid')->sum('total'),
            'outstanding_invoices' => (float) Invoice::whereIn('status', ['sent', 'overdue'])->sum('total'),
            'unbilled_hours' => round($unbilledMinutes / 60, 1),
            'unbilled_amount' => $unbilledAmount,
            'health_score' => $ai->generateSummary()['health_score'],
        ];

        // Actionable Bottlenecks & Compliance
        $pendingApprovals = [
            'l1_needed' => $allOpenJobs->whereIn('approval_status', ['none', 'rejected', null, ''])->count(),
            'l2_needed' => $allOpenJobs->where('approval_status', 'l1_approved')->count(),
        ];

        $deadlinesSummary = [
            'statutory_due_7' => EngagementDeadline::where('status', '!=', 'completed')
                ->where('deadline_category', 'statutory')
                ->whereDate('due_date', '<=', now()->addDays(7)->toDateString())
                ->count(),
            'internal_due_7' => EngagementDeadline::where('status', '!=', 'completed')
                ->where('deadline_category', '!=', 'statutory')
                ->whereDate('due_date', '<=', now()->addDays(7)->toDateString())
                ->count(),
        ];

        $docBottlenecks = [
            'requested' => EngagementDocument::where('status', 'requested')->count(),
            'needs_verify' => EngagementDocument::where('status', 'uploaded')->count(),
        ];

        $connectedIntegrations = Integration::whereIn('key', ['xero', 'quickbooks', 'freeagent'])->get()->keyBy('key');

        $runningTimer = TimeLog::with(['client', 'job'])
            ->where('user_id', $userId)
            ->where('is_running', true)
            ->latest()
            ->first();

        return view('app.dashboard', [
            'practice' => $practice,
            'runningTimer' => $runningTimer,
            'kpis' => $kpis,
            'jobWidgets' => $jobWidgets,
            'pendingApprovals' => $pendingApprovals,
            'deadlinesSummary' => $deadlinesSummary,
            'docBottlenecks' => $docBottlenecks,
            'connectedIntegrations' => $connectedIntegrations,
            'jobsNeedingHelp' => $jobStats(fn ($j) => $j->phase === 'help_needed'),
            'waitingOnClientCount' => $allOpenJobs->where('phase', 'waiting_on_client')->count(),
            'unsignedLoe' => EngagementLetter::where('type', 'engagement')->where('status', 'sent')->count(),
            'unsignedLod' => EngagementLetter::where('type', 'disengagement')->where('status', 'sent')->count(),
            'dealsStats' => [
                'open' => Deal::whereNotIn('stage', ['signed', 'lost'])->count(),
                'won' => Deal::where('stage', 'signed')->count(),
                'lost' => Deal::where('stage', 'lost')->count(),
            ],
            'biometricCount' => AmlCheck::count(),
            'unreachable' => [
                'no_email' => Client::whereNull('contact_email')->orWhere('contact_email', '')->count(),
                'no_phone' => Client::whereNull('contact_phone')->orWhere('contact_phone', '')->count(),
            ],
            'payments' => [
                'failed' => Invoice::where('status', 'overdue')->count(),
                'pending' => Invoice::where('status', 'sent')->count(),
            ],
            'portalUsers' => [
                'not_invited' => Client::where('portal_enabled', false)->count(),
                'pending' => Client::where('status', 'onboarding')->count(),
            ],
            'missingInfo' => [
                'no_due_date' => PracticeJob::where('phase', '!=', 'completed')->whereNull('due_date')->count(),
                'no_staff' => PracticeJob::where('phase', '!=', 'completed')->whereNull('assigned_to')->count(),
            ],
            'myOverdue' => $myOverdue,
        ]);
    }

    public function updateCountdown(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'countdown_label' => ['required', 'string', 'max:100'],
            'countdown_date' => ['required', 'date'],
        ]);

        PracticeSetting::current()->update($validated);

        return back()->with('success', 'Dashboard countdown updated.');
    }

    public function addQuickNote(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'note' => ['required', 'string', 'max:300'],
        ]);

        $practice = PracticeSetting::current();
        $notes = $practice->quick_notes ?? [];
        array_unshift($notes, [
            'text' => $validated['note'],
            'created_at' => now()->format('d/m H:i'),
        ]);
        $practice->update(['quick_notes' => array_slice($notes, 0, 10)]);

        return back()->with('success', 'Quick note added.');
    }
}
