@extends('layouts.marketing')

@section('title', 'Pricing & Competitor Comparison | Businevo')

@section('content')
<section class="bg-gradient-to-b from-white to-eg-tint py-16 border-b border-eg-border">
    <div class="max-w-[1160px] mx-auto px-6"
         x-data="businevoPricing()">
        <div class="text-center max-w-2xl mx-auto mb-12 space-y-3">
            <div class="eyebrow">Simple, transparent pricing</div>
            <h1 class="text-eg-navy text-4xl sm:text-5xl font-medium">Every feature included. Unlimited users.</h1>
            <p class="text-eg-muted">Pay strictly for the clients you manage. Start with a 28-day free trial — no credit card required.</p>
        </div>

        {{-- Main Interactive Pricing Calculator --}}
        <div class="bg-white rounded-[24px] border border-eg-border shadow-eg-xl p-6 sm:p-10 grid lg:grid-cols-12 gap-8 items-center">
            <div class="lg:col-span-7 space-y-6">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <label for="egCalcInput" class="font-semibold text-eg-navy text-lg">Work out your price</label>
                    <div class="flex items-center gap-2">
                        <input id="egCalcInput" type="number" min="1" max="30001" x-model.number="clients" @input="syncSliderFromClients()"
                               class="w-28 px-3 py-2 rounded-[8px] border border-eg-border font-mono font-semibold text-eg-navy text-right">
                        <span class="text-sm text-eg-muted">clients</span>
                    </div>
                </div>

                <div>
                    <input id="egCalcSlider" type="range" min="0" max="132" x-model.number="slider" @input="syncClientsFromSlider()"
                           class="w-full accent-eg-g6 cursor-pointer h-2 bg-eg-cool rounded-lg">
                    <div class="flex justify-between text-xs font-mono text-eg-muted mt-2">
                        <span>5 clients</span>
                        <span>250</span>
                        <span>1,000</span>
                        <span>15,000</span>
                        <span>30,000+</span>
                    </div>
                </div>

                <label class="flex items-start gap-3 p-4 rounded-[12px] bg-eg-tint border border-eg-border cursor-pointer">
                    <input id="egCalcXero" type="checkbox" x-model="xero" class="mt-1 w-4 h-4 accent-eg-g6">
                    <div>
                        <div class="font-semibold text-eg-navy text-sm">Xero sync: Two-way client sync</div>
                        <div class="text-xs text-eg-muted">Sync client details &amp; contacts automatically (+&pound;4 a month)</div>
                    </div>
                </label>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs font-mono text-eg-navy">
                    <div class="p-3 rounded-[10px] bg-eg-cool">Unlimited users</div>
                    <div class="p-3 rounded-[10px] bg-eg-cool">All 31 features</div>
                    <div class="p-3 rounded-[10px] bg-eg-cool">Client portal &amp; eSign</div>
                    <div class="p-3 rounded-[10px] bg-eg-cool">AML risk tools</div>
                </div>
            </div>

            <div class="lg:col-span-5 bg-eg-navy text-white rounded-[20px] p-7 space-y-5">
                <div class="flex items-center justify-between">
                    <span id="egCalcTeam" class="px-3 py-1 rounded-full bg-white/10 font-mono text-xs text-eg-green" x-text="teamLabel()"></span>
                    <span class="font-mono text-xs text-white/70" x-text="clients > 30000 ? '30,000+ clients' : clients.toLocaleString() + ' clients'"></span>
                </div>

                <div id="egCalcPrice" class="text-3xl sm:text-4xl font-semibold leading-tight" x-text="priceLabel()"></div>

                <p class="text-xs text-white/75">Billed monthly, excludes VAT. SMS charged separately if used. Cancel anytime.</p>

                <a href="{{ route('trial.landing') }}" class="btn-eg btn-eg-primary w-full text-center">Start free 28-day trial</a>
            </div>
        </div>

        {{-- AML Credit Breakdown --}}
        <div class="mt-12 grid md:grid-cols-3 gap-6">
            <div class="bg-white rounded-[16px] p-6 border border-eg-border shadow-eg-sm">
                <div class="eyebrow">Included</div>
                <h3 class="text-xl font-semibold text-eg-navy mt-2">AML Risk Assessments</h3>
                <p class="text-sm text-eg-muted mt-2">Client risk assessments, Companies House PSC monitoring, and firm-wide AML registers included at £0.</p>
            </div>
            <div class="bg-white rounded-[16px] p-6 border border-eg-border shadow-eg-sm">
                <div class="eyebrow">4 Credits</div>
                <h3 class="text-xl font-semibold text-eg-navy mt-2">AML ID Check — &pound;2.00</h3>
                <p class="text-sm text-eg-muted mt-2">Sanctions, PEPs, and adverse media screening. Drops from &pound;1.60 with volume credits (12-month validity).</p>
            </div>
            <div class="bg-white rounded-[16px] p-6 border border-eg-border shadow-eg-sm">
                <div class="eyebrow">9 Credits</div>
                <h3 class="text-xl font-semibold text-eg-navy mt-2">Biometric Check — &pound;4.50</h3>
                <p class="text-sm text-eg-muted mt-2">Companies House standard biometric identity verification. Drops from &pound;3.60 with volume packs.</p>
            </div>
        </div>

        {{-- Live Competitor Comparison Table --}}
        <div class="mt-16 bg-white rounded-[24px] border border-eg-border shadow-eg-md p-6 sm:p-10">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-8">
                <div>
                    <div class="eyebrow">Real-world comparison</div>
                    <h2 class="text-3xl font-medium text-eg-navy mt-1">How Businevo compares in real terms</h2>
                </div>
                <div class="flex flex-wrap gap-4">
                    <label class="text-xs font-mono text-eg-muted">
                        Number of clients
                        <input type="number" min="1" max="30000" x-model.number="cmpClients" class="mt-1 block w-32 px-3 py-2 rounded-[8px] border border-eg-border text-eg-navy font-semibold">
                    </label>
                    <label class="text-xs font-mono text-eg-muted">
                        People in your team
                        <input type="number" min="1" max="200" x-model.number="cmpTeam" class="mt-1 block w-32 px-3 py-2 rounded-[8px] border border-eg-border text-eg-navy font-semibold">
                    </label>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="border-b border-eg-border font-mono text-xs uppercase text-eg-muted">
                            <th class="py-3 pr-4">Platform</th>
                            <th class="py-3 px-4">Pricing Basis</th>
                            <th class="py-3 pl-4 text-right">Estimated Monthly Cost</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-eg-border">
                        <tr class="bg-eg-tint font-semibold text-eg-navy">
                            <td class="py-4 pr-4">Businevo (All features)</td>
                            <td class="py-4 px-4 font-normal text-eg-muted">Per client, unlimited users</td>
                            <td class="py-4 pl-4 text-right font-mono text-eg-g7" x-text="formatPrice(calcBasePrice(cmpClients)) + ' +VAT'"></td>
                        </tr>
                        <tr>
                            <td class="py-3.5 pr-4 font-medium text-eg-navy">Senta</td>
                            <td class="py-3.5 px-4 text-eg-muted">&pound;29 per user/mo</td>
                            <td class="py-3.5 pl-4 text-right font-mono">&pound;<span x-text="(29 * cmpTeam).toLocaleString()"></span>/mo</td>
                        </tr>
                        <tr>
                            <td class="py-3.5 pr-4 font-medium text-eg-navy">Karbon</td>
                            <td class="py-3.5 px-4 text-eg-muted">&pound;44 per user/mo</td>
                            <td class="py-3.5 pl-4 text-right font-mono">&pound;<span x-text="(44 * cmpTeam).toLocaleString()"></span>/mo</td>
                        </tr>
                        <tr>
                            <td class="py-3.5 pr-4 font-medium text-eg-navy">Socket</td>
                            <td class="py-3.5 px-4 text-eg-muted">Client tiers (Pro + Engage)</td>
                            <td class="py-3.5 pl-4 text-right font-mono" x-text="'£' + socketPrice(cmpClients) + '/mo'"></td>
                        </tr>
                        <tr>
                            <td class="py-3.5 pr-4 font-medium text-eg-navy">GoProposal</td>
                            <td class="py-3.5 px-4 text-eg-muted">~10% monthly proposals + &pound;40/extra user</td>
                            <td class="py-3.5 pl-4 text-right font-mono" x-text="'£' + goProposalPrice(cmpClients, cmpTeam) + '/mo'"></td>
                        </tr>
                        <tr>
                            <td class="py-3.5 pr-4 font-medium text-eg-navy">BrightManager + BrightPropose</td>
                            <td class="py-3.5 px-4 text-eg-muted">&pound;42/user + proposal tier</td>
                            <td class="py-3.5 pl-4 text-right font-mono" x-text="'£' + brightPrice(cmpClients, cmpTeam) + '/mo'"></td>
                        </tr>
                        <tr>
                            <td class="py-3.5 pr-4 font-medium text-eg-navy">Pixie</td>
                            <td class="py-3.5 px-4 text-eg-muted">Client bands (up to 800)</td>
                            <td class="py-3.5 pl-4 text-right font-mono" x-text="pixiePrice(cmpClients)"></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<script>
