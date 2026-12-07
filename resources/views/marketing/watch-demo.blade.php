@extends('layouts.marketing')

@section('title', 'Watch the Demo | Businevo')

@section('content')
<section class="bg-gradient-to-b from-white to-eg-tint py-16">
    <div class="max-w-5xl mx-auto px-6 space-y-8 text-center">
        <div class="space-y-3">
            <div class="eyebrow">Product Walkthrough</div>
            <h1 class="text-eg-navy text-4xl sm:text-5xl font-medium">See Businevo in action</h1>
            <p class="text-eg-muted max-w-2xl mx-auto">Walk through onboarding, digital signing, value pricing, client portal, AML compliance, and Kanban task management.</p>
        </div>

        <div class="bg-eg-navy rounded-[24px] p-4 shadow-eg-xl">
            <div class="aspect-video rounded-[16px] overflow-hidden bg-black">
                <iframe class="w-full h-full" src="https://www.youtube.com/embed/jG3Wj9GZrQI" title="Businevo Product Demo" frameborder="0" allowfullscreen></iframe>
            </div>
        </div>

        <div class="flex flex-wrap justify-center gap-4">
            <a href="{{ route('trial.landing') }}" class="btn-eg btn-eg-primary">Start free 28-day trial</a>
            <a href="{{ route('pricing') }}" class="btn-eg btn-eg-outline">Calculate your price</a>
        </div>
    </div>
</section>
@endsection
