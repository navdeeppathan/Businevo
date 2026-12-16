@extends('layouts.app')

@section('page_title', 'Time Tracking & Chrome Timer')

@section('content')
<div class="grid lg:grid-cols-12 gap-6">
    <div class="lg:col-span-5 space-y-6">
        {{-- Live Timer Box --}}
        <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 space-y-4 shadow-sm">
            <h2 class="font-semibold text-[#163A3A]">1-Click Live Timer</h2>
            @if($running)
                <div class="p-4 rounded-[10px] bg-[#073B3A] text-white space-y-2">
                    <div class="text-xs font-appMono text-[#14B8A6]">RUNNING NOW</div>
                    <div class="font-semibold">{{ $running->description }}</div>
                    <div class="text-xs text-[#CCFBF1]/80">Started {{ $running->started_at->format('H:i') }} ({{ $running->started_at->diffForHumans() }})</div>
                    <form method="POST" action="{{ route('app.time-logs.stop', $running) }}">
                        @csrf
                        <button type="submit" class="mt-2 px-4 py-2 rounded-[8px] bg-red-600 hover:bg-red-700 text-white text-xs font-semibold transition-colors">Stop &amp; Save</button>
                    </form>
                </div>
            @else
                <form method="POST" action="{{ route('app.time-logs.start') }}" class="space-y-3 text-xs">
                    @csrf
                    <select name="client_id" class="w-full px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                        <option value="">General Practice</option>
                        @foreach($clients as $c)<option value="{{ $c->id }}">{{ $c->company_name }}</option>@endforeach
                    </select>
                    <select name="practice_job_id" class="w-full px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                        <option value="">Link to Job (optional)</option>
                        @foreach($jobs as $j)<option value="{{ $j->id }}">{{ $j->title }}</option>@endforeach
                    </select>
                    <input type="text" name="description" required placeholder="What are you working on?" class="w-full px-3 py-2 rounded border border-[#E2E8F0]">
                    <button type="submit" class="w-full py-2.5 rounded-[8px] bg-[#0F766E] hover:bg-[#0D9488] text-white font-semibold transition-colors">Start Live Timer</button>
                </form>
            @endif
        </div>

        {{-- Manual Time Entry --}}
        <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 space-y-3 shadow-sm">
            <h2 class="font-semibold text-[#163A3A]">Manual Time Log</h2>
            <form method="POST" action="{{ route('app.time-logs.store') }}" class="space-y-3 text-xs">
                @csrf
                <select name="client_id" class="w-full px-3 py-2 rounded border border-[#E2E8F0] bg-white">
                    <option value="">Select client</option>
                    @foreach($clients as $c)<option value="{{ $c->id }}">{{ $c->company_name }}</option>@endforeach
                </select>
                <input type="text" name="description" required placeholder="Task description" class="w-full px-3 py-2 rounded border border-[#E2E8F0]">
                <div class="grid grid-cols-2 gap-3">
                    <input type="number" name="duration_minutes" required value="30" min="1" placeholder="Minutes" class="px-3 py-2 rounded border border-[#E2E8F0]">
                    <input type="number" name="hourly_rate" required value="75" min="0" placeholder="Rate £/hr" class="px-3 py-2 rounded border border-[#E2E8F0]">
                </div>
                <label class="flex items-center gap-2 text-[#526568]"><input type="checkbox" name="is_billable" value="1" checked class="accent-[#0F766E]"> Billable time</label>
                <button type="submit" class="w-full py-2 rounded-[8px] bg-[#073B3A] hover:bg-[#0F766E] text-white font-semibold transition-colors">Log Time</button>
            </form>
        </div>
    </div>

    <div class="lg:col-span-7 space-y-4">
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-4 shadow-sm">
                <div class="text-[10px] font-appMono text-[#94A3A8]">TOTAL LOGGED</div>
                <div class="text-xl font-bold text-[#163A3A] mt-1">{{ number_format($totalMinutes / 60, 1) }} hrs</div>
            </div>
            <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-4 shadow-sm">
                <div class="text-[10px] font-appMono text-[#94A3A8]">BILLABLE VALUE</div>
                <div class="text-xl font-bold text-[#0F766E] mt-1">&pound;{{ number_format($billableValue, 2) }}</div>
            </div>
            <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-4 shadow-sm">
                <div class="text-[10px] font-appMono text-[#94A3A8]">STAFF COST</div>
                <div class="text-xl font-bold text-[#526568] mt-1">&pound;{{ number_format($internalCost ?? 0, 2) }}</div>
            </div>
            <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-4 shadow-sm">
                <div class="text-[10px] font-appMono text-[#94A3A8]">GROSS MARGIN</div>
                <div class="text-xl font-bold {{ ($grossMargin ?? 0) >= 0 ? 'text-[#0F766E]' : 'text-red-600' }} mt-1">&pound;{{ number_format($grossMargin ?? 0, 2) }}</div>
            </div>
        </div>

        @if(isset($staffProfitability) && $staffProfitability->count() > 0)
            <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-4 shadow-sm">
                <h3 class="font-semibold text-[#163A3A] text-xs mb-2">Staff Profitability Breakdown</h3>
                <div class="grid sm:grid-cols-2 gap-2 text-xs">
                    @foreach($staffProfitability as $sp)
                        <div class="p-2.5 rounded-[8px] bg-[#F4F8F8] border border-[#E2E8F0] flex items-center justify-between">
                            <div>
                                <div class="font-semibold text-[#163A3A]">{{ $sp['name'] }}</div>
                                <div class="text-[10px] text-[#526568]">{{ $sp['hours'] }}h &middot; Cost &pound;{{ number_format($sp['cost'], 2) }}</div>
                            </div>
                            <div class="text-right font-appMono">
                                <div class="font-bold text-[#0F766E]">&pound;{{ number_format($sp['billable'], 2) }}</div>
                                <div class="text-[10px] {{ $sp['margin'] >= 0 ? 'text-[#0F766E]' : 'text-red-600' }}">Margin &pound;{{ number_format($sp['margin'], 2) }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="bg-white rounded-[12px] border border-[#E2E8F0] overflow-x-auto shadow-sm">
            <table class="w-full text-left text-xs">
                <thead class="bg-[#F4F8F8] border-b border-[#E2E8F0] font-appMono text-[#526568] uppercase">
                    <tr>
                        <th class="p-3">Staff</th>
                        <th class="p-3">Client / Description</th>
                        <th class="p-3">Duration</th>
                        <th class="p-3 text-right">Value</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    @foreach($logs as $log)
                        <tr class="hover:bg-[#F4F8F8]/60 transition-colors">
                            <td class="p-3 font-medium text-[#163A3A]">{{ $log->user->name }}</td>
                            <td class="p-3">
                                <div class="font-semibold text-[#163A3A]">{{ $log->client?->company_name ?? 'Practice' }}</div>
                                <div class="text-[#526568]">{{ $log->description }}</div>
                            </td>
                            <td class="p-3 font-appMono text-[#526568]">{{ $log->is_running ? 'Running' : $log->duration_minutes . 'm' }}</td>
                            <td class="p-3 text-right font-appMono text-[#163A3A]">&pound;{{ number_format(($log->duration_minutes / 60) * $log->hourly_rate, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
