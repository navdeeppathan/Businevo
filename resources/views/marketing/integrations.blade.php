@extends('layouts.marketing')

@section('title', 'Integrations (12 Apps) | Businevo')

@section('content')
<section class="bg-gradient-to-b from-white to-eg-tint py-16">
    <div class="max-w-[1360px] mx-auto px-6">
        <div class="max-w-2xl mb-12 space-y-3">
            <div class="eyebrow">Connected ecosystem</div>
            <h1 class="text-eg-navy text-4xl sm:text-5xl font-medium">12 integrations built for UK practices</h1>
            <p class="text-eg-muted">Connect bookkeeping, tax filing, Companies House registries, data quality, AML checks, and payments directly inside your single workspace.</p>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($integrations as $int)
                <div id="{{ $int['key'] }}" class="bg-white rounded-[16px] p-6 border border-eg-border shadow-eg-sm">
                    <span class="font-mono text-[11px] uppercase tracking-wider px-2.5 py-1 rounded bg-eg-tint text-eg-g7 font-semibold">{{ $int['category'] }}</span>
                    <h3 class="text-xl font-semibold text-eg-navy mt-3">{{ $int['name'] }}</h3>
                    <p class="text-sm text-eg-muted mt-2">{{ $int['description'] }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endsection
