@extends('layouts.marketing')

@section('title', 'Engagement Letter Builder | Businevo')

@section('content')
<section class="bg-gradient-to-b from-white to-eg-tint py-16" x-data="loeBuilder()">
    <div class="max-w-[1260px] mx-auto px-6 grid lg:grid-cols-12 gap-10">
        {{-- Left 4-Step Controls --}}
        <div class="lg:col-span-5 space-y-6">
            <div>
                <div class="eyebrow">Free 4-step builder</div>
                <h1 class="text-eg-navy text-3xl font-medium mt-1">Engagement letter builder</h1>
            </div>

            <div class="bg-white rounded-[20px] border border-eg-border shadow-eg-md p-6 space-y-5">
                <div>
                    <label class="block text-xs font-mono uppercase text-eg-g7 font-semibold mb-1.5">1. Your practice name</label>
                    <input type="text" x-model="practiceName" placeholder="Northbank Tax & Advisory" class="w-full px-4 py-2.5 rounded-[8px] border border-eg-border">
                </div>

                <div>
                    <label class="block text-xs font-mono uppercase text-eg-g7 font-semibold mb-2">2. Who is the client?</label>
                    <div class="grid grid-cols-2 gap-2 text-xs font-medium">
                        <template x-for="ct in Object.keys(clientPresets)" :key="ct">
                            <button type="button" @click="selectClientType(ct)"
                                    :class="clientType === ct ? 'bg-eg-navy text-white border-eg-navy' : 'bg-white text-eg-navy border-eg-border'"
                                    class="px-3 py-2 rounded-[8px] border text-left" x-text="ct"></button>
                        </template>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-mono uppercase text-eg-g7 font-semibold mb-2">3. Which services?</label>
                    <div class="flex flex-wrap gap-2">
                        <template x-for="svc in availableServices()" :key="svc.name">
                            <button type="button" @click="toggleService(svc.name)"
                                    :class="selectedServices.includes(svc.name) ? 'bg-eg-g6 text-white border-eg-g6' : 'bg-eg-cool text-eg-navy border-eg-border'"
                                    class="px-3 py-1.5 rounded-full border text-xs font-medium" x-text="svc.name"></button>
                        </template>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-mono uppercase text-eg-g7 font-semibold mb-1.5">4. Annual turnover</label>
                    <select x-model="turnoverBand" class="w-full px-4 py-2.5 rounded-[8px] border border-eg-border bg-white text-sm">
                        <option value="1">Under &pound;90,000</option>
                        <option value="1.25">&pound;90,000 to &pound;250,000</option>
                        <option value="1.6">&pound;250,000 to &pound;1 million</option>
                        <option value="2">Over &pound;1 million</option>
                    </select>
                </div>
            </div>
        </div>

        {{-- Right Live Letter Preview --}}
        <div class="lg:col-span-7 bg-white rounded-[24px] border border-eg-border shadow-eg-xl p-8 space-y-6">
            <div class="flex items-start justify-between border-b border-eg-border pb-4">
                <div>
                    <div class="text-xl font-semibold text-eg-navy" x-text="practiceName || 'Northbank Tax & Advisory'"></div>
                    <div class="font-mono text-xs text-eg-muted">Letter of engagement &middot; {{ now()->format('j F Y') }}</div>
                </div>
                <div class="text-right">
                    <div class="font-semibold text-eg-navy" x-text="preset().sampleClient"></div>
                    <div class="font-mono text-sm text-eg-g7 font-semibold" x-text="'£' + annualTotal().toLocaleString() + '/yr (£' + monthlyTotal() + '/mo)'"></div>
                </div>
            </div>

            <div class="text-sm text-eg-ink space-y-4">
                <p><strong x-text="preset().salutation"></strong></p>
                <p>Thank you for choosing <strong x-text="practiceName || 'Northbank Tax & Advisory'"></strong> to act as your accountants and tax advisers.</p>

                <div>
                    <h3 class="font-semibold text-eg-navy mb-1.5">The services we will provide</h3>
                    <ul class="list-disc pl-5 space-y-1 text-eg-muted">
                        <template x-for="item in pricedItems()" :key="item.name">
                            <li><strong class="text-eg-navy" x-text="item.name"></strong> &mdash; &pound;<span x-text="item.fee.toLocaleString()"></span>/year</li>
                        </template>
                    </ul>
                </div>

                <div>
                    <h3 class="font-semibold text-eg-navy mb-1">Your responsibilities &amp; Anti-money laundering</h3>
                    <p class="text-xs text-eg-muted">You agree to provide full, accurate records promptly. We are required under UK AML regulations to verify identity and beneficial ownership prior to acting.</p>
                </div>

                <div class="p-4 rounded-[12px] bg-eg-tint border border-eg-border flex items-center justify-between">
                    <div>
                        <div class="font-semibold text-eg-navy">Total &pound;<span x-text="annualTotal().toLocaleString()"></span> a year</div>
                        <div class="text-xs text-eg-muted">Payable as &pound;<span x-text="monthlyTotal()"></span> a month by Direct Debit. Fees exclude VAT.</div>
                    </div>
                    <span class="px-3 py-1 rounded bg-white font-mono text-xs text-eg-g7 border border-eg-border">Signed online</span>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
