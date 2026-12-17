@extends('layouts.app')

@section('page_title', 'Invoicing & Fee Collection')

@section('content')
<div class="space-y-6">
    <div class="grid sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-5 shadow-sm">
            <div class="text-xs font-appMono text-[#94A3A8]">COLLECTED</div>
            <div class="text-2xl font-bold text-[#0F766E] mt-1">&pound;{{ number_format($totals['paid'], 2) }}</div>
        </div>
        <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-5 shadow-sm">
            <div class="text-xs font-appMono text-[#94A3A8]">OUTSTANDING</div>
            <div class="text-2xl font-bold text-amber-600 mt-1">&pound;{{ number_format($totals['outstanding'], 2) }}</div>
        </div>
        <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-5 shadow-sm">
            <div class="text-xs font-appMono text-[#94A3A8]">DRAFT</div>
            <div class="text-2xl font-bold text-[#526568] mt-1">&pound;{{ number_format($totals['draft'], 2) }}</div>
        </div>
    </div>

    <div class="grid lg:grid-cols-12 gap-6">
        <div class="lg:col-span-4 bg-white rounded-[12px] border border-[#E2E8F0] p-6 space-y-4 shadow-sm">
            <h2 class="font-semibold text-[#163A3A]">Create Invoice</h2>
            <form method="POST" action="{{ route('app.invoicing.store') }}" class="space-y-3 text-xs">
                @csrf
                <select name="client_id" required class="w-full px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                    @foreach($clients as $c)<option value="{{ $c->id }}">{{ $c->company_name }}</option>@endforeach
                </select>
                <input type="text" name="description" required value="Monthly Accountancy Fee" class="w-full px-3 py-2 rounded border border-[#E2E8F0]">
                <input type="number" step="0.01" name="subtotal" required value="220" class="w-full px-3 py-2 rounded border border-[#E2E8F0]">
                <select name="payment_method" class="w-full px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                    <option>Adfin Direct Debit</option>
                    <option>Crezco Open Banking</option>
                    <option>Bank Transfer</option>
                </select>
                <input type="number" name="due_days" value="14" class="w-full px-3 py-2 rounded border border-[#E2E8F0]">
                <label class="flex items-center gap-2 text-[#526568]"><input type="checkbox" name="include_vat" value="1" checked class="accent-[#0F766E]"> Add 20% VAT</label>
                <button type="submit" class="w-full py-2.5 rounded-[8px] bg-[#0F766E] hover:bg-[#0D9488] text-white font-semibold transition-colors">Issue Invoice</button>
            </form>

            @if(isset($unbilledClients) && $unbilledClients->count() > 0)
                <div class="pt-4 border-t border-[#E2E8F0] space-y-2.5">
                    <h3 class="font-semibold text-[#163A3A] text-xs">Bill Unbilled Time Logs (T&amp;M)</h3>
                    <form method="POST" action="{{ route('app.invoicing.from-time-logs') }}" class="space-y-2 text-xs">
                        @csrf
                        <select name="client_id" required class="w-full px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                            @foreach($unbilledClients as $uc)
                                @php $unbilledAmt = $uc->timeLogs->sum(fn($t) => ($t->duration_minutes / 60) * $t->hourly_rate); @endphp
                                <option value="{{ $uc->id }}">{{ $uc->company_name }} ({{ $uc->timeLogs->count() }} logs · &pound;{{ number_format($unbilledAmt, 2) }})</option>
                            @endforeach
                        </select>
                        <label class="flex items-center gap-2 text-[#526568]"><input type="checkbox" name="include_vat" value="1" checked class="accent-[#0F766E]"> Add 20% VAT</label>
                        <button type="submit" class="w-full py-2 rounded-[8px] bg-[#172B4D] hover:bg-[#0F766E] text-white font-semibold transition-colors">Convert Time Logs to Invoice</button>
                    </form>
                </div>
            @endif
        </div>

        <div class="lg:col-span-8 bg-white rounded-[12px] border border-[#E2E8F0] overflow-x-auto shadow-sm">
            <table class="w-full text-left text-xs">
                <thead class="bg-[#F4F8F8] border-b border-[#E2E8F0] font-appMono text-[#526568] uppercase">
                    <tr>
                        <th class="p-3.5">Invoice</th>
                        <th class="p-3.5">Client</th>
                        <th class="p-3.5">Method</th>
                        <th class="p-3.5">Total</th>
                        <th class="p-3.5">Status</th>
                        <th class="p-3.5 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    @foreach($invoices as $inv)
                        <tr class="hover:bg-[#F4F8F8]/60 transition-colors">
                            <td class="p-3.5 font-appMono font-semibold text-[#163A3A]">{{ $inv->invoice_number }}</td>
                            <td class="p-3.5 font-medium text-[#163A3A]">{{ $inv->client->company_name }}</td>
                            <td class="p-3.5 text-[#526568]">{{ $inv->payment_method }}</td>
                            <td class="p-3.5 font-appMono font-semibold text-[#163A3A]">&pound;{{ number_format($inv->total, 2) }}</td>
                            <td class="p-3.5"><span class="px-2 py-0.5 rounded-full font-appMono {{ $inv->status === 'paid' ? 'bg-[#CCFBF1] text-[#0F766E]' : 'bg-amber-50 text-amber-700' }}">{{ strtoupper($inv->status) }}</span></td>
                            <td class="p-3.5 text-right">
                                <div class="inline-flex items-center gap-1.5 justify-end">
                                    <a href="{{ route('app.invoicing.pdf', $inv) }}" target="_blank" class="px-2.5 py-1 rounded-[6px] border border-[#E2E8F0] hover:border-[#0F766E] text-[#163A3A] font-semibold transition-colors">
                                        <i class="fa-regular fa-file-pdf text-red-600 mr-1"></i>PDF
                                    </a>
                                    @if($inv->status !== 'paid')
                                        <form method="POST" action="{{ route('app.invoicing.paid', $inv) }}">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded-[6px] bg-[#0F766E] hover:bg-[#0D9488] text-white font-semibold transition-colors">Mark Paid</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
