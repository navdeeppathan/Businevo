<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Services\ClientPortalProvisioner;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClientBulkImportController extends Controller
{
    public function index(): View
    {
        return view('app.clients.import');
    }

    public function template(): StreamedResponse
    {
        $headers = [
            'company_name',
            'business_type',
            'company_number',
            'contact_name',
            'contact_email',
            'contact_phone',
            'status',
            'address',
            'postal_code',
            'utr',
            'vat_number',
        ];

        $sample = [
            'Acme Trading Ltd',
            'Limited Company',
            '12345678',
            'Jane Smith',
            'jane@acmetrading.co.uk',
            '+44 20 7946 0000',
            'active',
            '10 Downing Street, London',
            'SW1A 2AA',
            '12345 67890',
            'GB123456789',
        ];

        return response()->streamDownload(function () use ($headers, $sample) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $headers);
            fputcsv($out, $sample);
            fclose($out);
        }, 'businevo-client-import-template.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function store(Request $request, ClientPortalProvisioner $portalProvisioner): RedirectResponse
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
            'send_portal_invites' => ['nullable', 'boolean'],
        ], [
            'csv_file.max' => 'The CSV file must not be larger than 2 MB.',
        ]);

        $path = $request->file('csv_file')->getRealPath();
        $handle = fopen($path, 'r');
        if (! $handle) {
            return back()->withErrors(['csv_file' => 'Unable to read uploaded CSV file.']);
        }

        $rawHeaders = fgetcsv($handle);
        if (! $rawHeaders) {
            fclose($handle);
            return back()->withErrors(['csv_file' => 'CSV file is empty.']);
        }

        $headers = array_map(fn ($h) => strtolower(trim((string) preg_replace('/^\xEF\xBB\xBF/', '', $h))), $rawHeaders);
        $imported = 0;
        $skipped = [];
        $rowNum = 1;
        $sendInvites = $request->boolean('send_portal_invites');
        $tenantId = auth()->user()->tenant_id;

        while (($row = fgetcsv($handle)) !== false) {
            $rowNum++;
            if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $data = [];
            foreach ($headers as $idx => $key) {
                $data[$key] = isset($row[$idx]) ? trim((string) $row[$idx]) : '';
            }

            $companyName = $data['company_name'] ?? '';
            $contactName = $data['contact_name'] ?? '';
            if ($companyName === '' || $contactName === '') {
                $skipped[] = "Row {$rowNum}: Missing required company_name or contact_name.";
                continue;
            }

            $companyNumber = $data['company_number'] ?? null;
            $contactEmail = ! empty($data['contact_email']) ? strtolower($data['contact_email']) : null;

            $duplicate = Client::query()
                ->where(function ($q) use ($companyNumber, $contactEmail) {
                    if ($companyNumber) {
                        $q->orWhere('company_number', $companyNumber);
                    }
                    if ($contactEmail) {
                        $q->orWhere('contact_email', $contactEmail);
                    }
                })
                ->exists();

            if ($duplicate && ($companyNumber || $contactEmail)) {
                $skipped[] = "Row {$rowNum} ({$companyName}): Duplicate company_number or contact_email.";
                continue;
            }

            $status = in_array(strtolower($data['status'] ?? 'active'), ['prospect', 'onboarding', 'active', 'archived'], true)
                ? strtolower($data['status'] ?? 'active')
                : 'active';

            $client = DB::transaction(function () use ($data, $companyName, $contactName, $companyNumber, $contactEmail, $status, $tenantId) {
                return Client::create([
                    'tenant_id' => $tenantId,
                    'manager_id' => auth()->id(),
                    'business_type' => ! empty($data['business_type']) ? $data['business_type'] : 'Limited Company',
                    'company_name' => $companyName,
                    'company_number' => $companyNumber ?: null,
                    'contact_name' => $contactName,
                    'contact_email' => $contactEmail,
                    'contact_phone' => ! empty($data['contact_phone']) ? $data['contact_phone'] : null,
                    'status' => $status,
                    'address' => ! empty($data['address']) ? $data['address'] : null,
                    'postal_code' => ! empty($data['postal_code']) ? $data['postal_code'] : null,
                    'utr' => ! empty($data['utr']) ? $data['utr'] : null,
                    'vat_number' => ! empty($data['vat_number']) ? $data['vat_number'] : null,
                    'engage_date' => now()->toDateString(),
                ]);
            });

            if ($sendInvites && $contactEmail) {
                $portalProvisioner->provisionAndSendWelcome($client, []);
            }

            NotificationService::notifyClient(
                $client,
                'client_onboarded',
                'Welcome to Your Client Portal',
                'Your client account has been created by your accounting team.',
                route('portal.dashboard')
            );

            $imported++;
        }

        fclose($handle);

        return back()
            ->with('success', "Bulk import finished: {$imported} client(s) imported" . (count($skipped) ? ', ' . count($skipped) . ' skipped.' : '.'))
            ->with('import_skipped', $skipped);
    }
}
