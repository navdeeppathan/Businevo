@extends('layouts.marketing')

@section('title', 'Free Practice Tools | Businevo')

@section('content')
<section class="bg-gradient-to-b from-white to-eg-tint py-16">
    <div class="max-w-[1160px] mx-auto px-6">
        <div class="max-w-2xl mb-12 space-y-3">
            <div class="eyebrow">Free browser-side utilities</div>
            <h1 class="text-eg-navy text-4xl sm:text-5xl font-medium">Free tools for accountants &amp; bookkeepers</h1>
            <p class="text-eg-muted">No sign-up required. Everything runs instantly in your browser with calendar, CSV, and printable exports.</p>
        </div>

        <div class="grid md:grid-cols-3 gap-6">
            <a href="{{ route('tools.deadlines') }}" class="bg-white rounded-[16px] p-6 border border-eg-border shadow-eg-sm hover:shadow-eg-md transition block">
                <span class="eyebrow">Companies House &amp; HMRC</span>
                <h2 class="text-xl font-semibold text-eg-navy mt-2">Company Filing Deadlines Calculator</h2>
                <p class="text-sm text-eg-muted mt-2">Calculate statutory accounts, CT payment, CT600, and confirmation statement dates — with `.ics` calendar export.</p>
                <span class="inline-block mt-4 font-mono text-xs text-eg-g7 font-semibold">Open calculator &rarr;</span>
            </a>

            <a href="{{ route('tools.mtd') }}" class="bg-white rounded-[16px] p-6 border border-eg-border shadow-eg-sm hover:shadow-eg-md transition block">
                <span class="eyebrow">MTD ITSA</span>
                <h2 class="text-xl font-semibold text-eg-navy mt-2">MTD for Income Tax Checker</h2>
                <p class="text-sm text-eg-muted mt-2">Check one client or bulk paste an entire list across £50k, £30k, and £20k thresholds with CSV export.</p>
                <span class="inline-block mt-4 font-mono text-xs text-eg-g7 font-semibold">Open checker &rarr;</span>
            </a>

            <a href="{{ route('tools.loe') }}" class="bg-white rounded-[16px] p-6 border border-eg-border shadow-eg-sm hover:shadow-eg-md transition block">
                <span class="eyebrow">Proposals &amp; LoEs</span>
                <h2 class="text-xl font-semibold text-eg-navy mt-2">Engagement Letter Builder</h2>
                <p class="text-sm text-eg-muted mt-2">4-step sample fee calculator and live Letter of Engagement preview with simulated e-signature.</p>
                <span class="inline-block mt-4 font-mono text-xs text-eg-g7 font-semibold">Open builder &rarr;</span>
            </a>
        </div>
    </div>
</section>
@endsection
