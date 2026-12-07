@extends('layouts.marketing')

@section('title', 'Free 28-Day Trial | Businevo')

@section('content')
<section class="bg-gradient-to-b from-white to-eg-tint py-20">
    <div class="max-w-xl mx-auto px-6">
        <div class="bg-white rounded-[24px] border border-eg-border shadow-eg-xl p-8 sm:p-10 text-center space-y-6">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-eg-tint text-eg-g7 font-mono text-xs font-semibold">
                28-Day Full Access Trial
            </div>

            <h1 class="text-eg-navy text-3xl sm:text-4xl font-medium">Sign up for a 28-day free trial</h1>
            <p class="text-eg-muted text-base">Signing up takes less than 2 minutes and activates everything inside this unified website.</p>

            <ul class="text-left max-w-xs mx-auto space-y-2.5 text-sm text-eg-navy font-medium">
                <li class="flex items-center gap-2.5"><i class="fa-solid fa-check text-eg-g6"></i> No credit card required</li>
                <li class="flex items-center gap-2.5"><i class="fa-solid fa-check text-eg-g6"></i> Cancel any time</li>
                <li class="flex items-center gap-2.5"><i class="fa-solid fa-check text-eg-g6"></i> Unlimited users included</li>
            </ul>

            <a href="{{ route('register') }}" class="btn-eg btn-eg-primary w-full text-center shadow-eg-md inline-flex items-center justify-center gap-2">
                <span>Get Started</span>
                <i class="fa-solid fa-arrow-right text-xs"></i>
            </a>

            <div class="pt-4 border-t border-eg-border text-xs text-eg-muted font-mono">
                Your data is safe with us. UK-hosted &amp; Cyber Essentials certified.
            </div>
        </div>
    </div>
</section>
@endsection
