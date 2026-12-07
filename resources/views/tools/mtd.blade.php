@extends('layouts.marketing')

@section('title', 'MTD for Income Tax Checker | Businevo')

@section('content')
<section class="bg-gradient-to-b from-white to-eg-tint py-16" x-data="mtdChecker()">
    <div class="max-w-5xl mx-auto px-6 space-y-8">
        <div>
            <div class="eyebrow">Free tool</div>
            <h1 class="text-eg-navy text-3xl sm:text-4xl font-medium mt-1">MTD for Income Tax checker</h1>
            <p class="text-eg-muted text-sm mt-2">Check qualification dates (£50k from April 2026, £30k from April 2027, £20k from April 2028) for one client or a whole list.</p>
        </div>

        <div class="flex gap-3">
            <button @click="mode = 'one'" :class="mode === 'one' ? 'btn-eg-primary' : 'btn-eg-outline'" class="btn-eg-sm">One client</button>
            <button @click="mode = 'list'" :class="mode === 'list' ? 'btn-eg-primary' : 'btn-eg-outline'" class="btn-eg-sm">A list of clients</button>
        </div>

        {{-- One Client Mode --}}
        <div x-show="mode === 'one'" class="space-y-6">
            <div class="bg-white rounded-[20px] border border-eg-border shadow-eg-md p-6 sm:p-8 grid sm:grid-cols-3 gap-5">
                <div>
                    <label class="block text-xs font-mono text-eg-navy font-semibold mb-1.5">Qualifying income 2024 to 2025 (&pound;)</label>
                    <input type="number" min="0" step="1" placeholder="0" x-model.number="y24" class="w-full px-4 py-2.5 rounded-[8px] border border-eg-border">
                    <span class="text-[11px] text-eg-muted">Over &pound;50,000 &rarr; April 2026</span>
                </div>
                <div>
                    <label class="block text-xs font-mono text-eg-navy font-semibold mb-1.5">Qualifying income 2025 to 2026 (&pound;)</label>
                    <input type="number" min="0" step="1" placeholder="0" x-model.number="y25" class="w-full px-4 py-2.5 rounded-[8px] border border-eg-border">
                    <span class="text-[11px] text-eg-muted">Over &pound;30,000 &rarr; April 2027</span>
                </div>
                <div>
                    <label class="block text-xs font-mono text-eg-navy font-semibold mb-1.5">Qualifying income 2026 to 2027 (&pound;)</label>
                    <input type="number" min="0" step="1" placeholder="0" x-model.number="y26" class="w-full px-4 py-2.5 rounded-[8px] border border-eg-border">
                    <span class="text-[11px] text-eg-muted">Over &pound;20,000 &rarr; April 2028</span>
                </div>
            </div>

            <div class="bg-eg-navy text-white rounded-[16px] p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="font-mono text-xs text-eg-green uppercase">MTD Eligibility Result</div>
                    <div class="text-2xl font-semibold mt-1" x-text="classify(y24, y25, y26)"></div>
                </div>
                <div class="text-xs font-mono text-white/80">Quarterly updates: 7 Aug &middot; 7 Nov &middot; 7 Feb &middot; 7 May &middot; Final return 31 Jan</div>
            </div>
        </div>

        {{-- Bulk List Mode --}}
        <div x-show="mode === 'list'" class="space-y-6" style="display: none;">
            <div class="bg-white rounded-[20px] border border-eg-border shadow-eg-md p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="text-sm font-semibold text-eg-navy">Paste clients (`Client name, 2024-25, 2025-26, 2026-27`)</label>
                    <button @click="loadExample()" class="font-mono text-xs text-eg-g7 underline">Try the example list</button>
                </div>
                <textarea rows="6" x-model="rawList" class="w-full px-4 py-3 rounded-[8px] border border-eg-border font-mono text-xs"></textarea>
                <div class="flex flex-wrap gap-3">
                    <button @click="parseList()" class="btn-eg-sm btn-eg-primary">Check my clients</button>
                    <button @click="downloadCsv()" x-show="parsed.length" class="btn-eg-sm btn-eg-outline">Download as CSV</button>
                    <button @click="window.print()" x-show="parsed.length" class="btn-eg-sm btn-eg-outline">Print</button>
                </div>
            </div>

            <div x-show="parsed.length" class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-center">
                <div class="bg-white p-4 rounded-[12px] border border-eg-border"><div class="text-2xl font-semibold text-eg-navy" x-text="countCohort('From 6 April 2026')"></div><div class="text-xs text-eg-muted">From April 2026</div></div>
                <div class="bg-white p-4 rounded-[12px] border border-eg-border"><div class="text-2xl font-semibold text-eg-navy" x-text="countCohort('From 6 April 2027')"></div><div class="text-xs text-eg-muted">From April 2027</div></div>
                <div class="bg-white p-4 rounded-[12px] border border-eg-border"><div class="text-2xl font-semibold text-eg-navy" x-text="countCohort('From 6 April 2028')"></div><div class="text-xs text-eg-muted">From April 2028</div></div>
                <div class="bg-white p-4 rounded-[12px] border border-eg-border"><div class="text-2xl font-semibold text-eg-muted" x-text="countCohort('Not required yet')"></div><div class="text-xs text-eg-muted">Not required yet</div></div>
            </div>

            <div x-show="parsed.length" class="bg-white rounded-[16px] border border-eg-border overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-eg-cool font-mono text-xs uppercase text-eg-navy">
                        <tr>
                            <th class="p-3">Client</th>
                            <th class="p-3">2024 to 2025</th>
                            <th class="p-3">2025 to 2026</th>
                            <th class="p-3">2026 to 2027</th>
                            <th class="p-3">Uses MTD</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-eg-border">
                        <template x-for="row in parsed" :key="row.name + row.cohort">
                            <tr>
                                <td class="p-3 font-medium text-eg-navy" x-text="row.name"></td>
                                <td class="p-3 font-mono text-xs" x-text="row.y24 !== '' ? '£' + Number(row.y24).toLocaleString() : '—'"></td>
                                <td class="p-3 font-mono text-xs" x-text="row.y25 !== '' ? '£' + Number(row.y25).toLocaleString() : '—'"></td>
                                <td class="p-3 font-mono text-xs" x-text="row.y26 !== '' ? '£' + Number(row.y26).toLocaleString() : '—'"></td>
                                <td class="p-3 font-mono text-xs font-semibold text-eg-g7" x-text="row.cohort"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<script>