function businevoPricing() {
    return {
        clients: 250,
        slider: 6,
        xero: false,
        cmpClients: 50,
        cmpTeam: 3,

        sliderToClients(sv) {
            if (sv <= 0) return 5;
            if (sv === 1) return 25;
            if (sv === 2) return 50;
            if (sv === 3) return 100;
            if (sv <= 9) return 100 + (sv - 3) * 50;
            if (sv <= 15) return 400 + (sv - 9) * 100;
            if (sv <= 131) return 1000 + (sv - 15) * 250;
            return 30001;
        },

        clientsToSlider(c) {
            if (c <= 5) return 0;
            if (c <= 25) return 1;
            if (c <= 50) return 2;
            if (c <= 100) return 3;
            if (c <= 400) return 3 + Math.ceil((c - 100) / 50);
            if (c <= 1000) return 9 + Math.ceil((c - 400) / 100);
            if (c <= 30000) return 15 + Math.ceil((c - 1000) / 250);
            return 132;
        },

        syncClientsFromSlider() {
            this.clients = this.sliderToClients(this.slider);
        },

        syncSliderFromClients() {
            const c = Math.max(1, Number(this.clients) || 1);
            this.slider = this.clientsToSlider(c);
        },

        calcBasePrice(c) {
            if (c > 30000) return null;
            if (c <= 5) return 9;
            if (c <= 25) return 25;
            if (c <= 50) return 35;
            if (c <= 100) return 59;
            if (c <= 400) return 59 + Math.ceil((c - 100) / 50) * 10;
            if (c <= 1000) return 149 + (Math.ceil((c - 400) / 100) - 1) * 20;
            if (c <= 2500) return 309 + (Math.ceil((c - 1000) / 250) - 1) * 45;
            const steps = Math.ceil(c / 250);
            const bandUpper = steps * 250;
            return Math.round(34 + 0.2 * bandUpper + (steps % 2 === 1 ? 5 : 0));
        },

        teamLabel() {
            if (this.clients <= 1500) return 'For small teams';
            if (this.clients <= 6000) return 'For medium-sized teams';
            if (this.clients <= 15000) return 'For large teams';
            if (this.clients <= 30000) return 'For very large teams';
            return 'For enterprise';
        },

        priceLabel() {
            if (this.clients > 30000) return 'Over 30,000 clients? Contact us';
            const total = this.calcBasePrice(this.clients) + (this.xero ? 4 : 0);
            return `£${total.toLocaleString()} +VAT a month`;
        },

        formatPrice(p) {
            return p === null ? 'Contact us' : `£${p.toLocaleString()}/mo`;
        },

        socketPrice(c) {
            if (c <= 20) return 52;
            if (c <= 100) return 110;
            if (c <= 500) return 220;
            return 600;
        },

        goProposalPrice(c, t) {
            if (c <= 54) return 70 + 40 * Math.max(0, t - 1);
            if (c <= 104) return 100 + 40 * Math.max(0, t - 1);
            if (c <= 504) return 140 + 40 * Math.max(0, t - 2);
            return 225 + 40 * Math.max(0, t - 10);
        },

        brightPrice(c, t) {
            const prop = c <= 54 ? 50 : (c <= 204 ? 100 : 150);
            return 42 * t + prop;
        },

        pixiePrice(c) {
            if (c <= 250) return '£100/mo';
            if (c <= 500) return '£150/mo';
            if (c <= 800) return '£250/mo';
            return 'POA';
        }
    }
}
</script>
@endsection
