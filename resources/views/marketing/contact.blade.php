@extends('layouts.marketing')

@section('title', 'Contact Us | Businevo')

@section('content')
<section class="bg-gradient-to-b from-white to-eg-tint py-16">
    <div class="max-w-3xl mx-auto px-6">
        <div class="bg-white rounded-[24px] border border-eg-border shadow-eg-lg p-8 space-y-6">
            <div>
                <div class="eyebrow">Talk to us</div>
                <h1 class="text-3xl font-medium text-eg-navy mt-1">Contact the team</h1>
                <p class="text-sm text-eg-muted mt-1">Typical response time: within 2 working hours (Mon–Fri).</p>
            </div>

            @if(session('status'))
                <div class="p-4 rounded-[10px] bg-eg-tint border border-eg-g6 text-eg-g7 text-sm font-medium">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('contact') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-eg-navy mb-1">Your name</label>
                    <input type="text" name="name" required class="w-full px-4 py-2.5 rounded-[8px] border border-eg-border">
                </div>
                <div>
                    <label class="block text-sm font-medium text-eg-navy mb-1">Email address</label>
                    <input type="email" name="email" required class="w-full px-4 py-2.5 rounded-[8px] border border-eg-border">
                </div>
                <div>
                    <label class="block text-sm font-medium text-eg-navy mb-1">How can we help?</label>
                    <textarea name="message" rows="4" required class="w-full px-4 py-2.5 rounded-[8px] border border-eg-border"></textarea>
                </div>
                <button type="submit" class="btn-eg btn-eg-primary">Send message</button>
            </form>
        </div>
    </div>
</section>
@endsection
