<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Client;
use App\Models\ClientEngagement;
use App\Models\EngagementDeadline;
use App\Models\EngagementDocument;
use App\Models\EngagementLetter;
use App\Models\Invoice;
use App\Models\PracticeJob;
use App\Models\PracticeSetting;
use App\Models\Service;
use App\Models\TimeLog;
use App\Models\User;
use App\Services\PracticeAiInsightsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, PracticeAiInsightsService $ai): View
    {
        $practice = PracticeSetting::current();
        $user = auth()->user();
        $userId = $user->id;
        $months = in_array((int) $request->get('months', 6), [3, 6, 12], true) ? (int) $request->get('months', 6) : 6;

        $allOpenJobs = PracticeJob::with(['client', 'assignee'])
            ->where('phase', '!=', 'completed')
            ->get();

        // 1. 4 Executive KPIs
        $unbilledLogs = TimeLog::where('is_billable', true)
            ->where('is_invoiced', false)
            ->where('duration_minutes', '>', 0)
            ->get();
        $unbilledMinutes = (int) $unbilledLogs->sum('duration_minutes');
        $unbilledAmount = round($unbilledLogs->sum(fn ($t) => ($t->duration_minutes / 60) * (float) $t->hourly_rate), 2);

        $paidThisMonth = (float) Invoice::where('status', 'paid')
            ->whereMonth('issue_date', now()->month)
            ->whereYear('issue_date', now()->year)
            ->sum('total');
        $paidLastMonth = (float) Invoice::where('status', 'paid')
            ->whereMonth('issue_date', now()->subMonth()->month)
            ->whereYear('issue_date', now()->subMonth()->year)
            ->sum('total');
        $receiptDeltaPct = $paidLastMonth > 0
            ? (int) round((($paidThisMonth - $paidLastMonth) / $paidLastMonth) * 100)
            : ($paidThisMonth > 0 ? 100 : 0);

        $aiSummary = $ai->generateSummary();

        $kpis = [
            'total_clients' => Client::count(),
            'clients_this_month' => Client::whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->count(),
            'paid_invoices' => (float) Invoice::where('status', 'paid')->sum('total'),
            'receipt_delta_pct' => $receiptDeltaPct,
            'outstanding_invoices' => (float) Invoice::whereIn('status', ['sent', 'overdue'])->sum('total'),
            'overdue_invoices_count' => Invoice::where('status', 'overdue')->count(),
            'unbilled_hours' => round($unbilledMinutes / 60, 1),
            'unbilled_amount' => $unbilledAmount,
            'health_score' => $aiSummary['health_score'],
            'ai_headline' => $aiSummary['headline'],
        ];

        // 2. Cash Flow Overview (Collected vs Outstanding across 3/6/12 months)
        $cashflowMonths = collect(range($months - 1, 0))->map(function ($back) {
            $m = now()->subMonths($back);
            $collected = (float) Invoice::where('status', 'paid')
                ->whereMonth('issue_date', $m->month)
                ->whereYear('issue_date', $m->year)
                ->sum('total');
            $pending = (float) Invoice::whereIn('status', ['sent', 'overdue'])
                ->whereMonth('issue_date', $m->month)
                ->whereYear('issue_date', $m->year)
                ->sum('total');

            return [
                'label' => $m->format('M'),
                'collected' => $collected,
                'pending' => $pending,
            ];
        });
        $maxCashflow = max(100, (float) $cashflowMonths->max(fn ($r) => max($r['collected'], $r['pending'])));

        // 3. Row 3 Card 1: Pending Approvals & Actions
        $pendingActions = $allOpenJobs
            ->filter(fn ($j) => ($j->due_date && $j->due_date->isPast()) || in_array($j->approval_status, ['none', 'rejected', 'l1_approved', null, ''], true))
            ->sortBy('due_date')
            ->take(4)
            ->map(function ($j) {
                $isOverdue = $j->due_date && $j->due_date->isPast();
                $badge = $isOverdue
                    ? 'Overdue'
                    : ($j->approval_status === 'l1_approved' ? 'L2 Approve' : 'Needs Review');
                $badgeClass = $isOverdue
                    ? 'bg-red-50 text-red-600'
                    : 'bg-amber-50 text-amber-700';

                return [
                    'title' => $j->title,
                    'sub' => ($j->client?->company_name ?? 'Practice') . ($j->due_date ? ' · Due ' . $j->due_date->format('d M') : ''),
                    'badge' => $badge,
                    'badge_class' => $badgeClass,
                    'url' => route('app.jobs.index', ['client_id' => $j->client_id]),
                ];
            })->values();

        // 4. Row 3 Card 2: Upcoming Deadlines
        $upcomingDeadlines = EngagementDeadline::with('client')
            ->where('status', '!=', 'completed')
            ->orderBy('due_date')
            ->take(4)
            ->get()
            ->map(function ($dl) {
                $isOverdue = $dl->due_date && $dl->due_date->isPast();

                return [
                    'title' => $dl->title,
                    'date_label' => ($dl->due_date ? $dl->due_date->format('d M Y') : 'TBD') . ' · ' . ($dl->client?->company_name ?? 'Client'),
                    'badge' => $isOverdue ? 'Overdue' : 'Due Soon',
                    'badge_class' => $isOverdue ? 'bg-red-50 text-red-600' : 'bg-[#CCFBF1] text-[#0F766E]',
                    'url' => route('app.clients.hub', ['client' => $dl->client_id, 'section' => 'engagements']),
                ];
            });

        // 5. Row 3 Card 3: Recent Activity
        $recentActivity = AppNotification::forFirm()->latest()->take(4)->get();

        // 6. Bottom Smart Tip Banner
        if ($kpis['overdue_invoices_count'] > 0) {
            $smartTip = [
                'text' => "{$kpis['overdue_invoices_count']} invoice(s) are overdue. Please review and follow up on receivables.",
                'cta' => 'View Overdue',
                'url' => route('app.invoicing.index'),
            ];
        } elseif ($pendingActions->count() > 0) {
            $smartTip = [
                'text' => "{$pendingActions->count()} job(s) are awaiting review or past due on your workflow board.",
                'cta' => 'Review Jobs',
                'url' => route('app.jobs.index'),
            ];
        } elseif ($kpis['unbilled_hours'] > 0) {
            $smartTip = [
                'text' => "You have {$kpis['unbilled_hours']} unbilled billable hour(s) (£" . number_format($kpis['unbilled_amount'], 0) . ') ready to invoice.',
                'cta' => 'Convert to Invoice',
                'url' => route('app.invoicing.index'),
            ];
        } else {
            $smartTip = [
                'text' => "Practice Health Score is {$kpis['health_score']}/100. All deadlines and invoices are on track.",
                'cta' => 'View Reports',
                'url' => route('app.reports.index'),
            ];
        }

        return view('app.dashboard', compact(
            'practice',
            'user',
            'months',
            'kpis',
            'cashflowMonths',
            'maxCashflow',
            'pendingActions',
            'upcomingDeadlines',
            'recentActivity',
            'smartTip'
        ));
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
