<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Client Portal Login | Businevo</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F7F9FC] min-h-screen flex items-center justify-center p-4 font-app text-[#64748B]">
    <div class="w-full max-w-md bg-white rounded-[16px] border border-[#E2E8F0] shadow-sm p-8 space-y-5">
        <div class="text-center space-y-1.5">
            <div class="w-11 h-11 rounded-[10px] bg-[#172B4D] text-white font-bold text-lg flex items-center justify-center mx-auto">
                <span class="text-[#0F8B8D]">B</span>.
            </div>
            <h1 class="text-xl font-bold text-[#172B4D]">Client Portal Sign In</h1>
            <p class="text-xs text-[#64748B]">Access your documents, engagement letters, deadlines, and invoices securely.</p>
        </div>

        @if($errors->any())
            <div class="p-3 rounded-[8px] bg-red-50 border border-red-200 text-red-700 text-xs">
                @foreach($errors->all() as $err)
                    <div>{{ $err }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('portal.login.submit') }}" class="space-y-4 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-[#172B4D] mb-1">Email Address</label>
                <input type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="you@company.co.uk"
                       class="w-full px-3.5 py-2.5 rounded-[8px] border border-[#E2E8F0] text-sm text-[#172B4D] focus:outline-none focus:border-[#0F8B8D]">
            </div>
            <div>
                <label class="block font-semibold text-[#172B4D] mb-1">Password</label>
                <input type="password" name="password" required placeholder="Enter your portal password"
                       class="w-full px-3.5 py-2.5 rounded-[8px] border border-[#E2E8F0] text-sm text-[#172B4D] focus:outline-none focus:border-[#0F8B8D]">
            </div>
            <label class="inline-flex items-center gap-2 text-[#64748B] cursor-pointer">
                <input type="checkbox" name="remember" value="1" class="accent-[#0F8B8D]"> Keep me signed in
            </label>
            <button type="submit" class="w-full py-2.5 rounded-[8px] bg-[#0F8B8D] hover:bg-[#0c7476] text-white font-semibold text-sm transition-colors">
                Sign In to Client Portal
            </button>
        </form>

        <div class="pt-3 border-t border-[#E2E8F0] text-center text-[11px] text-[#64748B]">
            Are you an accounting firm team member? <a href="{{ route('login') }}" class="text-[#0F8B8D] font-semibold hover:underline">Practice Staff Login</a>
        </div>
    </div>
</body>
</html>
