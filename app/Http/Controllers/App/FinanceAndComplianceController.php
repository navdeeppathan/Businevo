<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\AmlCheck;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\PracticeSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class FinanceAndComplianceController extends Controller
{
    public function invoicing(): View
    {
        $unbilledClients = Client::with(['timeLogs' => fn ($q) => $q->where('is_billable', true)->where('is_invoiced', false)->where('duration_minutes', '>', 0)])
            ->orderBy('company_name')
            ->get()
            ->filter(fn ($c) => $c->timeLogs->count() > 0);

        return view('app.invoicing.index', [
            'invoices' => Invoice::with('client')->latest()->get(),
            'clients' => Client::orderBy('company_name')->get(),
            'unbilledClients' => $unbilledClients,
            'totals' => [
                'paid' => Invoice::where('status', 'paid')->sum('total'),
                'outstanding' => Invoice::whereIn('status', ['sent', 'overdue'])->sum('total'),
                'draft' => Invoice::where('status', 'draft')->sum('total'),
            ],
        ]);
    }

    public function storeInvoice(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'description' => ['required', 'string', 'max:180'],
            'subtotal' => ['required', 'numeric', 'min:1'],
            'include_vat' => ['nullable', 'boolean'],
            'due_days' => ['required', 'integer', 'min:0', 'max:90'],
            'payment_method' => ['nullable', 'string', 'max:80'],
        ]);

        $subtotal = (float) $validated['subtotal'];
        $vat = $request->boolean('include_vat') ? round($subtotal * 0.20, 2) : 0;

        $invoice = Invoice::create([
            'client_id' => $validated['client_id'],
            'invoice_number' => 'INV-' . now()->format('Y') . '-' . strtoupper(Str::random(4)),
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays($validated['due_days'])->toDateString(),
            'subtotal' => $subtotal,
            'vat_amount' => $vat,
            'total' => $subtotal + $vat,
            'status' => 'sent',
            'payment_method' => $validated['payment_method'] ?? 'Adfin Direct Debit',
            'line_items' => [['description' => $validated['description'], 'amount' => $subtotal]],
        ]);

        if ($invoice->client) {
            \App\Services\NotificationService::notifyClient(
                $invoice->client,
                'invoice_issued',
                "New Invoice {$invoice->invoice_number}",
                'An invoice for £' . number_format((float) $invoice->total, 2) . ' (due ' . $invoice->due_date->format('d M Y') . ') has been issued.',
                route('portal.invoices')
            );
        }

        return back()->with('success', 'Invoice created and sent.');
    }

    public function billTimeLogs(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'include_vat' => ['nullable', 'boolean'],
            'due_days' => ['nullable', 'integer', 'min:0', 'max:90'],
        ]);

        $logs = \App\Models\TimeLog::where('client_id', $validated['client_id'])
            ->where('is_billable', true)
            ->where('is_invoiced', false)
            ->where('duration_minutes', '>', 0)
            ->get();

        if ($logs->isEmpty()) {
            return back()->withErrors(['client_id' => 'No unbilled billable time logs found for this client.']);
        }

        $lineItems = $logs->map(function ($log) {
            $amount = round(($log->duration_minutes / 60) * (float) $log->hourly_rate, 2);

            return [
                'description' => "{$log->description} ({$log->duration_minutes} mins @ £{$log->hourly_rate}/hr)",
                'amount' => $amount,
            ];
        })->values()->all();

        $subtotal = round(collect($lineItems)->sum('amount'), 2);
        $vat = $request->boolean('include_vat') ? round($subtotal * 0.20, 2) : 0;

        $invoice = Invoice::create([
            'client_id' => $validated['client_id'],
            'invoice_number' => 'INV-' . now()->format('Y') . '-' . strtoupper(Str::random(4)),
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays((int) ($validated['due_days'] ?? 14))->toDateString(),
            'subtotal' => $subtotal,
            'vat_amount' => $vat,
            'total' => $subtotal + $vat,
            'status' => 'sent',
            'payment_method' => 'Adfin Direct Debit',
            'line_items' => $lineItems,
        ]);

        \App\Models\TimeLog::whereIn('id', $logs->pluck('id'))->update([
            'is_invoiced' => true,
            'invoice_id' => $invoice->id,
        ]);

        if ($invoice->client) {
            \App\Services\NotificationService::notifyClient(
                $invoice->client,
                'invoice_issued',
                "New T&M Invoice {$invoice->invoice_number}",
                'An invoice for £' . number_format((float) $invoice->total, 2) . ' covering logged time has been issued.',
                route('portal.invoices')
            );
        }

        return back()->with('success', "Invoice {$invoice->invoice_number} created from {$logs->count()} unbilled time log(s).");
    }

    public function markPaid(Invoice $invoice): RedirectResponse
    {
        $invoice->update([
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        if ($invoice->client) {
            \App\Services\NotificationService::notifyClient(
                $invoice->client,
                'invoice_paid',
                "Payment Received: {$invoice->invoice_number}",
                "Your invoice {$invoice->invoice_number} (£" . number_format((float) $invoice->total, 2) . ") has been marked paid.",
                route('portal.invoices')
            );
        }

        return back()->with('success', "Invoice {$invoice->invoice_number} marked as paid.");
    }

    public function amlIndex(): View
    {
        return view('app.aml.index', [
            'practice' => PracticeSetting::current(),
            'checks' => AmlCheck::with(['client', 'requester'])->latest()->get(),
            'clients' => Client::orderBy('company_name')->get(),
            'checkTypes' => AmlCheck::CHECK_TYPES,
        ]);
    }

    public function runAmlCheck(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'check_type' => ['required', 'in:' . implode(',', array_keys(AmlCheck::CHECK_TYPES))],
            'subject_name' => ['required', 'string', 'max:150'],
            'risk_score' => ['required', 'in:low,medium,high'],
        ]);

        $meta = AmlCheck::CHECK_TYPES[$validated['check_type']];
        $creditsNeeded = $meta['credits'];
        $practice = PracticeSetting::current();

        if ($creditsNeeded > 0 && $practice->aml_credits < $creditsNeeded) {
            return back()->withErrors(['aml' => "Insufficient AML credits ({$practice->aml_credits} left; {$creditsNeeded} required)."]);
        }

        if ($creditsNeeded > 0) {
            $practice->decrement('aml_credits', $creditsNeeded);
        }

        $status = $validated['risk_score'] === 'high' ? 'flagged' : 'passed';

        AmlCheck::create([
            'client_id' => $validated['client_id'],
            'requested_by' => auth()->id(),
            'check_type' => $validated['check_type'],
            'subject_name' => $validated['subject_name'],
            'credits_used' => $creditsNeeded,
            'risk_score' => $validated['risk_score'],
            'status' => $status,
            'findings' => [
                'sanctions' => 'Checked',
                'pep' => $validated['risk_score'] === 'high' ? 'Review required' : 'Clear',
                'companies_house_psc' => 'Verified',
            ],
            'completed_at' => now(),
        ]);

        Client::where('id', $validated['client_id'])->update([
            'aml_risk_level' => $validated['risk_score'],
            'aml_status' => $status === 'passed' ? 'verified' : 'review_due',
        ]);

        return back()->with('success', "{$meta['label']} completed ({$creditsNeeded} credits used).");
    }

    public function topUpAmlCredits(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'credits' => ['required', 'integer', 'min:10', 'max:1000'],
        ]);

        PracticeSetting::current()->increment('aml_credits', $validated['credits']);

        return back()->with('success', "Added {$validated['credits']} AML verification credits.");
    }
}
