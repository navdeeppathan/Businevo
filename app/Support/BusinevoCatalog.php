<?php

namespace App\Support;

class BusinevoCatalog
{
    public const MODULES = [
        'dashboard' => 'Dashboard',
        'clients' => 'Clients',
        'deals' => 'Deals',
        'proposals' => 'Proposals & LoEs',
        'jobs' => 'Jobs',
        'time_logs' => 'Time logs',
        'invoicing' => 'Invoicing',
        'automations' => 'Automations',
    ];

    public static function calculateMonthlyPrice(int $clients, bool $xeroSync = false): array
    {
        if ($clients > 30000) {
            return [
                'clients' => $clients,
                'base_price' => null,
                'xero_addon' => $xeroSync ? 4 : 0,
                'total_price' => null,
                'enterprise' => true,
                'team_label' => 'For enterprise',
                'band_label' => '30,000+ clients',
            ];
        }

        $clients = max(1, $clients);

        $base = match (true) {
            $clients <= 5 => 9,
            $clients <= 25 => 25,
            $clients <= 50 => 35,
            $clients <= 100 => 59,
            $clients <= 400 => 59 + ((int) ceil(($clients - 100) / 50) * 10),
            $clients <= 1000 => 149 + ((int) ceil(($clients - 400) / 100 - 1) * 20),
            $clients <= 2500 => 309 + ((int) ceil(($clients - 1000) / 250 - 1) * 45),
            default => (int) (34 + 0.2 * (250 * ceil($clients / 250)) + (((int) ceil($clients / 250) % 2 === 1) ? 5 : 0)),
        };

        $teamLabel = match (true) {
            $clients <= 1500 => 'For small teams',
            $clients <= 6000 => 'For medium-sized teams',
            $clients <= 15000 => 'For large teams',
            default => 'For very large teams',
        };

        $xeroAddon = $xeroSync ? 4 : 0;

        return [
            'clients' => $clients,
            'base_price' => $base,
            'xero_addon' => $xeroAddon,
            'total_price' => $base + $xeroAddon,
            'enterprise' => false,
            'team_label' => $teamLabel,
            'band_label' => number_format($clients) . ' clients',
        ];
    }

