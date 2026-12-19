<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $letter->title }} | E-Signature</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F4F8F8] font-app text-[#526568] py-10 px-4">
    <div class="max-w-3xl mx-auto space-y-6">
        <div class="bg-white rounded-[20px] border border-[#E2E8F0] shadow-lg p-8 space-y-6">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-[#E2E8F0] pb-5">
                <div>
                    <div class="text-xs font-appMono uppercase text-[#0F766E] font-semibold">{{ $practice->practice_name }}</div>
                    <h1 class="text-2xl font-bold text-[#163A3A] mt-1">{{ $letter->title }}</h1>
                    <div class="text-xs text-[#94A3A8] font-appMono mt-1">Ref: {{ $letter->reference }} &middot; Client: {{ $letter->client->company_name }}</div>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('public.sign.pdf', $letter->signing_token) }}" target="_blank" class="px-3 py-1 rounded-[8px] border border-[#E2E8F0] hover:border-[#0F766E] text-[#163A3A] text-xs font-semibold">
                        <i class="fa-regular fa-file-pdf text-red-600 mr-1"></i>Download PDF
                    </a>
                    <span class="px-3 py-1 rounded-full text-xs font-appMono font-semibold {{ $letter->status === 'signed' ? 'bg-[#CCFBF1] text-[#0F766E]' : 'bg-amber-100 text-amber-800' }}">
                        {{ strtoupper($letter->status) }}
                    </span>
                </div>
            </div>

            @if(session('status'))
                <div class="p-4 rounded-[10px] bg-[#CCFBF1]/50 border border-[#14B8A6] text-[#073B3A] text-sm font-medium">{{ session('status') }}</div>
            @endif
            @if($errors->any())
                <div class="p-4 rounded-[10px] bg-red-50 border border-red-200 text-red-700 text-xs">
                    <ul class="list-disc pl-4 space-y-0.5">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
                </div>
            @endif

            <div class="prose prose-sm max-w-none text-[#526568]">
                {!! $letter->body_html !!}
            </div>

            @if($letter->status === 'signed')
                <div class="p-5 rounded-[12px] bg-[#CCFBF1]/45 border border-[#14B8A6] space-y-1 text-sm">
                    <div class="font-bold text-[#163A3A]"><i class="fa-solid fa-circle-check text-[#0F766E] mr-1"></i> Electronically Signed &amp; Verified</div>
                    <div class="text-[#163A3A]">Signed by: <strong>{{ $letter->signed_by }}</strong> ({{ ucfirst($letter->signature_type ?? 'typed') }})</div>
                    <div class="text-xs font-appMono text-[#0F766E]">Timestamp: {{ $letter->signed_at?->format('d M Y H:i:s T') }} &middot; IP: {{ $letter->signed_ip }}</div>
                </div>
            @else
                <div class="pt-4">
                    <h2 class="text-lg font-semibold text-[#163A3A] mb-2">Electronic Signature</h2>
                    <x-e-sign-pad :action="route('public.sign.submit', $letter->signing_token)" :default-name="$letter->client?->contact_name ?? ''" submit-label="Sign & Complete Document" button-class="px-6 py-2.5 rounded-[8px] btn-teal-primary font-semibold text-sm" />
                </div>
            @endif
        </div>
    </div>
</body>
</html>
