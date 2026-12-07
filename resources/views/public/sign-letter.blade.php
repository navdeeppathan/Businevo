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
                <span class="px-3 py-1 rounded-full text-xs font-appMono font-semibold {{ $letter->status === 'signed' ? 'bg-[#CCFBF1] text-[#0F766E]' : 'bg-amber-100 text-amber-800' }}">
                    {{ strtoupper($letter->status) }}
                </span>
            </div>

            @if(session('status'))
                <div class="p-4 rounded-[10px] bg-[#CCFBF1]/50 border border-[#14B8A6] text-[#073B3A] text-sm font-medium">{{ session('status') }}</div>
            @endif

            <div class="prose prose-sm max-w-none text-[#526568]">
                {!! $letter->body_html !!}
            </div>

            @if($letter->status === 'signed')
                <div class="p-5 rounded-[12px] bg-[#CCFBF1]/45 border border-[#14B8A6] space-y-1 text-sm">
                    <div class="font-bold text-[#163A3A]"><i class="fa-solid fa-circle-check text-[#0F766E] mr-1"></i> Electronically Signed &amp; Verified</div>
                    <div class="text-[#163A3A]">Signed by: <strong>{{ $letter->signed_by }}</strong></div>
                    <div class="text-xs font-appMono text-[#0F766E]">Timestamp: {{ $letter->signed_at?->format('d M Y H:i:s T') }} &middot; IP: {{ $letter->signed_ip }}</div>
                </div>
            @else
                <form method="POST" action="{{ route('public.sign.submit', $letter->signing_token) }}" class="pt-6 border-t border-[#E2E8F0] space-y-4">
                    @csrf
                    <h2 class="text-lg font-semibold text-[#163A3A]">Electronic Signature</h2>
                    <div>
                        <label class="block text-xs font-semibold text-[#163A3A] mb-1">Full Name of Signatory</label>
                        <input type="text" name="signed_by" required placeholder="Type your full name to sign" class="w-full px-3.5 py-2.5 rounded-[8px] border border-[#E2E8F0] text-sm">
                    </div>
                    <label class="flex items-center gap-2.5 text-sm text-[#526568]">
                        <input type="checkbox" name="agree_terms" value="1" required class="w-4 h-4">
                        <span>I agree to the terms of this engagement and confirm my electronic signature is legally binding.</span>
                    </label>
                    <button type="submit" class="px-6 py-3 rounded-[8px] btn-teal-primary font-semibold text-sm">
                        <i class="fa-solid fa-signature mr-1"></i> Sign &amp; Complete Document
                    </button>
                </form>
            @endif
        </div>
    </div>
</body>
</html>
