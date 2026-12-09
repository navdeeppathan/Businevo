@extends('layouts.marketing')

@section('title', 'Start Free Trial | Businevo')

@section('content')
<section class="bg-[#F7F9FC] min-h-[calc(100vh-76px)] flex items-center py-6">
    <div class="w-full max-w-xl mx-auto px-5">
        <div class="text-center mb-4 space-y-1">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#0F8B8D]/10 text-[#0F8B8D] font-mono text-[11px] font-semibold">
                <i class="fa-solid fa-shield-check"></i> 28-Day Free Trial
            </span>
            <h1 class="text-[#172B4D] text-2xl font-semibold tracking-tight">Create your Businevo practice account</h1>
            <p class="text-[#64748B] text-xs">Get started in 30 seconds. Configure your firm profile and services inside your workspace.</p>
        </div>

        <div class="bg-white rounded-[16px] border border-[#E2E8F0] shadow-sm p-6">
            @if($errors->any())
                <div class="mb-4 p-3 rounded-[8px] bg-red-50 border border-red-200 text-red-700 text-xs">
                    <ul class="list-disc pl-4 space-y-0.5">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('register.submit') }}" class="space-y-3.5 text-sm">
                @csrf

                <div class="grid sm:grid-cols-2 gap-3.5">
                    <div>
                        <label for="name" class="block text-xs font-semibold text-[#172B4D] mb-1">Full Name <span class="text-red-500">*</span></label>
                        <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus placeholder="Jane Doe"
                               class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0] text-sm text-[#172B4D] focus:outline-none focus:border-[#0F8B8D]">
                    </div>

                    <div>
                        <label for="email" class="block text-xs font-semibold text-[#172B4D] mb-1">Work Email <span class="text-red-500">*</span></label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required placeholder="jane@yourpractice.co.uk"
                               class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0] text-sm text-[#172B4D] focus:outline-none focus:border-[#0F8B8D]">
                    </div>
                </div>

                <div>
                    <label for="phone" class="block text-xs font-semibold text-[#172B4D] mb-1">Phone Number <span class="text-[#64748B] font-normal">(Optional)</span></label>
                    <input id="phone" type="text" name="phone" value="{{ old('phone') }}" placeholder="+44 20 7946 0000"
                           class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0] text-sm text-[#172B4D] focus:outline-none focus:border-[#0F8B8D]">
                </div>

                <div class="grid sm:grid-cols-2 gap-3.5">
                    <div>
                        <label for="password" class="block text-xs font-semibold text-[#172B4D] mb-1">Password <span class="text-red-500">*</span></label>
                        <input id="password" type="password" name="password" required minlength="8" placeholder="Minimum 8 characters"
                               class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0] text-sm text-[#172B4D] focus:outline-none focus:border-[#0F8B8D]">
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-xs font-semibold text-[#172B4D] mb-1">Confirm Password <span class="text-red-500">*</span></label>
                        <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8" placeholder="Re-enter password"
                               class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0] text-sm text-[#172B4D] focus:outline-none focus:border-[#0F8B8D]">
                    </div>
                </div>

                <button type="submit" class="w-full py-2.5 rounded-[8px] bg-[#0F8B8D] hover:bg-[#0c7476] text-white font-semibold transition-colors inline-flex items-center justify-center gap-2">
                    <span>Start Free 28-Day Trial</span>
                    <i class="fa-solid fa-arrow-right text-xs"></i>
                </button>
            </form>

            <div class="mt-4 pt-3 border-t border-[#E2E8F0] text-center text-xs text-[#64748B]">
                Already have an account?
                <a href="{{ route('login') }}" class="text-[#0F8B8D] font-semibold hover:underline">Sign in</a>
            </div>
        </div>
    </div>
</section>
@endsection
