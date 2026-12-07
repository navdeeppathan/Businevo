<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Client Portal — {{ $client->company_name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F4F8F8] font-app text-[#526568] py-10 px-4">
    <div class="max-w-4xl mx-auto space-y-6">
        <div class="bg-[#073B3A] text-white rounded-[20px] p-6 flex flex-wrap items-center justify-between gap-4 shadow-md">
            <div>
                <div class="text-xs font-appMono text-[#14B8A6] uppercase">{{ $practice->practice_name }} &middot; Client Portal</div>
                <h1 class="text-2xl font-bold mt-1 text-white">{{ $client->company_name }}</h1>
                <div class="text-xs text-[#CCFBF1]/80 mt-1">Contact: {{ $client->contact_name }} &middot; QR Mobile Paired</div>
            </div>
            <span class="px-3 py-1 rounded-full bg-white/10 font-appMono text-xs text-[#CCFBF1]">Biometric &amp; Encrypted</span>
        </div>

        <div class="grid md:grid-cols-2 gap-6">
            <div class="teal-card p-6 space-y-3">
                <h2 class="font-semibold text-[#163A3A]">Documents &amp; E-Signatures</h2>
                @forelse($client->engagementLetters as $letter)
                    <div class="p-3 rounded-[10px] border border-[#E2E8F0] flex items-center justify-between">
                        <div>
                            <div class="font-medium text-sm text-[#163A3A]">{{ $letter->title }}</div>
                            <div class="text-xs text-[#94A3A8] font-appMono">{{ $letter->reference }} &middot; {{ strtoupper($letter->status) }}</div>
                        </div>
                        <a href="{{ route('public.sign.show', $letter->signing_token) }}" class="px-3 py-1.5 rounded btn-teal-primary text-xs font-semibold">
                            {{ $letter->status === 'signed' ? 'View' : 'Sign' }}
                        </a>
                    </div>
                @empty
                    <p class="text-xs text-[#94A3A8]">No letters awaiting review.</p>
                @endforelse
            </div>

            <div class="teal-card p-6 space-y-3">
                <h2 class="font-semibold text-[#163A3A]">Shared Files &amp; Forms</h2>
                @foreach($client->portalDocuments as $doc)
                    <div class="p-3 rounded-[10px] bg-[#F4F8F8] border border-[#E2E8F0] flex justify-between items-center text-sm">
                        <span class="text-[#163A3A]">{{ $doc->title }}</span>
                        <a href="{{ asset('storage/' . $doc->file_path) }}" target="_blank" class="text-xs font-semibold text-[#0F766E] hover:underline">Download</a>
                    </div>
                @endforeach
                @foreach($forms as $f)
                    <a href="{{ route('public.form.show', $f->slug) }}" class="block p-3 rounded-[10px] border border-[#E2E8F0] hover:bg-[#CCFBF1]/30 text-sm font-medium text-[#163A3A] transition">
                        Fill Form: {{ $f->title }} &rarr;
                    </a>
                @endforeach
            </div>
        </div>
    </div>
</body>
</html>
