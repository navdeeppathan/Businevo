<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $form->title }} | {{ $practice->practice_name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F4F8F8] font-app text-[#526568] py-10 px-4">
    <div class="max-w-2xl mx-auto bg-white rounded-[20px] border border-[#E2E8F0] shadow-lg p-8 space-y-6">
        <div>
            <div class="text-xs font-appMono uppercase text-[#0F766E] font-semibold">{{ $practice->practice_name }}</div>
            <h1 class="text-2xl font-bold text-[#163A3A] mt-1">{{ $form->title }}</h1>
            @if($form->description)
                <p class="text-sm text-[#526568] mt-1">{{ $form->description }}</p>
            @endif
        </div>

        @if(session('status'))
            <div class="p-4 rounded-[10px] bg-[#CCFBF1]/50 border border-[#14B8A6] text-[#073B3A] text-sm font-medium">{{ session('status') }}</div>
        @endif

        <form method="POST" action="{{ route('public.form.submit', $form->slug) }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-[#163A3A] mb-1">Your Company / Client Record</label>
                <select name="client_id" class="w-full px-3.5 py-2.5 rounded-[8px] border border-[#E2E8F0] text-sm bg-white">
                    <option value="">Select client (optional)</option>
                    @foreach($clients as $c)
                        <option value="{{ $c->id }}">{{ $c->company_name }}</option>
                    @endforeach
                </select>
            </div>

            @foreach($form->fields ?? [] as $field)
                <div>
                    <label class="block text-xs font-semibold text-[#163A3A] mb-1">{{ $field['label'] }}</label>
                    @if(($field['type'] ?? 'text') === 'select')
                        <select name="responses[{{ $field['label'] }}]" class="w-full px-3.5 py-2.5 rounded-[8px] border border-[#E2E8F0] text-sm bg-white">
                            @foreach($field['options'] ?? [] as $opt)
                                <option value="{{ $opt }}">{{ $opt }}</option>
                            @endforeach
                        </select>
                    @else
                        <input type="text" name="responses[{{ $field['label'] }}]" @if(!empty($field['required'])) required @endif
                               class="w-full px-3.5 py-2.5 rounded-[8px] border border-[#E2E8F0] text-sm">
                    @endif
                </div>
            @endforeach

            <button type="submit" class="px-6 py-2.5 rounded-[8px] btn-teal-primary font-semibold text-sm">Submit Form</button>
        </form>
    </div>
</body>
</html>
