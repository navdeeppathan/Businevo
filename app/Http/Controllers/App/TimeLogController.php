<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\PracticeJob;
use App\Models\TimeLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TimeLogController extends Controller
{
    public function index(): View
    {
        $running = TimeLog::with(['client', 'job'])
            ->where('user_id', auth()->id())
            ->where('is_running', true)
            ->latest()
            ->first();

        $allLogs = TimeLog::with('user')->get();
        $billableValue = $allLogs->where('is_billable', true)->sum(fn ($t) => ($t->duration_minutes / 60) * (float) $t->hourly_rate);
        $internalCost = $allLogs->sum(fn ($t) => ($t->duration_minutes / 60) * (float) ($t->user?->hourly_cost_rate ?? 35));

        $staffProfitability = $allLogs->groupBy('user_id')->map(function ($group) {
            $user = $group->first()->user;
            $hours = round($group->sum('duration_minutes') / 60, 2);
            $billable = round($group->where('is_billable', true)->sum(fn ($t) => ($t->duration_minutes / 60) * (float) $t->hourly_rate), 2);
            $cost = round($group->sum(fn ($t) => ($t->duration_minutes / 60) * (float) ($t->user?->hourly_cost_rate ?? 35)), 2);

            return [
                'name' => $user?->name ?? 'Unknown',
                'hours' => $hours,
                'billable' => $billable,
                'cost' => $cost,
                'margin' => round($billable - $cost, 2),
            ];
        })->values();

        return view('app.time-logs.index', [
            'running' => $running,
            'logs' => TimeLog::with(['user', 'client', 'job'])->latest()->paginate(25),
            'clients' => Client::orderBy('company_name')->get(),
            'jobs' => PracticeJob::where('phase', '!=', 'completed')->orderBy('title')->get(),
            'totalMinutes' => TimeLog::sum('duration_minutes'),
            'billableValue' => $billableValue,
            'internalCost' => $internalCost,
            'grossMargin' => round($billableValue - $internalCost, 2),
            'staffProfitability' => $staffProfitability,
        ]);
    }

    public function startTimer(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['nullable', 'exists:clients,id'],
            'practice_job_id' => ['nullable', 'exists:practice_jobs,id'],
            'description' => ['required', 'string', 'max:200'],
            'hourly_rate' => ['nullable', 'numeric', 'min:0'],
        ]);

        TimeLog::where('user_id', auth()->id())->where('is_running', true)->update([
            'is_running' => false,
            'ended_at' => now(),
        ]);

        TimeLog::create([
            'user_id' => auth()->id(),
            'client_id' => $validated['client_id'] ?? null,
            'practice_job_id' => $validated['practice_job_id'] ?? null,
            'description' => $validated['description'],
            'hourly_rate' => $validated['hourly_rate'] ?? 75,
            'started_at' => now(),
            'is_billable' => $request->boolean('is_billable', true),
            'is_running' => true,
        ]);

        return back()->with('success', 'Live timer started.');
    }

    public function stopTimer(TimeLog $timeLog): RedirectResponse
    {
        abort_unless($timeLog->user_id === auth()->id(), 403);

        $minutes = max(1, (int) $timeLog->started_at->diffInMinutes(now()));
        $timeLog->update([
            'ended_at' => now(),
            'duration_minutes' => $minutes,
            'is_running' => false,
        ]);

        if ($timeLog->practice_job_id) {
            PracticeJob::where('id', $timeLog->practice_job_id)->increment('logged_minutes', $minutes);
        }

        return back()->with('success', "Timer stopped — logged {$minutes} mins.");
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['nullable', 'exists:clients,id'],
            'practice_job_id' => ['nullable', 'exists:practice_jobs,id'],
            'description' => ['required', 'string', 'max:200'],
            'duration_minutes' => ['required', 'integer', 'min:1'],
            'hourly_rate' => ['required', 'numeric', 'min:0'],
            'is_billable' => ['nullable', 'boolean'],
        ]);

        TimeLog::create([
            'user_id' => auth()->id(),
            'client_id' => $validated['client_id'] ?? null,
            'practice_job_id' => $validated['practice_job_id'] ?? null,
            'description' => $validated['description'],
            'duration_minutes' => $validated['duration_minutes'],
            'hourly_rate' => $validated['hourly_rate'],
            'is_billable' => $request->boolean('is_billable'),
            'started_at' => now()->subMinutes($validated['duration_minutes']),
            'ended_at' => now(),
            'is_running' => false,
        ]);

        if (! empty($validated['practice_job_id'])) {
            PracticeJob::where('id', $validated['practice_job_id'])->increment('logged_minutes', $validated['duration_minutes']);
        }

        return back()->with('success', 'Time entry logged.');
    }
}
