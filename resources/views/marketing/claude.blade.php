@extends('layouts.marketing')

@section('title', 'AI for Accountants (Claude Toolkit) | Businevo')

@section('content')
<section class="bg-gradient-to-b from-white to-eg-tint py-16" x-data="{ aiTab: 'context' }">
    <div class="max-w-[1160px] mx-auto px-6 space-y-12">
        <div class="max-w-3xl space-y-3">
            <div class="eyebrow">AI for Accountants</div>
            <h1 class="text-eg-navy text-4xl sm:text-5xl font-medium">The 5-step Claude toolkit for your practice</h1>
            <p class="text-eg-muted">Copy-ready AI prompts for context gathering, practice health checks, proposal skills, weekly priority artifacts, and scheduled Monday briefings.</p>
        </div>

        <div class="flex flex-wrap gap-2">
            @foreach(['context' => '1. Context', 'health' => '2. Health check', 'skills' => '3. Skills', 'artifacts' => '4. Artifacts', 'scheduled' => '5. Scheduled tasks'] as $k => $label)
                <button @click="aiTab = '{{ $k }}'" :class="aiTab === '{{ $k }}' ? 'bg-eg-navy text-white' : 'bg-white text-eg-navy border border-eg-border'" class="px-4 py-2.5 rounded-[8px] font-mono text-xs font-semibold transition">{{ $label }}</button>
            @endforeach
        </div>

        <div class="bg-white rounded-[20px] border border-eg-border p-7 shadow-eg-md">
            <div x-show="aiTab === 'context'" class="space-y-3">
                <h3 class="text-xl font-semibold text-eg-navy">Step 1: Build your Businevo context doc</h3>
                <p class="text-sm text-eg-muted">Inspect practice settings, client filters, and job deadlines read-only, interview the partner, and save a master context reference.</p>
            </div>
            <div x-show="aiTab === 'health'" class="space-y-3" style="display: none;">
                <h3 class="text-xl font-semibold text-eg-navy">Step 2: Run a 10-area Practice Health Check</h3>
                <p class="text-sm text-eg-muted">Audit firm settings, services/phases/checklists, pricing/LoEs, templates, automations, portal/forms, AML, integrations, client data quality, and workload.</p>
            </div>
            <div x-show="aiTab === 'skills'" class="space-y-3" style="display: none;">
                <h3 class="text-xl font-semibold text-eg-navy">Step 3: Save repeatable Proposal Skills</h3>
                <p class="text-sm text-eg-muted">Turn prospect details and selected services into standard draft proposals and engagement letters for human review before sending.</p>
            </div>
            <div x-show="aiTab === 'artifacts'" class="space-y-3" style="display: none;">
                <h3 class="text-xl font-semibold text-eg-navy">Step 4: Weekly Priorities Artifact</h3>
                <p class="text-sm text-eg-muted">Group overdue tasks, unsigned engagement letters, and upcoming statutory deadlines by team member.</p>
            </div>
            <div x-show="aiTab === 'scheduled'" class="space-y-3" style="display: none;">
                <h3 class="text-xl font-semibold text-eg-navy">Step 5: Monday 8am Scheduled Summary</h3>
                <p class="text-sm text-eg-muted">Automatically prepare a weekly Monday briefing highlighting deadlines in the next 14 days.</p>
            </div>
        </div>
    </div>
</section>
@endsection
