<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class CompaniesHouseService
{
    private const SIC_DESCRIPTIONS = [
        '62012' => 'Business and domestic software development',
        '62020' => 'Information technology consultancy activities',
        '69201' => 'Accounting and auditing activities',
        '69202' => 'Bookkeeping activities',
        '70229' => 'Management consultancy activities other than financial management',
        '56101' => 'Licensed restaurants',
        '49410' => 'Freight transport by road',
        '93130' => 'Fitness facilities',
        '68209' => 'Other letting and operating of own or leased real estate',
    ];

    public function search(string $query, bool $showDissolved = false): array
    {
        $apiKey = config('services.companies_house.key');

        if (! empty($apiKey)) {
            $baseUrl = rtrim((string) config('services.companies_house.base_url'), '/');
            $response = Http::withBasicAuth($apiKey, '')
                ->timeout(10)
                ->get("{$baseUrl}/search/companies", [
                    'q' => $query,
                    'items_per_page' => 20,
                ]);

            if ($response->successful()) {
                $items = collect($response->json('items', []));
                $dissolvedCount = $items->filter(fn ($i) => ($i['company_status'] ?? '') === 'dissolved')->count();
                $filtered = $showDissolved
                    ? $items
                    : $items->reject(fn ($i) => ($i['company_status'] ?? '') === 'dissolved');

                return [
                    'mode' => 'live',
                    'dissolved_count' => $dissolvedCount,
                    'items' => $filtered->map(fn ($item) => [
                        'company_number' => $item['company_number'] ?? '',
                        'title' => $item['title'] ?? '',
                        'company_status' => $item['company_status'] ?? 'active',
                        'address_snippet' => $item['address_snippet'] ?? '',
                    ])->values()->all(),
                ];
            }
        }

        // Local realistic fallback dataset when COMPANIES_HOUSE_API_KEY is not configured
        $q = strtolower(trim($query));
        $all = collect($this->demoCatalog());
        $matches = $all->filter(function ($row) use ($q) {
            return str_contains(strtolower($row['company_number']), $q)
                || str_contains(strtolower($row['title']), $q);
        });

        $dissolvedCount = $matches->filter(fn ($i) => $i['company_status'] === 'dissolved')->count();
        $visible = $showDissolved ? $matches : $matches->reject(fn ($i) => $i['company_status'] === 'dissolved');

        return [
            'mode' => 'demo',
            'dissolved_count' => $dissolvedCount,
            'items' => $visible->map(fn ($item) => [
                'company_number' => $item['company_number'],
                'title' => $item['title'],
                'company_status' => $item['company_status'],
                'address_snippet' => implode(', ', $item['address_lines']),
            ])->values()->all(),
        ];
    }

    public function getCompanyProfile(string $companyNumber): ?array
    {
        $companyNumber = strtoupper(trim($companyNumber));
        $apiKey = config('services.companies_house.key');

        if (! empty($apiKey)) {
            $baseUrl = rtrim((string) config('services.companies_house.base_url'), '/');

            try {
                $profileRes = Http::withBasicAuth($apiKey, '')->timeout(10)->get("{$baseUrl}/company/{$companyNumber}");
            } catch (\Throwable $e) {
                return ['error' => 'Unable to reach UK Companies House API. Please try again.', 'status_code' => 503];
            }

            if ($profileRes->status() === 429) {
                return ['error' => 'Companies House API rate limit reached. Please wait a moment and retry.', 'status_code' => 429];
            }
            if ($profileRes->status() === 401) {
                return ['error' => 'Invalid Companies House API credentials configured on server.', 'status_code' => 401];
            }
            if ($profileRes->status() === 404) {
                return null;
            }

            if ($profileRes->successful()) {
                $profile = $profileRes->json();
                $officersRes = Http::withBasicAuth($apiKey, '')->timeout(10)->get("{$baseUrl}/company/{$companyNumber}/officers");
                $pscRes = Http::withBasicAuth($apiKey, '')->timeout(10)->get("{$baseUrl}/company/{$companyNumber}/persons-with-significant-control");
                $filingRes = Http::withBasicAuth($apiKey, '')->timeout(10)->get("{$baseUrl}/company/{$companyNumber}/filing-history", ['items_per_page' => 15]);

                $addr = $profile['registered_office_address'] ?? [];
                $addressLines = array_values(array_filter([
                    $addr['address_line_1'] ?? null,
                    $addr['address_line_2'] ?? null,
                    $addr['locality'] ?? null,
                    $addr['region'] ?? null,
                    $addr['country'] ?? null,
                    $addr['postal_code'] ?? null,
                ]));

                $sicCodes = collect($profile['sic_codes'] ?? [])
                    ->map(fn ($code) => $code . ' - ' . (self::SIC_DESCRIPTIONS[$code] ?? 'Business activity'))
                    ->values()
                    ->all();

                $officers = collect($officersRes->successful() ? $officersRes->json('items', []) : [])
                    ->filter(fn ($o) => empty($o['resigned_on']))
                    ->map(fn ($o) => [
                        'name' => $o['name'] ?? '',
                        'role' => $o['officer_role'] ?? 'director',
                        'appointed_on' => $o['appointed_on'] ?? '',
                        'nationality' => $o['nationality'] ?? '',
                    ])->values()->all();

                $pscs = collect($pscRes->successful() ? $pscRes->json('items', []) : [])
                    ->filter(fn ($p) => empty($p['ceased_on']))
                    ->map(fn ($p) => [
                        'name' => $p['name'] ?? '',
                        'natures_of_control' => $p['natures_of_control'] ?? [],
                    ])->values()->all();

                $filings = collect($filingRes->successful() ? $filingRes->json('items', []) : [])
                    ->take(12)
                    ->map(fn ($f) => [
                        'date' => $f['date'] ?? '',
                        'category' => $f['category'] ?? '',
                        'type' => $f['type'] ?? '',
                        'description' => $f['description'] ?? '',
                    ])->values()->all();

                $previousNames = collect($profile['previous_company_names'] ?? [])
                    ->map(fn ($p) => [
                        'name' => $p['name'] ?? '',
                        'effective_from' => $p['effective_from'] ?? '',
                        'ceased_on' => $p['ceased_on'] ?? '',
                    ])->values()->all();

                $ard = $profile['accounts']['accounting_reference_date'] ?? [];
                $nextAccountsDue = $profile['accounts']['next_due'] ?? ($profile['accounts']['next_accounts']['due_on'] ?? null);
                $lastMadeUpTo = $profile['accounts']['last_accounts']['made_up_to'] ?? null;
                $csMadeUpTo = $profile['confirmation_statement']['next_made_up_to'] ?? null;
                $csNextDue = $profile['confirmation_statement']['next_due'] ?? null;

                $rawType = strtolower((string) ($profile['type'] ?? 'ltd'));
                $businessType = match (true) {
                    str_contains($rawType, 'llp') => 'Limited Liability Partnership',
                    str_contains($rawType, 'plc') => 'Public Limited Company',
                    default => 'Limited Company',
                };

                return [
                    'mode' => 'companies_house_api',
                    'company_name' => $profile['company_name'] ?? '',
                    'company_number' => $profile['company_number'] ?? $companyNumber,
                    'business_type' => $businessType,
                    'company_status' => $profile['company_status'] ?? 'active',
                    'jurisdiction' => ucwords(str_replace('-', ' ', $profile['jurisdiction'] ?? 'england-wales')),
                    'subtype' => str_contains($rawType, 'guarantee') ? 'Limited by Guarantee' : 'Limited by Shares',
                    'sic_codes' => $sicCodes,
                    'date_of_creation' => $profile['date_of_creation'] ?? '',
                    'address_lines' => $addressLines,
                    'address_single' => implode(', ', $addressLines),
                    'postal_code' => $addr['postal_code'] ?? '',
                    'officers' => $officers,
                    'pscs' => $pscs,
                    'previous_names' => $previousNames,
                    'filing_history' => $filings,
                    'accounts_next_due' => $nextAccountsDue,
                    'accounts_last_made_up_to' => $lastMadeUpTo,
                    'confirmation_next_made_up_to' => $csMadeUpTo,
                    'confirmation_next_due' => $csNextDue,
                    'ard_month' => ! empty($ard['month']) ? date('M', mktime(0, 0, 0, (int) $ard['month'], 1)) : 'Jun',
                    'ard_day' => (int) ($ard['day'] ?? 30),
                    'cs01_month' => $csMadeUpTo ? date('M', strtotime($csMadeUpTo)) : 'Jun',
                    'cs01_day' => $csMadeUpTo ? (int) date('j', strtotime($csMadeUpTo)) : 18,
                ];
            }
        }

        $demo = collect($this->demoCatalog())->firstWhere('company_number', $companyNumber);
        if (! $demo) {
            return null;
        }

        return [
            'mode' => 'demo',
            'company_name' => $demo['title'],
            'company_number' => $demo['company_number'],
            'business_type' => 'Limited Company',
            'company_status' => $demo['company_status'],
            'jurisdiction' => 'England & Wales',
            'subtype' => 'Limited by Shares',
            'sic_codes' => $demo['sic_codes'],
            'date_of_creation' => $demo['date_of_creation'],
            'address_lines' => $demo['address_lines'],
            'address_single' => implode(', ', $demo['address_lines']),
            'postal_code' => end($demo['address_lines']) ?: '',
            'officers' => $demo['officers'],
            'pscs' => $demo['pscs'],
            'previous_names' => [],
            'filing_history' => [
                ['date' => $demo['date_of_creation'], 'category' => 'incorporation', 'type' => 'NEWINC', 'description' => 'Incorporation'],
            ],
            'accounts_next_due' => date('Y-m-d', strtotime('+9 months')),
            'accounts_last_made_up_to' => null,
            'confirmation_next_made_up_to' => date('Y-m-d', strtotime('+12 months')),
            'confirmation_next_due' => date('Y-m-d', strtotime('+12 months +14 days')),
            'ard_month' => $demo['ard_month'],
            'ard_day' => $demo['ard_day'],
            'cs01_month' => $demo['cs01_month'],
            'cs01_day' => $demo['cs01_day'],
        ];
    }

    private function demoCatalog(): array
    {
        return [
            [
                'company_number' => '15786838',
                'title' => 'NEXTECK LIMITED',
                'company_status' => 'active',
                'sic_codes' => ['62012 - Business and domestic software development'],
                'date_of_creation' => '2024-06-18',
                'address_lines' => ['33 Beechwood Grove', 'London', 'England', 'W3 7HX'],
                'officers' => [
                    ['name' => 'Ghufran, Afifa', 'role' => 'director', 'appointed_on' => '25 November 2026'],
                ],
                'pscs' => [],
                'ard_month' => 'Jun',
                'ard_day' => 30,
                'cs01_month' => 'Jun',
                'cs01_day' => 17,
            ],
            [
                'company_number' => '12489012',
                'title' => 'COFFEE AND CAKE LTD',
                'company_status' => 'active',
                'sic_codes' => ['56101 - Licensed restaurants'],
                'date_of_creation' => '2020-02-14',
                'address_lines' => ['18 Clerkenwell Road', 'London', 'England', 'EC1M 5PS'],
                'officers' => [
                    ['name' => 'Thornton, Emma', 'role' => 'director', 'appointed_on' => '14 February 2020'],
                ],
                'pscs' => [
                    ['name' => 'Emma Thornton', 'natures_of_control' => ['Ownership of shares – 75% or more']],
                ],
                'ard_month' => 'Mar',
                'ard_day' => 31,
                'cs01_month' => 'Feb',
                'cs01_day' => 14,
            ],
            [
                'company_number' => '09841220',
                'title' => 'CROSSROADS LOGISTICS LTD',
                'company_status' => 'active',
                'sic_codes' => ['49410 - Freight transport by road'],
                'date_of_creation' => '2018-06-11',
                'address_lines' => ['4 Docklands Way', 'London', 'England', 'E14 9YQ'],
                'officers' => [
                    ['name' => 'Reid, Marcus', 'role' => 'director', 'appointed_on' => '11 June 2018'],
                ],
                'pscs' => [
                    ['name' => 'Marcus Reid', 'natures_of_control' => ['Ownership of shares – 50% to 75%']],
                ],
                'ard_month' => 'Jun',
                'ard_day' => 30,
                'cs01_month' => 'Jun',
                'cs01_day' => 11,
            ],
            [
                'company_number' => '13920145',
                'title' => 'TITAN FITNESS GYMS LTD',
                'company_status' => 'active',
                'sic_codes' => ['93130 - Fitness facilities'],
                'date_of_creation' => '2022-04-02',
                'address_lines' => ['92 Deansgate', 'Manchester', 'England', 'M3 2GP'],
                'officers' => [
                    ['name' => 'Mercer, Liam', 'role' => 'director', 'appointed_on' => '2 April 2022'],
                ],
                'pscs' => [
                    ['name' => 'Liam Mercer', 'natures_of_control' => ['Ownership of shares – 75% or more']],
                ],
                'ard_month' => 'Mar',
                'ard_day' => 31,
                'cs01_month' => 'Apr',
                'cs01_day' => 2,
            ],
            [
                'company_number' => '11652499',
                'title' => 'BUSINEVO TECHNOLOGIES LIMITED',
                'company_status' => 'active',
                'sic_codes' => ['62012 - Business and domestic software development'],
                'date_of_creation' => '2018-11-01',
                'address_lines' => ['Rubra One, Mulberry Business Park', 'Fishponds Road', 'Wokingham', 'RG41 2GY'],
                'officers' => [
                    ['name' => 'Businevo Director', 'role' => 'director', 'appointed_on' => '1 November 2018'],
                ],
                'pscs' => [],
                'ard_month' => 'Dec',
                'ard_day' => 31,
                'cs01_month' => 'Nov',
                'cs01_day' => 1,
            ],
        ];
    }
}
