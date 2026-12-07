@extends('layouts.marketing')

@section('title', 'Free Trial Registration | Businevo')

@section('content')
<section class="bg-gradient-to-b from-white to-eg-tint py-16" x-data="{
    step: {{ $errors->hasAny(['name','email','password']) ? 2 : 1 }},
    businessType: '{{ old('business_type', '') }}',
    businessName: '{{ old('business_name', '') }}',
    vatRegistered: {{ old('is_vat_registered') ? 'true' : 'false' }},
    name: '{{ old('name', '') }}',
    email: '{{ old('email', '') }}',
    phone: '{{ old('phone', '') }}',
    planClients: {{ old('plan_clients_limit', 250) }},
    stepError: ''
}">
    <div class="max-w-2xl mx-auto px-6">
        <div class="text-center mb-8 space-y-2">
            <div class="eyebrow">Free Trial Registration</div>
            <h1 class="text-eg-navy text-3xl sm:text-4xl font-medium">Three steps to practice perfection</h1>
        </div>

        {{-- 3-Step MUI-Style Horizontal Stepper --}}
        <div class="grid grid-cols-3 gap-3 mb-8 text-xs font-mono">
            <div :class="step >= 1 ? 'bg-[#0F766E] text-white border-[#0F766E]' : 'bg-white text-[#94A3A8] border-[#E2E8F0]'" class="p-3 rounded-[10px] border text-center font-semibold transition-colors">
                1. Company Details
            </div>
            <div :class="step >= 2 ? 'bg-[#0F766E] text-white border-[#0F766E]' : 'bg-white text-[#94A3A8] border-[#E2E8F0]'" class="p-3 rounded-[10px] border text-center font-semibold transition-colors">
                2. Contact Details
            </div>
            <div :class="step >= 3 ? 'bg-[#0F766E] text-white border-[#0F766E]' : 'bg-white text-[#94A3A8] border-[#E2E8F0]'" class="p-3 rounded-[10px] border text-center font-semibold transition-colors">
                3. Final Steps
            </div>
        </div>

        <div class="bg-white rounded-[24px] border border-eg-border shadow-eg-xl p-8">
            @if($errors->any())
                <div class="mb-5 p-4 rounded-[10px] bg-red-50 border border-red-200 text-red-700 text-sm">
                    <ul class="list-disc pl-4 space-y-1">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div x-show="stepError" class="mb-4 p-3 rounded-[8px] bg-red-50 border border-red-200 text-red-700 text-xs font-medium" x-text="stepError" style="display: none;"></div>

            <form method="POST" action="{{ route('register.submit') }}" class="space-y-5">
                @csrf

                {{-- Step 1: Company Details --}}
                <div x-show="step === 1" class="space-y-4">
                    <div>
                        <label class="block text-sm font-semibold text-eg-navy mb-1">Business Type</label>
                        <select name="business_type" x-model="businessType" class="w-full px-4 py-2.5 rounded-[8px] border border-eg-border bg-white">
                            <option value="">Select your business type</option>
                            <option value="Limited Company">Limited Company</option>
                            <option value="Sole Trader">Sole Trader</option>
                            <option value="Partnership">Partnership</option>
                            <option value="Limited Liability Partnership">Limited Liability Partnership</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-eg-navy mb-1">Business Name</label>
                        <input type="text" name="business_name" x-model="businessName" placeholder="e.g. My Practice" class="w-full px-4 py-2.5 rounded-[8px] border border-eg-border">
                    </div>
                    <label class="flex items-center gap-2.5 text-sm text-eg-navy pt-1 cursor-pointer">
                        <input type="checkbox" name="is_vat_registered" value="1" x-model="vatRegistered" class="w-4 h-4 accent-eg-g6">
                        <span>Is your Business VAT-registered?</span>
                    </label>
                    <button type="button" @click="if(!businessType || !businessName.trim()){ stepError = 'Please select Business Type and enter Business Name.'; } else { stepError = ''; step = 2; }"
                            class="btn-eg btn-eg-primary w-full">Next Step &rarr;</button>
                </div>

                {{-- Step 2: Contact Details --}}
                <div x-show="step === 2" class="space-y-4" style="display: none;">
                    <div>
                        <label class="block text-sm font-semibold text-eg-navy mb-1">Full Name</label>
                        <input type="text" name="name" x-model="name" placeholder="Jane Doe" class="w-full px-4 py-2.5 rounded-[8px] border border-eg-border">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-eg-navy mb-1">Work Email</label>
                        <input type="email" name="email" x-model="email" placeholder="you@yourpractice.co.uk" class="w-full px-4 py-2.5 rounded-[8px] border border-eg-border">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-eg-navy mb-1">Phone Number (optional)</label>
                        <input type="text" name="phone" x-model="phone" placeholder="020 7946 0000" class="w-full px-4 py-2.5 rounded-[8px] border border-eg-border">
                    </div>
                    <div class="flex gap-3">
                        <button type="button" @click="step = 1" class="btn-eg btn-eg-outline flex-1">&larr; Back</button>
                        <button type="button" @click="if(!name.trim() || !email.trim()){ stepError = 'Please enter your name and email.'; } else { stepError = ''; step = 3; }"
                                class="btn-eg btn-eg-primary flex-1">Next Step &rarr;</button>
                    </div>
                </div>

                {{-- Step 3: Final Steps --}}
                <div x-show="step === 3" class="space-y-4" style="display: none;">
                    <div>
                        <label class="block text-sm font-semibold text-eg-navy mb-1">Estimated Clients</label>
                        <select name="plan_clients_limit" x-model="planClients" class="w-full px-4 py-2.5 rounded-[8px] border border-eg-border bg-white">
                            <option value="25">Up to 25 clients (&pound;25/mo after trial)</option>
                            <option value="100">Up to 100 clients (&pound;59/mo after trial)</option>
                            <option value="250">Up to 250 clients (&pound;89/mo after trial)</option>
                            <option value="500">Up to 500 clients (&pound;149/mo after trial)</option>
                            <option value="1000">Up to 1,000 clients (&pound;249/mo after trial)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-eg-navy mb-1">Create Password (min 8 chars)</label>
                        <input type="password" name="password" required minlength="8" class="w-full px-4 py-2.5 rounded-[8px] border border-eg-border">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-eg-navy mb-1">Confirm Password</label>
                        <input type="password" name="password_confirmation" required minlength="8" class="w-full px-4 py-2.5 rounded-[8px] border border-eg-border">
                    </div>
                    <div class="flex gap-3 pt-2">
                        <button type="button" @click="step = 2" class="btn-eg btn-eg-outline flex-1">&larr; Back</button>
                        <button type="submit" class="btn-eg btn-eg-primary flex-1">Launch 28-Day Free Trial</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</section>
@endsection
