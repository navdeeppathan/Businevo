@extends('layouts.app')

@section('page_title', 'Home')

@section('content')
<div class="min-h-[calc(100vh-8rem)] flex flex-col items-center justify-between py-10">
    <div class="w-full max-w-xl mx-auto text-center space-y-8 my-auto">
        <div class="space-y-1">
            <div class="text-xs font-appMono uppercase tracking-[0.14em] text-[#94A3A8] font-semibold">
                {{ strtoupper($practice->practice_name) }}
            </div>
            <h1 class="text-3xl sm:text-4xl font-bold text-[#163A3A]">Our core values</h1>
        </div>

        @if(empty($practice->core_values))
            <div class="bg-white rounded-[16px] border border-[#E2E8F0] p-10 space-y-4 shadow-sm">
                <div class="w-12 h-12 rounded-full bg-[#CCFBF1] text-[#0F766E] mx-auto flex items-center justify-center">
                    <i class="fa-regular fa-heart text-lg"></i>
                </div>
                <div class="font-semibold text-[#163A3A] text-base">No core values yet</div>
                <p class="text-xs text-[#526568] max-w-sm mx-auto leading-relaxed">
                    Tell your team what the practice stands for. Core values you add in Settings appear here for everyone.
                </p>
                <a href="{{ route('app.settings.index') }}"
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-[8px] border border-[#0F766E] text-[#0F766E] hover:bg-[#CCFBF1]/40 text-xs font-semibold transition-colors">
                    <i class="fa-solid fa-gear"></i> Define core values in Settings
                </a>
            </div>
        @else
            <div class="bg-white rounded-[16px] border border-[#E2E8F0] p-8 shadow-sm space-y-4 text-left">
                @foreach($practice->core_values as $idx => $val)
                    <div class="flex items-center gap-3 p-3.5 rounded-[10px] bg-[#F4F8F8] border border-[#E2E8F0]">
                        <span class="w-7 h-7 rounded-full bg-[#0F766E] text-white font-appMono text-xs flex items-center justify-center shrink-0">{{ $idx + 1 }}</span>
                        <span class="font-medium text-sm text-[#163A3A]">{{ $val }}</span>
                    </div>
                @endforeach
                <div class="pt-2 text-center">
                    <a href="{{ route('app.settings.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#0F766E] hover:text-[#0D9488] hover:underline">
                        <i class="fa-solid fa-gear"></i> Manage core values in Settings
                    </a>
                </div>
            </div>
        @endif
    </div>

    {{-- Bottom Contact Pills --}}
    <div class="flex flex-wrap items-center justify-center gap-3 pt-8">
        <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white border border-[#E2E8F0] shadow-sm text-xs text-[#526568] font-appMono">
            <i class="fa-regular fa-envelope text-[#0F766E]"></i> {{ $practice->contact_email ?: $user->email }}
        </span>
        @if($practice->contact_phone || $user->phone)
            <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white border border-[#E2E8F0] shadow-sm text-xs text-[#526568] font-appMono">
                <i class="fa-solid fa-mobile-screen text-[#0F766E]"></i> {{ $practice->contact_phone ?: $user->phone }}
            </span>
        @endif
    </div>
</div>
@endsection
