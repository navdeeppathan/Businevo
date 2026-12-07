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
        $apiKey = config('services.companies_house.key');

        if (! empty($apiKey)) {
            $baseUrl = rtrim((string) config('services.companies_house.base_url'), '/');
            $profileRes = Http::withBasicAuth($apiKey, '')->timeout(10)->get("{$baseUrl}/company/{$companyNumber}");

            if ($profileRes->successful()) {
                $profile = $profileRes->json();
                $officersRes = Http::withBasicAuth($apiKey, '')->timeout(10)->get("{$baseUrl}/company/{$companyNumber}/officers");
                $pscRes = Http::withBasicAuth($apiKey, '')->timeout(10)->get("{$baseUrl}/company/{$companyNumber}/persons-with-significant-control");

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
                        'appointed_on' => ! empty($o['appointed_on'])
                            ? date('j F Y', strtotime($o['appointed_on']))
                            : '',
                    ])->values()->all();

                $pscs = collect($pscRes->successful() ? $pscRes->json('items', []) : [])
                    ->filter(fn ($p) => empty($p['ceased_on']))
                    ->map(fn ($p) => [
                        'name' => $p['name'] ?? '',
                        'natures_of_control' => $p['natures_of_control'] ?? [],
                    ])->values()->all();

                $ard = $profile['accounts']['accounting_reference_date'] ?? [];
                $csDate = $profile['confirmation_statement']['next_made_up_to'] ?? null;

                return [
                    'mode' => 'live',
                    'company_name' => $profile['company_name'] ?? '',
                    'company_number' => $profile['company_number'] ?? $companyNumber,
                    'company_status' => $profile['company_status'] ?? 'active',
                    'subtype' => str_contains(strtolower($profile['type'] ?? ''), 'guarantee')
                        ? 'Limited by Guarantee'
                        : 'Limited by Shares',
                    'sic_codes' => $sicCodes,
                    'date_of_creation' => $profile['date_of_creation'] ?? '',
                    'address_lines' => $addressLines,
                    'address_single' => implode(', ', $addressLines),
                    'officers' => $officers,
                    'pscs' => $pscs,
                    'ard_month' => ! empty($ard['month']) ? date('M', mktime(0, 0, 0, (int) $ard['month'], 1)) : 'Jun',
                    'ard_day' => (int) ($ard['day'] ?? 30),
                    'cs01_month' => $csDate ? date('M', strtotime($csDate)) : 'Jun',
                    'cs01_day' => $csDate ? (int) date('j', strtotime($csDate)) : 18,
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
            'company_status' => $demo['company_status'],
            'subtype' => 'Limited by Shares',
            'sic_codes' => $demo['sic_codes'],
            'date_of_creation' => $demo['date_of_creation'],
            'address_lines' => $demo['address_lines'],
            'address_single' => implode(', ', $demo['address_lines']),
            'officers' => $demo['officers'],
            'pscs' => $demo['pscs'],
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
