@extends('layouts.portal')

@section('content')
<div class="bg-white rounded-[12px] border border-[#E2E8F0] overflow-x-auto shadow-sm text-xs">
    <div class="p-5 border-b border-[#E2E8F0]">
        <h1 class="text-base font-bold text-[#172B4D]">Invoices &amp; Billing History</h1>
    </div>
    <table class="w-full text-left">
        <thead class="bg-[#F7F9FC] border-b border-[#E2E8F0] text-[#64748B] font-semibold uppercase text-[11px]">
            <tr>
                <th class="p-3.5">Invoice #</th>
                <th class="p-3.5">Issue Date</th>
                <th class="p-3.5">Due Date</th>
                <th class="p-3.5">Method</th>
                <th class="p-3.5">Total</th>
                <th class="p-3.5">Status</th>
                <th class="p-3.5 text-right">PDF</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-[#E2E8F0]">
            @forelse($invoices as $inv)
                <tr>
                    <td class="p-3.5 font-mono font-semibold text-[#172B4D]">{{ $inv->invoice_number }}</td>
                    <td class="p-3.5">{{ $inv->issue_date?->format('d M Y') }}</td>
                    <td class="p-3.5">{{ $inv->due_date?->format('d M Y') }}</td>
                    <td class="p-3.5">{{ $inv->payment_method ?: 'Bank Transfer' }}</td>
                    <td class="p-3.5 font-mono font-bold text-[#172B4D]">&pound;{{ number_format((float) $inv->total, 2) }}</td>
                    <td class="p-3.5">
                        <span class="px-2 py-0.5 rounded-full font-mono text-[10px] {{ $inv->status === 'paid' ? 'bg-[#0F8B8D]/10 text-[#0F8B8D]' : 'bg-amber-50 text-amber-800' }}">{{ strtoupper($inv->status) }}</span>
                    </td>
                    <td class="p-3.5 text-right">
                        <a href="{{ route('portal.invoices.pdf', $inv) }}" target="_blank" class="px-2.5 py-1 rounded-[6px] border border-[#E2E8F0] hover:border-[#0F8B8D] text-[#172B4D] font-semibold">
                            <i class="fa-regular fa-file-pdf text-red-600 mr-1"></i>Download PDF
                        </a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="p-6 text-center text-[#64748B]">No invoices issued yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
