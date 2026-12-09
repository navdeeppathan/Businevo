<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Deal;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DealController extends Controller
{
    public function index(Request $request): View
    {
        $query = Deal::with(['client', 'assignee']);

        if ($search = $request->string('q')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhereHas('client', fn ($cq) => $cq->where('company_name', 'like', "%{$search}%"));
            });
        }

        if ($ownerId = $request->get('assigned_to')) {
            $query->where('assigned_to', $ownerId);
        }
        if ($stage = $request->get('stage')) {
            $query->where('stage', $stage);
        }
        if ($clientType = $request->get('client_type')) {
            $query->whereHas('client', fn ($cq) => $cq->where('business_type', $clientType));
        }
        if ($closeBefore = $request->get('close_before')) {
            $query->whereDate('expected_close_date', '<=', $closeBefore);
        }
        if ($followBefore = $request->get('follow_before')) {
            $query->where(function ($q) use ($followBefore) {
                $q->whereNull('next_follow_up_date')->orWhereDate('next_follow_up_date', '<=', $followBefore);
            });
        }
        if ($minVal = $request->get('min_value')) {
            $query->where('annual_value', '>=', (float) $minVal);
        }
        if ($maxVal = $request->get('max_value')) {
            $query->where('annual_value', '<=', (float) $maxVal);
        }

        $deals = $query->orderBy('expected_close_date')->orderBy('position')->get();
        $openDeals = Deal::whereNotIn('stage', ['signed', 'lost'])->get();

        return view('app.deals.index', [
            'stages' => Deal::STAGES,
            'deals' => $deals,
            'dealsByStage' => $deals->groupBy('stage'),
            'openCount' => $openDeals->count(),
            'openAnnualSum' => $openDeals->sum('annual_value'),
            'clients' => Client::orderBy('company_name')->get(),
            'users' => User::where('tenant_id', auth()->user()->tenant_id)->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['nullable', 'exists:clients,id'],
            'assigned_to' => ['required', 'exists:users,id'],
            'title' => ['required', 'string', 'max:180'],
            'stage' => ['required', 'in:' . implode(',', array_keys(Deal::STAGES))],
            'priority' => ['nullable', 'in:low,normal,high,urgent'],
            'fee_mode' => ['nullable', 'in:manual,services,loe'],
            'fee_period' => ['nullable', 'in:annual,monthly,quarterly,one_off'],
            'manual_fee' => ['nullable', 'numeric', 'min:0'],
            'annual_value' => ['nullable', 'numeric', 'min:0'],
            'catchup_value' => ['nullable', 'numeric', 'min:0'],
            'expected_close_date' => ['nullable', 'date'],
            'next_follow_up_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        $clientId = $validated['client_id'] ?? Client::first()?->id;
        abort_if(! $clientId, 422, 'Please create or select a client first.');

        $rawFee = (float) ($validated['manual_fee'] ?? $validated['annual_value'] ?? 0);
        $period = $validated['fee_period'] ?? 'annual';
        $annualValue = match ($period) {
            'monthly' => $rawFee * 12,
            'quarterly' => $rawFee * 4,
            default => $rawFee,
        };

        $probMap = ['new' => 25, 'qualified' => 50, 'proposal_sent' => 75, 'negotiation' => 85, 'signed' => 100, 'lost' => 0];

        Deal::create([
            'client_id' => $clientId,
            'assigned_to' => $validated['assigned_to'],
            'title' => $validated['title'],
            'stage' => $validated['stage'],
            'priority' => $validated['priority'] ?? null,
            'fee_mode' => $validated['fee_mode'] ?? 'manual',
            'fee_period' => $period,
            'annual_value' => $annualValue,
            'catchup_value' => $validated['catchup_value'] ?? 0,
            'probability' => $probMap[$validated['stage']] ?? 50,
            'expected_close_date' => $validated['expected_close_date'] ?? now()->addDay()->toDateString(),
            'next_follow_up_date' => $validated['next_follow_up_date'] ?? now()->addDay()->toDateString(),
            'notes' => $validated['notes'] ?? null,
        ]);

        return back()->with('success', 'Deal created.');
    }

    public function updateStage(Request $request, Deal $deal): RedirectResponse
    {
        $validated = $request->validate([
            'stage' => ['required', 'in:' . implode(',', array_keys(Deal::STAGES))],
        ]);

        $probMap = ['new' => 25, 'qualified' => 50, 'proposal_sent' => 75, 'negotiation' => 85, 'signed' => 100, 'lost' => 0];
        $deal->update([
            'stage' => $validated['stage'],
            'probability' => $probMap[$validated['stage']] ?? $deal->probability,
        ]);

        if ($validated['stage'] === 'signed') {
            $deal->client->update(['status' => 'active']);
        }

        return back()->with('success', "Deal moved to {$validated['stage']}.");
    }

    public function export(): StreamedResponse
    {
        $deals = Deal::with(['client', 'assignee'])->orderBy('id')->get();

        return response()->streamDownload(function () use ($deals) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'Deal Name', 'Client', 'Owner', 'Stage', 'Priority', 'Annual Value (£)', 'Expected Closing', 'Next Follow Up']);
            foreach ($deals as $d) {
                fputcsv($out, [
                    $d->id,
                    $d->title,
                    $d->client?->company_name,
                    $d->assignee?->name,
                    Deal::STAGES[$d->stage] ?? $d->stage,
                    $d->priority ?: 'none',
                    $d->annual_value,
                    $d->expected_close_date?->format('Y-m-d'),
                    $d->next_follow_up_date?->format('Y-m-d'),
                ]);
            }
            fclose($out);
        }, 'businevo-deals.csv');
    }
}
