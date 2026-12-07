@extends('layouts.app')

@section('page_title', 'AML Compliance & Risk Assessments')

@section('content')
<div class="space-y-6">
    <div class="bg-[#073B3A] text-white rounded-[12px] p-6 flex flex-wrap items-center justify-between gap-4 shadow-sm">
        <div>
            <div class="text-xs font-appMono text-[#14B8A6] uppercase">AML Credit Balance</div>
            <div class="text-3xl font-bold mt-1">{{ $practice->aml_credits }} credits remaining</div>
            <div class="text-xs text-[#CCFBF1]/80 mt-1">Risk assessments &amp; Companies House monitoring: Free &middot; ID check: 4 credits (&pound;2) &middot; Biometric: 9 credits (&pound;4.50)</div>
        </div>
        <form method="POST" action="{{ route('app.aml.credits') }}" class="flex items-center gap-2">
            @csrf
            <select name="credits" class="px-3 py-2 rounded-[8px] text-xs text-[#163A3A] bg-white border border-[#E2E8F0]">
                <option value="20">+20 credits (&pound;10)</option>
                <option value="50">+50 credits (&pound;22)</option>
                <option value="100">+100 credits (&pound;40)</option>
            </select>
            <button type="submit" class="px-4 py-2 rounded-[8px] bg-[#0F766E] hover:bg-[#0D9488] text-white text-xs font-semibold transition-colors">Top Up</button>
        </form>
    </div>

    <div class="grid lg:grid-cols-12 gap-6">
        <div class="lg:col-span-5 bg-white rounded-[12px] border border-[#E2E8F0] p-6 space-y-4 shadow-sm">
            <h2 class="font-semibold text-[#163A3A]">Run AML Check or Risk Assessment</h2>
            <form method="POST" action="{{ route('app.aml.store') }}" class="space-y-3 text-xs">
                @csrf
                <select name="client_id" required class="w-full px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                    @foreach($clients as $c)<option value="{{ $c->id }}">{{ $c->company_name }}</option>@endforeach
                </select>
                <select name="check_type" required class="w-full px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                    @foreach($checkTypes as $key => $meta)
                        <option value="{{ $key }}">{{ $meta['label'] }} ({{ $meta['credits'] }} cr)</option>
                    @endforeach
                </select>
                <input type="text" name="subject_name" required placeholder="Director / PSC / Entity Name" class="w-full px-3 py-2 rounded border border-[#E2E8F0]">
                <select name="risk_score" class="w-full px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                    <option value="low">Low Risk</option>
                    <option value="medium">Medium Risk</option>
                    <option value="high">High Risk (Enhanced Due Diligence)</option>
                </select>
                <button type="submit" class="w-full py-2.5 rounded-[8px] bg-[#0F766E] hover:bg-[#0D9488] text-white font-semibold transition-colors">Run AML Check</button>
            </form>
        </div>

        <div class="lg:col-span-7 bg-white rounded-[12px] border border-[#E2E8F0] overflow-x-auto shadow-sm">
            <table class="w-full text-left text-xs">
                <thead class="bg-[#F4F8F8] border-b border-[#E2E8F0] font-appMono text-[#526568] uppercase">
                    <tr>
                        <th class="p-3.5">Subject &amp; Client</th>
                        <th class="p-3.5">Check Type</th>
                        <th class="p-3.5">Credits</th>
                        <th class="p-3.5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    @foreach($checks as $chk)
                        <tr class="hover:bg-[#F4F8F8]/60 transition-colors">
                            <td class="p-3.5">
                                <div class="font-semibold text-[#163A3A]">{{ $chk->subject_name }}</div>
                                <div class="text-[#526568]">{{ $chk->client->company_name }}</div>
                            </td>
                            <td class="p-3.5 text-[#526568]">{{ $checkTypes[$chk->check_type]['label'] ?? $chk->check_type }}</td>
                            <td class="p-3.5 font-appMono text-[#526568]">{{ $chk->credits_used }} cr</td>
                            <td class="p-3.5">
                                <span class="px-2 py-0.5 rounded-full font-appMono {{ $chk->status === 'passed' ? 'bg-[#CCFBF1] text-[#0F766E]' : 'bg-amber-50 text-amber-700' }}">
                                    {{ strtoupper($chk->status) }} ({{ $chk->risk_score }})
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