    public static function featureGroups(): array
    {
        return [
            'win_work' => [
                'label' => 'Win work',
                'items' => [
                    ['slug' => 'pipeline', 'name' => 'Pipeline', 'desc' => 'Visual Kanban sales deals board tracking prospects from first enquiry to signed engagement.'],
                    ['slug' => 'proposals', 'name' => 'Proposals', 'desc' => 'Branded, interactive proposals connected directly to your pricing tool and engagement letters.'],
                    ['slug' => 'pricing-tool', 'name' => 'Pricing Tool', 'desc' => 'Formula and value-based fee pricing using turnover, transaction volume, or custom fields.'],
                    ['slug' => 'catch-up-fees', 'name' => 'Catch-Up Fees', 'desc' => 'Calculate and present one-off historical catch-up work alongside recurring monthly retainers.'],
                    ['slug' => 'custom-services', 'name' => 'Custom Services', 'desc' => 'Create bespoke advisory or compliance services tailored to your practice offering.'],
                ],
            ],
            'onboard_clients' => [
                'label' => 'Onboard clients',
                'items' => [
                    ['slug' => 'letter-of-engagement', 'name' => 'Letter of Engagement', 'desc' => 'Auto-generated engagement letters mapped to your selected services, fees, and practice terms.'],
                    ['slug' => 'letter-of-disengagement', 'name' => 'Letter of Disengagement', 'desc' => 'Standardised offboarding letters with clean audit trails when engagements conclude.'],
                    ['slug' => 'professional-clearance-letters', 'name' => 'Professional Clearance Letters', 'desc' => 'Send outgoing professional clearance requests to previous accountants in one click.'],
                    ['slug' => 'document-templates', 'name' => 'Document Templates', 'desc' => 'Reusable templates with dynamic client and practice merge fields across letters and emails.'],
                    ['slug' => 'e-signature', 'name' => 'E-Signature', 'desc' => 'Built-in electronic signing with IP, timestamp, and signer verification audit logs.'],
                    ['slug' => 'client-portal', 'name' => 'Client Portal', 'desc' => 'Branded two-way encrypted document exchange, forms, and online approvals.'],
                    ['slug' => 'mobile-app', 'name' => 'Mobile App', 'desc' => 'QR-paired mobile portal experience with push alerts and instant document sign-off.'],
                    ['slug' => 'forms', 'name' => 'Forms', 'desc' => 'Custom onboarding and information-gathering forms linked directly to client records.'],
                    ['slug' => 'aml', 'name' => 'AML', 'desc' => 'Built-in client risk assessments, ownership charts, ID checks, and biometric verification.', 'badge' => 'New'],
                ],
            ],
            'manage_work' => [
                'label' => 'Manage work',
                'items' => [
                    ['slug' => 'task-management', 'name' => 'Task Management', 'desc' => 'Kanban job boards tracking Help needed, In progress, Waiting on client, Ready to file, and Sent to client.'],
                    ['slug' => 'workflow', 'name' => 'Workflow', 'desc' => 'Automated recurring service schedules that spawn jobs ahead of statutory deadlines.'],
                    ['slug' => 'job-phases', 'name' => 'Job Phases', 'desc' => 'Break every job into structured phases with clear time budgets and ownership.'],
                    ['slug' => 'checklist', 'name' => 'Checklists', 'desc' => 'Standard operating checklists inside every job so nothing is ever missed.'],
                    ['slug' => 'dashboard', 'name' => 'Dashboard', 'desc' => 'Real-time overview of deadlines, overdue jobs, unsigned proposals, and team capacity.'],
                    ['slug' => 'filtering', 'name' => 'Filtering', 'desc' => 'Slice clients, jobs, and deadlines by manager, office, VAT quarter, status, or custom fields.'],
                    ['slug' => 'custom-fields', 'name' => 'Custom Fields', 'desc' => 'Store practice-specific metadata usable in filters, templates, and fee formulas.'],
                    ['slug' => 'time-tracking', 'name' => 'Time Tracking', 'desc' => 'Live timers and billable timesheets tied directly to clients and jobs.'],
                    ['slug' => 'chrome-extension', 'name' => 'Chrome Extension', 'desc' => 'Toolbar shortcuts, 1-click timers, and client time-log reminders across any browser tab.', 'badge' => 'New'],
                ],
            ],
            'communicate_team' => [
                'label' => 'Communicate & team',
                'items' => [
                    ['slug' => 'automated-email', 'name' => 'Automated Email', 'desc' => 'Rule-based deadline chasing, records requests, and Self Assessment 30-day reminders.'],
                    ['slug' => 'bulk-message', 'name' => 'Bulk Message', 'desc' => 'Filter client cohorts and schedule personalised mass updates with merge tags.'],
                    ['slug' => 'email-integration', 'name' => 'Email Integration', 'desc' => 'Two-way Microsoft 365 & Gmail sync filed directly against each client record.'],
                    ['slug' => 'colleague-tagging', 'name' => 'Colleague Tagging', 'desc' => '@mention teammates inside client notes and job threads for instant handoffs.'],
                    ['slug' => 'core-values', 'name' => 'Core Values', 'desc' => 'Pin your practice core values inside the workspace to keep the team aligned.'],
                    ['slug' => 'unlimited-users', 'name' => 'Unlimited Users', 'desc' => 'Add every partner, manager, and bookkeeper with zero per-seat fees.'],
                    ['slug' => 'module-access', 'name' => 'Module Access', 'desc' => 'Toggle all 8 modules globally or override permissions per team member.'],
                    ['slug' => 'multiple-offices', 'name' => 'Multiple Offices', 'desc' => 'Manage regional branches and acquired practices with separate legal entities and filtered client lists.'],
                ],
            ],
        ];
    }

