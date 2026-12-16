@extends('layouts.app')

@section('page_header_left')
    <div class="flex items-center gap-2 text-[15px]">
        <a href="{{ route('app.clients.index') }}" class="text-[#526568] hover:text-[#0F766E]"><i class="fa-solid fa-arrow-left"></i></a>
        <span class="font-semibold text-[#163A3A]">Bulk Client Onboarding (CSV Import)</span>
    </div>
@endsection

@section('content')
<div class="max-w-3xl mx-auto space-y-5 text-xs">
    <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-base font-bold text-[#163A3A]">Import Clients from CSV / Spreadsheet</h1>
                <p class="text-[#526568] mt-0.5">Upload a UTF-8 CSV file exported from Excel or Google Sheets (max 2 MB). Duplicate company numbers or emails are automatically skipped.</p>
            </div>
            <a href="{{ route('app.clients.import.template') }}" class="px-3.5 py-2 rounded-[8px] border border-[#0F766E] text-[#0F766E] hover:bg-[#CCFBF1]/40 font-semibold inline-flex items-center gap-1.5">
                <i class="fa-solid fa-download"></i> Download CSV Template
            </a>
        </div>

        <form method="POST" action="{{ route('app.clients.import.store') }}" enctype="multipart/form-data" class="space-y-4 pt-2 border-t border-[#E2E8F0]">
            @csrf
            <div>
                <label class="block font-semibold text-[#163A3A] mb-1.5">Select CSV File *</label>
                <input type="file" name="csv_file" accept=".csv,text/csv" required class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0] bg-[#F4F8F8]">
            </div>

            <label class="inline-flex items-center gap-2 text-[#163A3A] font-medium cursor-pointer">
                <input type="checkbox" name="send_portal_invites" value="1" class="rounded border-[#E2E8F0] text-[#0F766E]">
                <span>Automatically provision Client Portal login &amp; send welcome email to imported clients</span>
            </label>

            <div class="flex items-center gap-3">
                <button type="submit" class="px-5 py-2.5 rounded-[8px] btn-teal-primary font-semibold inline-flex items-center gap-2">
                    <i class="fa-solid fa-file-import"></i> Start Bulk Import
                </button>
                <a href="{{ route('app.clients.index') }}" class="px-4 py-2.5 rounded-[8px] border border-[#E2E8F0] text-[#526568] font-medium">Cancel</a>
            </div>
        </form>
    </div>

    @if(session('import_skipped') && count(session('import_skipped')) > 0)
        <div class="bg-amber-50 rounded-[12px] border border-amber-200 p-5 space-y-2">
            <h2 class="font-bold text-amber-900">Skipped Rows ({{ count(session('import_skipped')) }})</h2>
            <ul class="list-disc pl-5 space-y-1 text-amber-800">
                @foreach(session('import_skipped') as $msg)
                    <li>{{ $msg }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-5 shadow-sm space-y-2">
        <h2 class="font-bold text-[#163A3A]">Supported CSV Columns</h2>
        <p class="text-[#526568] font-appMono text-[11px]">company_name*, business_type, company_number, contact_name*, contact_email, contact_phone, status, address, postal_code, utr, vat_number</p>
    </div>
</div>
@endsection
