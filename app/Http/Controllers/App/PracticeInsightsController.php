<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Client;
use App\Models\ClientEngagement;
use App\Models\EngagementDeadline;
use App\Models\EngagementDocument;
use App\Models\Invoice;
use App\Models\PracticeJob;
use App\Models\TimeLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PracticeInsightsController extends Controller
{
    public function deadlines(Request $request): View
    {
        $category = $request->get('category');

        $query = EngagementDeadline::with(['client', 'engagement', 'assignee'])
            ->orderBy('due_date');

        if ($category) {
            $query->where('deadline_category', $category);
        }

        $deadlines = $query->get();

        return view('app.deadlines.index', [
            'deadlines' => $deadlines,
            'statutoryDeadlines' => $deadlines->where('deadline_category', 'statutory'),
            'internalDeadlines' => $deadlines->whereIn('deadline_category', ['internal_processing', 'service_completion', 'client_document']),
            'activeCategory' => $category,
        ]);
    }

    public function reports(): View
    {
        $clientsCount = Client::count();
        $activeClientsCount = Client::where('status', 'active')->count();
        $engagements = ClientEngagement::all();
        $activeAnnualRevenue = $engagements->where('status', 'active')->sum('agreed_fee');
        $paidInvoices = Invoice::where('status', 'paid')->sum('total');
        $outstandingInvoices = Invoice::whereIn('status', ['sent', 'overdue'])->sum('total');
        $billableMinutes = TimeLog::where('is_billable', true)->sum('duration_minutes');
        $openJobs = PracticeJob::where('phase', '!=', 'completed')->count();
        $completedJobs = PracticeJob::where('phase', 'completed')->count();
        $pendingDocs = EngagementDocument::where('status', 'requested')->count();
        $verifiedDocs = EngagementDocument::where('status', 'verified')->count();

        return view('app.reports.index', compact(
            'clientsCount',
            'activeClientsCount',
            'engagements',
            'activeAnnualRevenue',
            'paidInvoices',
            'outstandingInvoices',
            'billableMinutes',
            'openJobs',
            'completedJobs',
            'pendingDocs',
            'verifiedDocs'
        ));
    }

    public function openNotification(AppNotification $notification): RedirectResponse
    {
        abort_unless($notification->audience === AppNotification::AUDIENCE_FIRM, 403);

        if (is_null($notification->read_at)) {
            $notification->update(['read_at' => now()]);
        }

        return redirect($notification->link_url ?: route('app.dashboard'));
    }

    public function markNotificationsRead(): RedirectResponse
    {
        AppNotification::forFirm()->unread()->update(['read_at' => now()]);

        return back()->with('success', 'All notifications marked as read.');
    }
}
