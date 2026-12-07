@extends('layouts.marketing')

@section('title', 'Company Filing Deadlines Calculator | Businevo')

@section('content')
<section class="bg-gradient-to-b from-white to-eg-tint py-16" x-data="deadlinesTool()">
    <div class="max-w-4xl mx-auto px-6 space-y-8">
        <div>
            <div class="eyebrow">Free tool</div>
            <h1 class="text-eg-navy text-3xl sm:text-4xl font-medium mt-1">Company filing deadlines calculator</h1>
            <p class="text-eg-muted text-sm mt-2">Private limited company statutory deadlines for Companies House &amp; HMRC.</p>
        </div>

        <div class="bg-white rounded-[20px] border border-eg-border shadow-eg-lg p-6 sm:p-8 space-y-5">
            <div>
                <label for="egt-dl-end" class="block text-sm font-semibold text-eg-navy">Accounting period end date</label>
                <input id="egt-dl-end" type="date" x-model="periodEnd" class="mt-1.5 w-full sm:w-72 px-4 py-2.5 rounded-[8px] border border-eg-border">
                <p class="text-xs text-eg-muted mt-1">The last day of the period the accounts cover, usually the accounting reference date.</p>
            </div>

            <label class="flex items-center gap-2.5 text-sm font-medium text-eg-navy cursor-pointer">
                <input id="egt-dl-first" type="checkbox" x-model="isFirst" class="w-4 h-4 accent-eg-g6">
                <span>These are the company&rsquo;s first accounts</span>
            </label>

            <div x-show="isFirst" x-transition>
                <label for="egt-dl-inc" class="block text-sm font-semibold text-eg-navy">Date of incorporation</label>
                <input id="egt-dl-inc" type="date" x-model="incDate" class="mt-1.5 w-full sm:w-72 px-4 py-2.5 rounded-[8px] border border-eg-border">
                <p class="text-xs text-eg-muted mt-1">First accounts have their own deadline if the first period is longer than 12 months.</p>
                <p x-show="incError()" class="text-xs text-eg-red font-medium mt-1" x-text="incError()"></p>
            </div>

            <div class="grid sm:grid-cols-2 gap-4 pt-2 border-t border-eg-border">
                <div>
                    <label for="egt-dl-cst" class="block text-sm font-semibold text-eg-navy">Confirmation statement (optional)</label>
                    <select id="egt-dl-cst" x-model="csMode" class="mt-1.5 w-full px-4 py-2.5 rounded-[8px] border border-eg-border bg-white">
                        <option value="cs">Date of the last confirmation statement</option>
                        <option value="inc">Incorporation date (no statement filed yet)</option>
                    </select>
                </div>
                <div>
                    <label for="egt-dl-cs" class="block text-sm font-semibold text-eg-navy">Confirmation statement reference date</label>
                    <input id="egt-dl-cs" type="date" x-model="csDate" class="mt-1.5 w-full px-4 py-2.5 rounded-[8px] border border-eg-border">
                </div>
            </div>
        </div>

        <div class="grid sm:grid-cols-2 gap-4">
            <template x-for="item in results()" :key="item.title">
                <div class="bg-white rounded-[16px] p-5 border border-eg-border shadow-eg-sm">
                    <div class="flex items-center justify-between">
                        <span class="font-mono text-xs uppercase text-eg-g7 font-semibold" x-text="item.authority"></span>
                        <span class="font-mono text-xs text-eg-muted" x-text="item.relative"></span>
                    </div>
                    <h3 class="text-lg font-semibold text-eg-navy mt-1" x-text="item.title"></h3>
                    <div class="text-xl font-semibold text-eg-g6 mt-2" x-text="item.formatted"></div>
                    <p class="text-xs text-eg-muted mt-2" x-text="item.note"></p>
                </div>
            </template>
        </div>

        <div class="flex flex-wrap gap-3">
            <button @click="downloadIcs()" class="btn-eg-sm btn-eg-primary">Add to calendar (.ics)</button>
            <button @click="window.print()" class="btn-eg-sm btn-eg-outline">Print deadlines</button>
        </div>
    </div>
</section>