function loeBuilder() {
    return {
        practiceName: 'Northbank Tax & Advisory',
        clientType: 'Limited company',
        turnoverBand: '1',
        selectedServices: ['Annual accounts', 'Corporation tax return', 'Confirmation statement'],
        clientPresets: {
            'Limited company': {
                sampleClient: 'Coffee and Cake Ltd',
                salutation: 'Dear Directors,',
                defaults: ['Annual accounts', 'Corporation tax return', 'Confirmation statement'],
                services: [
                    { name: 'Annual accounts', fee: 900, fixed: false },
                    { name: 'Corporation tax return', fee: 350, fixed: false },
                    { name: 'Confirmation statement', fee: 60, fixed: true },
                    { name: 'VAT returns', fee: 480, fixed: false },
                    { name: 'Payroll', fee: 360, fixed: false },
                    { name: 'Bookkeeping', fee: 1200, fixed: false },
                ]
            },
            'Sole trader': {
                sampleClient: 'Carter Bakery',
                salutation: 'Dear Daniel,',
                defaults: ['Annual accounts', 'Self Assessment tax return'],
                services: [
                    { name: 'Annual accounts', fee: 450, fixed: false },
                    { name: 'Self Assessment tax return', fee: 250, fixed: false },
                    { name: 'MTD for Income Tax', fee: 400, fixed: false },
                    { name: 'VAT returns', fee: 480, fixed: false },
                    { name: 'Payroll', fee: 360, fixed: false },
                    { name: 'Bookkeeping', fee: 1200, fixed: false },
                ]
            },
            'Partnership': {
                sampleClient: 'Sterling & Son',
                salutation: 'Dear Partners,',
                defaults: ['Annual accounts', 'Partnership tax return'],
                services: [
                    { name: 'Annual accounts', fee: 550, fixed: false },
                    { name: 'Partnership tax return', fee: 300, fixed: false },
                    { name: 'Self Assessment tax return', fee: 250, fixed: false },
                    { name: 'VAT returns', fee: 480, fixed: false },
                    { name: 'Bookkeeping', fee: 1200, fixed: false },
                ]
            },
            'Landlord': {
                sampleClient: 'J Patel (Lettings)',
                salutation: 'Dear Jay,',
                defaults: ['Self Assessment tax return', 'MTD for Income Tax'],
                services: [
                    { name: 'Self Assessment tax return', fee: 250, fixed: false },
                    { name: 'MTD for Income Tax', fee: 400, fixed: false },
                    { name: 'Bookkeeping', fee: 1200, fixed: false },
                ]
            },
            'Individual': {
                sampleClient: 'Priya Shah',
                salutation: 'Dear Priya,',
                defaults: ['Self Assessment tax return'],
                services: [
                    { name: 'Self Assessment tax return', fee: 250, fixed: false },
                ]
            }
        },
        preset() { return this.clientPresets[this.clientType]; },
        availableServices() { return this.preset().services; },
        selectClientType(ct) {
            this.clientType = ct;
            this.selectedServices = [...this.clientPresets[ct].defaults];
        },
        toggleService(name) {
            if (this.selectedServices.includes(name)) {
                if (this.selectedServices.length > 1) this.selectedServices = this.selectedServices.filter(s => s !== name);
            } else {
                this.selectedServices.push(name);
            }
        },
        pricedItems() {
            const mult = Number(this.turnoverBand);
            return this.availableServices()
                .filter(s => this.selectedServices.includes(s.name))
                .map(s => ({
                    name: s.name,
                    fee: s.fixed ? s.fee : Math.round((s.fee * mult) / 5) * 5
                }));
        },
        annualTotal() {
            return this.pricedItems().reduce((sum, i) => sum + i.fee, 0);
        },
        monthlyTotal() {
            return Math.round(this.annualTotal() / 12);
        }
    }
}
</script>
@endsection
