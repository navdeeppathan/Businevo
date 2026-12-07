<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\AmlCheck;
use App\Models\Client;
use App\Models\Deal;
use App\Models\EngagementLetter;
use App\Models\Integration;
use App\Models\Invoice;
use App\Models\PracticeJob;
use App\Models\PracticeSetting;
use App\Models\TimeLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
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

        $hasService = fn (string $needle) => fn ($j) => str_contains(strtolower($j->title . ' ' . ($j->workflow?->name ?? '')), $needle);

        $connectedKeys = Integration::where('is_connected', true)->pluck('key')->all();

        $runningTimer = TimeLog::with(['client', 'job'])
            ->where('user_id', $userId)
            ->where('is_running', true)
            ->latest()
            ->first();

        return view('app.dashboard', [
            'practice' => $practice,
            'runningTimer' => $runningTimer,
            'connectedKeys' => $connectedKeys,
            'jobWidgets' => [
                ['title' => 'My work', 'stats' => $jobStats(fn ($j) => $j->assigned_to === $userId), 'sub' => '(holdups included)'],
                ['title' => 'Other Accounting Services', 'stats' => $jobStats($hasService('accounts'))],
                ['title' => 'CS01/DS01', 'stats' => $jobStats($hasService('cs01'))],
                ['title' => 'VAT', 'stats' => $jobStats($hasService('vat'))],
                ['title' => 'CIS', 'stats' => $jobStats($hasService('cis'))],
                ['title' => 'Limited Companies / LLPs', 'stats' => $jobStats($hasService('year-end'))],
                ['title' => 'Self Assessment', 'stats' => $jobStats($hasService('self assessment'))],
                ['title' => 'P11d', 'stats' => $jobStats($hasService('p11d'))],
                ['title' => 'Software', 'stats' => $jobStats($hasService('software'))],
                ['title' => 'Bookkeeping', 'stats' => $jobStats($hasService('bookkeeping'))],
                ['title' => 'Payroll', 'stats' => $jobStats($hasService('payroll'))],
                ['title' => 'Tasks', 'stats' => $jobStats(fn () => true)],
            ],
            'jobsNeedingHelp' => $jobStats(fn ($j) => $j->phase === 'help_needed'),
            'unsignedLoe' => EngagementLetter::where('type', 'engagement')->where('status', 'sent')->count(),
            'unsignedLod' => EngagementLetter::where('type', 'disengagement')->where('status', 'sent')->count(),
            'dealsStats' => [
                'open' => Deal::whereNotIn('stage', ['signed', 'lost'])->count(),
                'won' => Deal::where('stage', 'signed')->count(),
                'lost' => Deal::where('stage', 'lost')->count(),
            ],
            'biometricCount' => AmlCheck::where('check_type', 'biometric_check')->count(),
            'unreachable' => [
                'no_email' => Client::whereNull('contact_email')->orWhere('contact_email', '')->count(),
                'no_mobile' => Client::whereNull('contact_phone')->orWhere('contact_phone', '')->count(),
                'no_tel' => Client::whereNull('contact_phone')->orWhere('contact_phone', '')->count(),
            ],
            'payments' => [
                'failed' => Invoice::where('status', 'overdue')->count(),
                'pending' => Invoice::where('status', 'sent')->count(),
            ],
            'portalUsers' => [
                'not_invited' => Client::where('portal_enabled', false)->count(),
                'expired' => 0,
                'pending' => Client::where('status', 'onboarding')->count(),
            ],
            'missingInfo' => [
                'no_due_date' => PracticeJob::whereNull('due_date')->count(),
                'no_staff' => PracticeJob::whereNull('assigned_to')->count(),
                'ignored' => 0,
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