<script>
function deadlinesTool() {
    return {
        periodEnd: '2026-03-31',
        isFirst: false,
        incDate: '2025-01-10',
        csMode: 'cs',
        csDate: '2025-11-15',

        addMonths(dateStr, months) {
            const d = new Date(dateStr + 'T00:00:00');
            const origDay = d.getDate();
            d.setMonth(d.getMonth() + months);
            if (d.getDate() < origDay) d.setDate(0);
            return d;
        },

        addDays(d, days) {
            const copy = new Date(d.getTime());
            copy.setDate(copy.getDate() + days);
            return copy;
        },

        fmt(d) {
            return d.toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
        },

        rel(d) {
            const diff = Math.round((d - new Date().setHours(0,0,0,0)) / 86400000);
            return diff >= 0 ? `In ${diff} days` : `${Math.abs(diff)} days ago`;
        },

        incError() {
            if (!this.isFirst || !this.incDate || !this.periodEnd) return '';
            if (new Date(this.incDate) >= new Date(this.periodEnd)) {
                return 'The incorporation date should be before the period end date.';
            }
            return '';
        },

        results() {
            if (!this.periodEnd) return [];
            const end = new Date(this.periodEnd + 'T00:00:00');
            let accountsDue = this.addMonths(this.periodEnd, 9);
            let accountsNote = '9 months after accounting period end.';
            let ctSplitNote = '9 months and 1 day after accounting period end.';

            if (this.isFirst && this.incDate && !this.incError()) {
                const inc = new Date(this.incDate + 'T00:00:00');
                const twelveAfterInc = this.addMonths(this.incDate, 12);
                if (end > twelveAfterInc) {
                    const m21 = this.addMonths(this.incDate, 21);
                    const m3 = this.addMonths(this.periodEnd, 3);
                    accountsDue = m21 > m3 ? m21 : m3;
                    accountsNote = 'First period > 12 months: later of 21 months after incorporation or 3 months after period end.';
                    ctSplitNote = 'Note: First periods > 12 months split into two Corporation Tax periods (first 12 months + remainder), so your first payment falls earlier.';
                }
            }

            const ctPay = this.addDays(this.addMonths(this.periodEnd, 9), 1);
            const ct600 = this.addMonths(this.periodEnd, 12);

            const list = [
                { authority: 'Companies House', title: 'Annual accounts', date: accountsDue, formatted: this.fmt(accountsDue), relative: this.rel(accountsDue), note: accountsNote },
                { authority: 'HMRC', title: 'Corporation tax payment', date: ctPay, formatted: this.fmt(ctPay), relative: this.rel(ctPay), note: ctSplitNote },
                { authority: 'HMRC', title: 'Company Tax Return (CT600)', date: ct600, formatted: this.fmt(ct600), relative: this.rel(ct600), note: '12 months after accounting period end.' },
            ];

            if (this.csDate) {
                let reviewEnd = this.addMonths(this.csDate, 12);
                if (this.csMode === 'inc') reviewEnd = this.addDays(reviewEnd, -1);
                const csDue = this.addDays(reviewEnd, 14);
                list.push({
                    authority: 'Companies House',
                    title: 'Confirmation statement (CS01)',
                    date: csDue,
                    formatted: this.fmt(csDue),
                    relative: this.rel(csDue),
                    note: `14 days after review period ends (${this.fmt(reviewEnd)}).`,
                });
            }

            return list;
        },

        downloadIcs() {
            const lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Businevo//Free tools//EN'];
            this.results().forEach((item, idx) => {
                const y = item.date.getFullYear();
                const m = String(item.date.getMonth() + 1).padStart(2, '0');
                const d = String(item.date.getDate()).padStart(2, '0');
                const ymd = `${y}${m}${d}`;
                lines.push('BEGIN:VEVENT', `UID:businevo-${ymd}-${idx}@businevo.app`, `DTSTART;VALUE=DATE:${ymd}`, `SUMMARY:${item.title} (${item.authority})`, `DESCRIPTION:${item.note}`, 'END:VEVENT');
            });
            lines.push('END:VCALENDAR');
            const blob = new Blob([lines.join('\r\n')], { type: 'text/calendar' });
            const a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = 'company-deadlines.ics';
            a.click();
        }
    }
}
</script>
@endsection