    public static function integrationsList(): array
    {
        return [
            ['key' => 'xero', 'name' => 'Xero', 'category' => 'Accounting & Bookkeeping', 'description' => 'Two-way client details, contact, and invoice sync with Xero (+£4/month option).'],
            ['key' => 'quickbooks', 'name' => 'QuickBooks', 'category' => 'Accounting & Bookkeeping', 'description' => 'Sync client records and bookkeeping status with QuickBooks Online.'],
            ['key' => 'freeagent', 'name' => 'FreeAgent', 'category' => 'Accounting & Bookkeeping', 'description' => 'Keep sole trader and limited company records aligned with FreeAgent.'],
            ['key' => 'taxcalc', 'name' => 'TaxCalc', 'category' => 'Tax & Compliance', 'description' => 'Sync client records, SIC codes, tax deadlines, and AML registration seamlessly.'],
            ['key' => 'hmrc', 'name' => 'HMRC (64-8)', 'category' => 'Tax & Compliance', 'description' => 'Streamline Form 64-8 agent authorisation and MTD deadline tracking.'],
            ['key' => 'companies_house', 'name' => 'Companies House', 'category' => 'Tax & Compliance', 'description' => 'Auto-populate incorporation dates, year ends, confirmation statements, and PSC ownership charts.'],
            ['key' => 'xenon_connect', 'name' => 'Xenon Connect', 'category' => 'Data Quality & AI', 'description' => 'Pull bookkeeping health scores and transaction volumes directly into pricing and jobs.'],
            ['key' => 'rq', 'name' => 'RQ', 'category' => 'Data Quality & AI', 'description' => 'Automated record quality checks and pre-accounts readiness workflows.'],
            ['key' => 'xama', 'name' => 'Xama (AML)', 'category' => 'AML & Source of Funds', 'description' => 'Sync AML verification status and ID checks alongside built-in AML tools.'],
            ['key' => 'armalytix', 'name' => 'Armalytix', 'category' => 'AML & Source of Funds', 'description' => 'Request Open Banking source-of-funds reports during client onboarding.'],
            ['key' => 'adfin', 'name' => 'Adfin', 'category' => 'Payments', 'description' => 'Collect Direct Debit and instant open-banking fee payments from proposals.'],
            ['key' => 'crezco', 'name' => 'Crezco', 'category' => 'Payments', 'description' => 'Low-fee account-to-account invoice payments for UK practices.'],
        ];
    }

    public static function ukSicCodes(): array
    {
        return [
            '10920 - Manufacture of prepared pet foods',
            '11010 - Distilling, rectifying and blending of spirits',
            '11020 - Manufacture of wine from grape',
            '11030 - Manufacture of cider and other fruit wines',
            '11040 - Manufacture of other non-distilled fermented beverages',
            '11050 - Manufacture of beer',
            '11060 - Manufacture of malt',
            '11070 - Manufacture of soft drinks; production of mineral waters and other bottled waters',
            '12000 - Manufacture of tobacco products',
            '41100 - Development of building projects',
            '41201 - Construction of commercial buildings',
            '41202 - Construction of domestic buildings',
            '43210 - Electrical installation',
            '43220 - Plumbing, heat and air-conditioning installation',
            '45112 - Sale of used cars and light motor vehicles',
            '47110 - Retail sale in non-specialised stores with food, beverages or tobacco predominating',
            '47910 - Retail sale via mail order houses or via Internet',
            '49410 - Freight transport by road',
            '56101 - Licensed restaurants',
            '56102 - Unlicensed restaurants and cafes',
            '56103 - Take-away food shops and mobile food stands',
            '62011 - Ready-made interactive leisure and entertainment software development',
            '62012 - Business and domestic software development',
            '62020 - Information technology consultancy activities',
            '62090 - Other information technology service activities',
            '63110 - Data processing, hosting and related activities',
            '64209 - Activities of other holding companies n.e.c.',
            '68100 - Buying and selling of own real estate',
            '68209 - Other letting and operating of own or leased real estate',
            '68320 - Management of real estate on a fee or contract basis',
            '69102 - Solicitors',
            '69201 - Accounting and auditing activities',
            '69202 - Bookkeeping activities',
            '69203 - Tax consultancy',
            '70221 - Financial management',
            '70229 - Management consultancy activities other than financial management',
            '71111 - Architectural activities',
            '71129 - Other engineering activities',
            '73110 - Advertising agencies',
            '74100 - Specialised design activities',
            '78109 - Other activities of employment placement agencies',
            '82990 - Other business support service activities n.e.c.',
            '85590 - Other education n.e.c.',
            '86210 - General medical practice activities',
            '86230 - Dental practice activities',
            '93130 - Fitness facilities',
            '96020 - Hairdressing and other beauty treatment',
            '96090 - Other service activities n.e.c.',
        ];
    }
}
