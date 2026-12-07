@extends('layouts.app')

@section('page_title', 'Client Portal, Mobile QR & Forms')

@section('content')
<div class="grid lg:grid-cols-12 gap-6">
    <div class="lg:col-span-5 space-y-6">
        <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 space-y-3 shadow-sm">
            <h2 class="font-semibold text-[#163A3A]">Publish Document to Client Portal</h2>
            <form method="POST" action="{{ route('app.portal.upload') }}" enctype="multipart/form-data" class="space-y-3 text-xs">
                @csrf
                <select name="client_id" required class="w-full px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                    @foreach($clients as $c)<option value="{{ $c->id }}">{{ $c->company_name }}</option>@endforeach
                </select>
                <input type="text" name="title" required placeholder="Document Title (e.g. 2026 Accounts)" class="w-full px-3 py-2 rounded border border-[#E2E8F0]">
                <input type="file" name="file" required class="w-full text-xs text-[#526568]">
                <label class="flex items-center gap-2 text-[#526568]"><input type="checkbox" name="requires_signature" value="1" class="accent-[#0F766E]"> Requires client e-signature</label>
                <button type="submit" class="w-full py-2.5 rounded-[8px] bg-[#0F766E] hover:bg-[#0D9488] text-white font-semibold transition-colors">Upload to Portal</button>
            </form>
        </div>

        <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 space-y-3 shadow-sm">
            <h2 class="font-semibold text-[#163A3A]">Create Custom Client Form</h2>
            <form method="POST" action="{{ route('app.portal.forms.store') }}" class="space-y-3 text-xs">
                @csrf
                <input type="text" name="title" required placeholder="Form Title" class="w-full px-3 py-2 rounded border border-[#E2E8F0]">
                <textarea name="field_labels" rows="3" required placeholder="Field labels (1 per line)" class="w-full px-3 py-2 rounded border border-[#E2E8F0]"></textarea>
                <button type="submit" class="w-full py-2 rounded-[8px] bg-[#073B3A] hover:bg-[#0F766E] text-white font-semibold transition-colors">Create Form</button>
            </form>
        </div>
    </div>

    <div class="lg:col-span-7 space-y-6">
        <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 space-y-3 shadow-sm">
            <h2 class="font-semibold text-[#163A3A]">Client Portal &amp; QR Mobile App Links</h2>
            <div class="divide-y divide-[#E2E8F0] text-xs">
                @foreach($clients as $c)
                    <div class="py-3 flex items-center justify-between gap-2">
                        <div>
                            <div class="font-semibold text-[#163A3A]">{{ $c->company_name }}</div>
                            <div class="font-appMono text-[#94A3A8]">QR Token: {{ substr($c->portal_qr_token, 0, 12) }}...</div>
                        </div>
                        <a href="{{ route('public.portal.qr', $c->portal_qr_token) }}" target="_blank" class="px-3 py-1.5 rounded-[8px] bg-[#0F766E] hover:bg-[#0D9488] text-white font-semibold transition-colors">Open Client Portal</a>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 space-y-3 shadow-sm">
            <h2 class="font-semibold text-[#163A3A]">Active Forms</h2>
            @foreach($forms as $f)
                <div class="p-3 rounded border border-[#E2E8F0] flex items-center justify-between text-xs">
                    <div>
                        <div class="font-semibold text-[#163A3A]">{{ $f->title }}</div>
                        <div class="text-[#526568]">{{ $f->submissions_count }} submissions</div>
                    </div>
                    <a href="{{ route('public.form.show', $f->slug) }}" target="_blank" class="font-semibold text-[#0F766E] hover:text-[#0D9488] inline-flex items-center gap-1">
                        <span>Open Form Link</span>
                        <i class="fa-solid fa-arrow-right text-[10px]"></i>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
