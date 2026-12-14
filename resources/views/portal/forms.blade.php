@extends('layouts.portal')

@section('content')
<div class="space-y-5 text-xs">
    <h1 class="text-base font-bold text-[#172B4D]">Practice Forms &amp; Questionnaires</h1>
    @forelse($forms as $form)
        <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-[#172B4D]">{{ $form->title }}</h2>
                    @if($form->description)<p class="text-[#64748B]">{{ $form->description }}</p>@endif
                </div>
                @if(isset($submissions[$form->id]))
                    <span class="px-2.5 py-0.5 rounded-full bg-[#0F8B8D]/10 text-[#0F8B8D] font-semibold">Submitted</span>
                @endif
            </div>
            <form method="POST" action="{{ route('portal.forms.submit', $form) }}" class="space-y-3">
                @csrf
                @foreach($form->fields ?? [] as $field)
                    @php $label = is_array($field) ? ($field['label'] ?? 'Field') : $field; @endphp
                    <div>
                        <label class="block font-semibold text-[#172B4D] mb-1">{{ $label }}</label>
                        <input type="text" name="responses[{{ $label }}]" required class="w-full px-3 py-2 rounded-[8px] border border-[#E2E8F0]">
                    </div>
                @endforeach
                <button type="submit" class="px-4 py-2 rounded-[8px] bg-[#0F8B8D] hover:bg-[#0c7476] text-white font-semibold">Submit Form</button>
            </form>
        </div>
    @empty
        <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 text-[#64748B]">No active forms assigned.</div>
    @endforelse
</div>
@endsection