function mtdChecker() {
    return {
        mode: 'one',
        y24: 55000,
        y25: 0,
        y26: 0,
        rawList: '',
        parsed: [],

        classify(a, b, c) {
            if (Number(a) > 50000) return 'From 6 April 2026';
            if (Number(b) > 30000) return 'From 6 April 2027';
            if (Number(c) > 20000) return 'From 6 April 2028';
            return 'Not required yet';
        },

        loadExample() {
            this.rawList = [
                'Carter Bakery, 62000, 65000, 70000',
                'J Patel (lettings), 18000, 34000, 36000',
                'Northfield Design, 12000, 15000, 24000',
                'S Okafor, 9000, 11000, 14000',
                'Hill Street Flats, 41000, 46000, 48000',
                'M Brennan (consultant), 52000, ,',
            ].join('\n');
            this.parseList();
        },

        parseList() {
            this.parsed = this.rawList.split(/\r?\n/).map(l => l.trim()).filter(Boolean).map(line => {
                const parts = line.split(/[,\t]/).map(s => s.trim());
                const y24 = parts[1] || '';
                const y25 = parts[2] || '';
                const y26 = parts[3] || '';
                return { name: parts[0], y24, y25, y26, cohort: this.classify(y24, y25, y26) };
            });
        },

        countCohort(label) {
            return this.parsed.filter(r => r.cohort === label).length;
        },

        downloadCsv() {
            const rows = ['Client,2024 to 2025,2025 to 2026,2026 to 2027,Uses MTD for Income Tax'];
            this.parsed.forEach(r => {
                rows.push(`"${r.name.replace(/"/g, '""')}",${r.y24},${r.y25},${r.y26},${r.cohort}`);
            });
            const blob = new Blob([rows.join('\n')], { type: 'text/csv' });
            const a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = 'mtd-income-tax-clients.csv';
            a.click();
        }
    }
}
</script>
@endsection
