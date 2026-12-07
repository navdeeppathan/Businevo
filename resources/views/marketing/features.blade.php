@extends('layouts.marketing')

@section('title', 'All 31 Features | Businevo')

@section('content')
<section class="bg-gradient-to-b from-white to-eg-tint py-16 border-b border-eg-border">
    <div class="max-w-[1360px] mx-auto px-6">
        <div class="max-w-3xl mb-14 space-y-3">
            <div class="eyebrow">Every feature included on every plan</div>
            <h1 class="text-eg-navy text-4xl sm:text-5xl font-medium">All 31 practice management features</h1>
            <p class="text-eg-muted">Built into one single Laravel workspace — from winning proposals to filing returns and managing multi-office teams.</p>
        </div>

        <div class="space-y-14">
            @foreach($featureGroups as $group)
                <div>
                    <h2 class="text-2xl font-semibold text-eg-navy mb-6 pb-2 border-b border-eg-border">{{ $group['label'] }}</h2>
                    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
                        @foreach($group['items'] as $item)
                            <a href="{{ route('features.show', $item['slug']) }}" class="bg-white rounded-[16px] p-6 border border-eg-border shadow-eg-sm hover:shadow-eg-md hover:border-eg-g6 transition block">
                                <div class="flex items-center justify-between gap-2">
                                    <h3 class="text-lg font-semibold text-eg-navy">{{ $item['name'] }}</h3>
                                    @if(!empty($item['badge']))
                                        <span class="px-2 py-0.5 text-[11px] font-mono bg-eg-tint text-eg-g7 rounded font-semibold">{{ $item['badge'] }}</span>
                                    @endif
                                </div>
                                <p class="text-sm text-eg-muted mt-2">{{ $item['desc'] }}</p>
                                <span class="inline-block mt-4 font-mono text-xs text-eg-g7 font-semibold">Explore feature &rarr;</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endsection
