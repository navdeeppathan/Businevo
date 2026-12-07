@extends('layouts.marketing')

@section('title', $feature['name'] . ' | Businevo')

@section('content')
<section class="bg-gradient-to-b from-white to-eg-tint py-20 border-b border-eg-border">
    <div class="max-w-[1160px] mx-auto px-6 grid lg:grid-cols-12 gap-12 items-center">
        <div class="lg:col-span-7 space-y-5">
            <div class="eyebrow">{{ $groupLabel }}</div>
            <h1 class="text-eg-navy text-4xl sm:text-5xl font-medium">{{ $feature['name'] }}</h1>
            <p class="text-lg text-eg-muted">{{ $feature['desc'] }}</p>
            <div class="flex flex-wrap gap-3 pt-2">
                <a href="{{ route('trial.landing') }}" class="btn-eg btn-eg-primary">Try {{ $feature['name'] }} free for 28 days</a>
                <a href="{{ route('features.index') }}" class="btn-eg btn-eg-outline">All 31 features</a>
            </div>
        </div>
        <div class="lg:col-span-5 bg-white rounded-[20px] border border-eg-border shadow-eg-lg p-6 space-y-4">
            <div class="font-mono text-xs text-eg-g7 uppercase font-semibold">Included inside your workspace</div>
            <div class="text-eg-navy font-semibold text-lg">Live inside `/app`</div>
            <p class="text-sm text-eg-muted">Every plan includes {{ $feature['name'] }} with unlimited users, customisable fields, and full integration with your client records in MySQL (`bisnoiapp`).</p>
            <a href="{{ route('login') }}" class="btn-eg-sm btn-eg-outline w-full text-center">Sign in to Workspace</a>
        </div>
    </div>
</section>
@endsection
