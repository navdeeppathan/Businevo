<?php

namespace App\Services;

use App\Models\Client;
use App\Models\EngagementDeadline;
use App\Models\EngagementDocument;
use App\Models\EngagementLetter;
use App\Models\Invoice;
use App\Models\PracticeJob;
use App\Models\TimeLog;
use Illuminate\Support\Facades\Http;

class PracticeAiInsightsService
{
    /**
     * Generate an AI-powered (or data-driven fallback) Practice Status & Statistics briefing.
     *
     * @return array{source: string, health_score: int, headline: string, insights: array<int, string>, generated_at: string}
     */
    public function generateSummary(): array
    {
        $totalClients = Client::count();
        $openJobs = PracticeJob::where('phase', '!=', 'completed')->count();
        $overdueJobs = PracticeJob::where('phase', '!=', 'completed')
            ->whereDate('due_date', '<', now()->toDateString())
            ->count();
        $helpNeededJobs = PracticeJob::where('phase', 'help_needed')->count();
        $waitingClientJobs = PracticeJob::where('phase', 'waiting_on_client')->count();
        $overdueDeadlines = EngagementDeadline::where('status', '!=', 'completed')
            ->whereDate('due_date', '<', now()->toDateString())
            ->count();
        $pendingDocs = EngagementDocument::where('status', 'requested')->count();
        $unsignedLoes = EngagementLetter::where('status', 'sent')->count();
        $outstandingRevenue = (float) Invoice::whereIn('status', ['sent', 'overdue'])->sum('total');
        $unbilledMinutes = (int) TimeLog::where('is_billable', true)->where('is_invoiced', false)->sum('duration_minutes');

        $healthScore = max(25, min(100, 100 - ($overdueJobs * 6) - ($overdueDeadlines * 8) - ($helpNeededJobs * 5) - ($unsignedLoes * 3)));

        $metrics = compact(
            'totalClients', 'openJobs', 'overdueJobs', 'helpNeededJobs', 'waitingClientJobs',
            'overdueDeadlines', 'pendingDocs', 'unsignedLoes', 'outstandingRevenue', 'unbilledMinutes', 'healthScore'
        );

        $apiKey = config('services.openai.key') ?: env('OPENAI_API_KEY');
        if (! empty($apiKey)) {
            try {
                $resp = Http::withToken($apiKey)->timeout(12)->post('https://api.openai.com/v1/chat/completions', [
                    'model' => 'gpt-4o-mini',
                    'messages' => [
                        ['role' => 'system', 'content' => 'You are an accounting practice analyst. Provide a concise 1-sentence headline and 4 bullet points from these JSON metrics.'],
                        ['role' => 'user', 'content' => json_encode($metrics)],
                    ],
                    'max_tokens' => 260,
                ]);
                if ($resp->successful()) {
                    $text = trim((string) data_get($resp->json(), 'choices.0.message.content', ''));
                    if ($text !== '') {
                        $lines = collect(preg_split('/\r\n|\r|\n/', $text))->map('trim')->filter()->values();
                        return [
                            'source' => 'OpenAI Live',
                            'health_score' => $healthScore,
                            'headline' => $lines->first() ?? 'Practice health overview generated.',
                            'insights' => $lines->slice(1)->values()->all() ?: [$text],
                            'generated_at' => now()->format('d M Y H:i'),
                        ];
                    }
                }
            } catch (\Throwable $e) {
                // Fall back to deterministic analytics engine below
            }
        }

        $insights = [];
        $insights[] = $overdueJobs > 0
            ? "{$overdueJobs} open job(s) are past their due date and {$helpNeededJobs} job(s) are flagged 'Help needed' — prioritize partner/manager triage."
            : "Zero overdue jobs across {$openJobs} active workflow item(s); delivery schedule is on track.";

        $insights[] = ($waitingClientJobs > 0 || $pendingDocs > 0)
            ? "Client bottleneck detected: {$waitingClientJobs} job(s) waiting on client and {$pendingDocs} requested document(s) pending upload."
            : 'No client document bottlenecks detected.';

        $insights[] = $unbilledMinutes > 0
            ? number_format($unbilledMinutes / 60, 1) . ' billable hour(s) remain unbilled; convert time logs to invoices to accelerate cashflow.'
            : 'All logged billable hours have been invoiced.';

        $insights[] = $outstandingRevenue > 0
            ? '£' . number_format($outstandingRevenue, 2) . " in outstanding receivables and {$unsignedLoes} unsigned engagement letter(s) require follow-up."
            : "Receivables are clear and {$totalClients} client(s) are managed cleanly.";

        $headline = $healthScore >= 85
            ? "Practice Health Score {$healthScore}/100 — Operations are healthy across {$totalClients} client(s)."
            : "Practice Health Score {$healthScore}/100 — Attention needed on overdue work and client bottlenecks.";

        return [
            'source' => 'Businevo Analytics Engine',
            'health_score' => $healthScore,
            'headline' => $headline,
            'insights' => $insights,
            'generated_at' => now()->format('d M Y H:i'),
        ];
    }
}
