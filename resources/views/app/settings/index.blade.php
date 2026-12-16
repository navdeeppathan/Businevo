@extends('layouts.app')

@section('page_title', 'Practice Settings, Module Access & Integrations')

@section('content')
<div class="space-y-6">
    <div class="grid lg:grid-cols-12 gap-6">
        {{-- Practice Branding & Core Values --}}
        <div class="lg:col-span-6 bg-white rounded-[12px] border border-[#E2E8F0] p-6 space-y-4 shadow-sm">
            <h2 class="font-semibold text-[#163A3A]">Practice Branding, Login Theme &amp; Core Values</h2>
            <form method="POST" action="{{ route('app.settings.practice') }}" class="space-y-3 text-xs">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="block font-semibold text-[#163A3A] mb-1">Practice Name</label><input type="text" name="practice_name" value="{{ $practice->practice_name }}" required class="w-full px-3 py-2 rounded border border-[#E2E8F0]"></div>
                    <div><label class="block font-semibold text-[#163A3A] mb-1">Business Type</label><input type="text" name="business_type" value="{{ $practice->business_type }}" required class="w-full px-3 py-2 rounded border border-[#E2E8F0]"></div>
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div><label class="block font-semibold text-[#163A3A] mb-1">Gradient Start</label><input type="text" name="gradient_from" value="{{ $practice->gradient_from }}" class="w-full px-3 py-2 rounded border border-[#E2E8F0] font-appMono"></div>
                    <div><label class="block font-semibold text-[#163A3A] mb-1">Gradient End</label><input type="text" name="gradient_to" value="{{ $practice->gradient_to }}" class="w-full px-3 py-2 rounded border border-[#E2E8F0] font-appMono"></div>
                    <div><label class="block font-semibold text-[#163A3A] mb-1">Angle (deg)</label><input type="number" name="gradient_deg" value="{{ $practice->gradient_deg }}" class="w-full px-3 py-2 rounded border border-[#E2E8F0]"></div>
                </div>
                <div>
                    <label class="block font-semibold text-[#163A3A] mb-1">Client Tier Limit</label>
                    <input type="number" name="plan_clients_limit" value="{{ $practice->plan_clients_limit }}" class="w-full px-3 py-2 rounded border border-[#E2E8F0]">
                </div>
                <div>
                    <label class="block font-semibold text-[#163A3A] mb-1">Practice Core Values (1 per line)</label>
                    <textarea name="core_values_text" rows="3" class="w-full px-3 py-2 rounded border border-[#E2E8F0]">{{ implode("\n", $practice->core_values ?? []) }}</textarea>
                </div>
                <div class="flex gap-4 text-[#526568]">
                    <label class="flex items-center gap-2"><input type="checkbox" name="use_emojis" value="1" @checked($practice->use_emojis) class="accent-[#0F766E]"> Greeting emojis on Login</label>
                    <label class="flex items-center gap-2"><input type="checkbox" name="xero_sync_enabled" value="1" @checked($practice->xero_sync_enabled) class="accent-[#0F766E]"> Xero 2-way sync (+£4/mo)</label>
                </div>
                <button type="submit" class="px-5 py-2 rounded-[8px] bg-[#0F766E] hover:bg-[#0D9488] text-white font-semibold transition-colors">Save Branding</button>
            </form>
        </div>

        {{-- Module Access (All 8 Modules) --}}
        <div class="lg:col-span-6 bg-white rounded-[12px] border border-[#E2E8F0] p-6 space-y-4 shadow-sm">
            <h2 class="font-semibold text-[#163A3A]">Module Access (8 Core Modules)</h2>
            <p class="text-xs text-[#526568]">Toggle which modules are enabled across your unified practice workspace.</p>
            <form method="POST" action="{{ route('app.settings.modules') }}" class="space-y-3 text-xs">
                @csrf
                <div class="grid grid-cols-2 gap-2.5">
                    @foreach($modules as $key => $label)
                        <label class="flex items-center gap-2.5 p-3 rounded-[8px] border border-[#E2E8F0] hover:border-[#14B8A6] cursor-pointer transition-colors">
                            <input type="checkbox" name="defaults[]" value="{{ $key }}" @checked($practice->module_defaults[$key] ?? true) class="accent-[#0F766E]">
                            <span class="font-medium text-[#163A3A]">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
                <button type="submit" class="px-5 py-2 rounded-[8px] bg-[#073B3A] hover:bg-[#0F766E] text-white font-semibold transition-colors">Save Module Access</button>
            </form>
        </div>
    </div>

    {{-- Team Users (Unlimited) & Multiple Offices --}}
    <div class="grid lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 space-y-4 shadow-sm">
            <h2 class="font-semibold text-[#163A3A]">Team Members (Unlimited Users Included)</h2>
            <div class="divide-y divide-[#E2E8F0] text-xs">
                @foreach($users as $u)
                    <div class="py-2 flex justify-between">
                        <span class="text-[#163A3A]"><strong>{{ $u->name }}</strong> <span class="text-[#526568]">({{ $u->email }})</span></span>
                        <span class="font-appMono text-[#526568]">{{ ucfirst($u->role) }} &middot; {{ $u->office?->name ?? 'All Offices' }}</span>
                    </div>
                @endforeach
            </div>
            <form method="POST" action="{{ route('app.settings.users') }}" class="grid grid-cols-2 gap-2 text-xs pt-3 border-t border-[#E2E8F0]">
                @csrf
                <input type="text" name="name" required placeholder="Full Name" class="px-3 py-2 rounded border border-[#E2E8F0]">
                <input type="email" name="email" required placeholder="Email" class="px-3 py-2 rounded border border-[#E2E8F0]">
                <select name="role" class="px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                    @foreach(\App\Models\User::ROLES as $rKey => $rLabel)
                        <option value="{{ $rKey }}">{{ $rLabel }}</option>
                    @endforeach
                </select>
                <input type="password" name="password" required placeholder="Password (min 8)" class="px-3 py-2 rounded border border-[#E2E8F0]">
                <select name="approval_level" class="px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                    <option value="1">Approval Level 1 (Preparer)</option>
                    <option value="2">Approval Level 2 (Manager Review)</option>
                    <option value="3">Approval Level 3 (Partner Final)</option>
                </select>
                <input type="number" step="0.01" min="0" name="hourly_cost_rate" value="35.00" placeholder="Cost Rate (£/hr)" class="px-3 py-2 rounded border border-[#E2E8F0]">
                <button type="submit" class="col-span-2 py-2 rounded-[8px] bg-[#0F766E] hover:bg-[#0D9488] text-white font-semibold transition-colors inline-flex items-center justify-center gap-1.5">
                    <i class="fa-solid fa-plus text-[10px]"></i> Add Team Member
                </button>
            </form>
        </div>

        <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 space-y-4 shadow-sm">
            <h2 class="font-semibold text-[#163A3A]">Multiple Offices &amp; Legal Entities</h2>
            <div class="divide-y divide-[#E2E8F0] text-xs">
                @foreach($offices as $off)
                    <div class="py-2 flex justify-between">
                        <span class="text-[#163A3A]"><strong>{{ $off->name }}</strong> &mdash; {{ $off->legal_entity }}</span>
                        <span class="text-[#526568]">{{ $off->email }}</span>
                    </div>
                @endforeach
            </div>
            <form method="POST" action="{{ route('app.settings.offices') }}" class="grid grid-cols-2 gap-2 text-xs pt-3 border-t border-[#E2E8F0]">
                @csrf
                <input type="text" name="name" required placeholder="Office Name" class="px-3 py-2 rounded border border-[#E2E8F0]">
                <input type="text" name="legal_entity" placeholder="Legal Entity" class="px-3 py-2 rounded border border-[#E2E8F0]">
                <button type="submit" class="col-span-2 py-2 rounded-[8px] bg-[#073B3A] hover:bg-[#0F766E] text-white font-semibold transition-colors inline-flex items-center justify-center gap-1.5">
                    <i class="fa-solid fa-plus text-[10px]"></i> Add Office Branch
                </button>
            </form>
        </div>
    </div>

    {{-- All 12 Integrations --}}
    <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 space-y-4 shadow-sm">
        <h2 class="font-semibold text-[#163A3A]">Connected Integrations (12 Supported Apps)</h2>
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
            @foreach($integrations as $int)
                <div class="p-3.5 rounded-[10px] border border-[#E2E8F0] flex flex-col justify-between gap-3 hover:border-[#14B8A6] transition-colors">
                    <div>
                        <div class="font-appMono text-[10px] text-[#94A3A8] uppercase">{{ $int->category }}</div>
                        <div class="font-semibold text-sm text-[#163A3A] mt-0.5">{{ $int->name }}</div>
                        <p class="text-[#526568] mt-1">{{ $int->description }}</p>
                        @if($int->last_synced_at)
                            <div class="text-[10px] text-[#0F766E] mt-1 font-appMono">Synced {{ $int->last_synced_at->diffForHumans() }}</div>
                        @endif
                    </div>
                    <div class="space-y-2">
                        @if(in_array($int->key, ['xero', 'quickbooks', 'freeagent'], true))
                            <form method="POST" action="{{ route('app.settings.integrations.configure', $int) }}" class="space-y-1.5 text-[11px]">
                                @csrf
                                <input type="text" name="client_id" value="{{ $int->config['client_id'] ?? '' }}" placeholder="OAuth Client ID" class="w-full px-2 py-1 rounded border border-[#E2E8F0]">
                                <input type="password" name="client_secret" placeholder="{{ !empty($int->config['client_secret']) ? '•••••••• (saved)' : 'OAuth Client Secret' }}" class="w-full px-2 py-1 rounded border border-[#E2E8F0]">
                                <button type="submit" class="w-full py-1 rounded border border-[#E2E8F0] text-[#163A3A] hover:border-[#0F766E] font-semibold">Save API Keys</button>
                            </form>
                            <form method="POST" action="{{ route('app.settings.integrations.sync', $int) }}">
                                @csrf
                                <button type="submit" class="w-full py-1.5 rounded-[6px] bg-[#0F766E] hover:bg-[#0D9488] text-white font-semibold transition-colors">
                                    <i class="fa-solid fa-rotate mr-1"></i> Sync Two-Way Now
                                </button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('app.settings.integrations.toggle', $int) }}">
                            @csrf
                            <button type="submit" class="w-full py-1.5 rounded-[6px] font-semibold transition-colors {{ $int->is_connected ? 'bg-[#CCFBF1] text-[#0F766E]' : 'bg-[#F4F8F8] border border-[#E2E8F0] text-[#526568] hover:border-[#0F766E] hover:text-[#0F766E]' }}">
                                {{ $int->is_connected ? 'Connected (Disconnect)' : 'Connect' }}
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
