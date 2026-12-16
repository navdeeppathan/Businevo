@extends('layouts.app')

@section('page_header_left')
    <div class="flex items-center gap-2 text-[15px]">
        <span class="font-semibold text-[#163A3A]">All clients</span>
        <span class="text-[#94A3A8]">&middot; {{ $totalClientsCount }} total</span>
    </div>
@endsection

@section('content')
<div x-data="{
    viewsOpen: false,
    filtersOpen: false,
    columnsOpen: false,
    cols: { id: true, type: true, manager: true, ard: true, title: true, first: true, middle: true, surname: true, email: true, mobile: true, related: true, fees: true }
}" class="space-y-4">

    {{-- Top Segmented Status & Action Toolbar (Matches Screenshots 5 & 6) --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        {{-- Left Segmented Tabs --}}
        <div class="inline-flex rounded-[6px] border border-[#E2E8F0] bg-white overflow-hidden text-xs font-medium">
            <a href="{{ route('app.clients.index') }}" class="px-3.5 py-2 inline-flex items-center gap-1.5 {{ !request('status') ? 'bg-[#0F766E] text-white' : 'text-[#526568] hover:bg-[#F4F8F8]' }}">
                <i class="fa-solid fa-users"></i> All clients
            </a>
            <a href="{{ route('app.clients.index', ['status' => 'prospect']) }}" class="px-3.5 py-2 border-l border-[#E2E8F0] {{ request('status') === 'prospect' ? 'bg-[#0F766E] text-white' : 'text-[#0F766E] hover:bg-[#F4F8F8]' }}">
                <i class="fa-solid fa-hourglass-half mr-1"></i> Prospects
            </a>
            <a href="{{ route('app.clients.index', ['status' => 'active']) }}" class="px-3.5 py-2 border-l border-[#E2E8F0] {{ request('status') === 'active' ? 'bg-[#0F766E] text-white' : 'text-[#0F766E] hover:bg-[#F4F8F8]' }}">
                <i class="fa-regular fa-user mr-1"></i> Active
            </a>
            <a href="{{ route('app.clients.index', ['status' => 'archived']) }}" class="px-3.5 py-2 border-l border-[#E2E8F0] {{ request('status') === 'archived' ? 'bg-[#0F766E] text-white' : 'text-[#0F766E] hover:bg-[#F4F8F8]' }}">
                <i class="fa-solid fa-box-archive mr-1"></i> Archived
            </a>
        </div>

        {{-- Right Action Buttons --}}
        <div class="flex flex-wrap items-center gap-2 text-xs relative">
            <a href="{{ route('app.clients.create') }}" class="px-3.5 py-2 rounded-[6px] bg-[#0F8B8D] hover:bg-[#0c7476] text-white font-semibold inline-flex items-center gap-1.5 transition-colors">
                <i class="fa-solid fa-plus"></i> New client
            </a>
            <a href="{{ route('app.clients.import') }}" class="px-3 py-2 rounded-[6px] bg-white border border-[#0F766E] text-[#0F766E] hover:bg-[#CCFBF1]/30 font-semibold inline-flex items-center gap-1.5 transition-colors">
                <i class="fa-solid fa-file-import"></i> Bulk Import CSV
            </a>
            <a href="{{ route('app.communications.index') }}" class="px-3 py-2 rounded-[6px] bg-white border border-[#0F766E] text-[#0F766E] font-medium inline-flex items-center gap-1.5">
                <i class="fa-regular fa-comment-dots"></i> Message <i class="fa-solid fa-chevron-down text-[9px]"></i>
            </a>
            <button @click="filtersOpen = !filtersOpen" class="px-3 py-2 rounded-[6px] bg-white border border-[#E2E8F0] text-[#526568] font-medium inline-flex items-center gap-1.5">
                <i class="fa-solid fa-filter text-[#526568]"></i> Filters
            </button>
            <button @click="columnsOpen = !columnsOpen" class="px-3 py-2 rounded-[6px] bg-white border border-[#E2E8F0] text-[#526568] font-medium inline-flex items-center gap-1.5">
                <i class="fa-solid fa-table-columns text-[#526568]"></i> Columns
            </button>
            <div class="relative">
                <button @click="viewsOpen = !viewsOpen" class="px-3 py-2 rounded-[6px] bg-white border border-[#E2E8F0] text-[#526568] font-medium inline-flex items-center gap-1.5">
                    <i class="fa-regular fa-eye text-[#526568]"></i> views <i class="fa-solid fa-chevron-down text-[9px]"></i>
                </button>

                {{-- Exact Split Shortcuts / Saved Views Popover (Screenshot 5) --}}
                <div x-show="viewsOpen" @click.outside="viewsOpen = false" class="absolute right-0 top-10 w-[440px] bg-white rounded-[12px] shadow-2xl border border-[#E2E8F0] grid grid-cols-2 overflow-hidden z-50 text-xs" style="display: none;">
                    <div class="p-4 border-r border-[#E2E8F0] space-y-2">
                        <div class="font-semibold text-[#163A3A]">Shortcuts</div>
                        <div class="text-[11px] text-[#94A3A8]">Open the client list by status</div>
                        <div class="pt-1 space-y-1.5 font-medium">
                            <a href="{{ route('app.clients.index') }}" class="block py-1 text-[#163A3A] hover:text-[#0F766E]">All clients</a>
                            <a href="{{ route('app.clients.index', ['status' => 'active']) }}" class="block py-1 text-[#163A3A] hover:text-[#0F766E]">Active clients</a>
                            <a href="{{ route('app.clients.index', ['status' => 'prospect']) }}" class="block py-1 text-[#163A3A] hover:text-[#0F766E]">Prospects</a>
                            <a href="{{ route('app.clients.index', ['status' => 'archived']) }}" class="block py-1 text-[#163A3A] hover:text-[#0F766E]">Archived clients</a>
                        </div>
                    </div>
                    <div class="p-4 space-y-3 bg-[#F4F8F8]/70">
                        <div>
                            <div class="font-semibold text-[#163A3A]">Saved views</div>
                            <div class="text-[11px] text-[#94A3A8]">Filters and columns, saved by name</div>
                        </div>
                        <div>
                            <div class="font-semibold text-[#526568]">My views</div>
                            <div class="text-[11px] text-[#94A3A8] mt-1">No saved views yet</div>
                        </div>
                        <div>
                            <div class="font-semibold text-[#526568]">Shared by others</div>
                            <div class="text-[11px] text-[#94A3A8] mt-1">No shared views yet</div>
                        </div>
                    </div>
                </div>
            </div>
            <a href="{{ route('app.proposals.index') }}" class="px-3 py-2 rounded-[6px] bg-white border border-[#E2E8F0] text-[#526568] font-medium inline-flex items-center gap-1.5">Fees <i class="fa-solid fa-chevron-down text-[9px]"></i></a>
            <a href="{{ route('app.settings.index') }}" class="px-3 py-2 rounded-[6px] bg-white border border-[#E2E8F0] text-[#526568] font-medium inline-flex items-center gap-1.5">Data <i class="fa-solid fa-chevron-down text-[9px]"></i></a>
        </div>
    </div>

    {{-- Search by client name row --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div x-show="filtersOpen" class="flex flex-wrap gap-2 text-xs" style="display: none;">
            <form method="GET" action="{{ route('app.clients.index') }}" class="flex gap-2">
                <select name="office_id" class="px-3 py-1.5 rounded border border-[#E2E8F0] bg-white">
                    <option value="">All offices</option>
                    @foreach($offices as $off)<option value="{{ $off->id }}" @selected(request('office_id') == $off->id)>{{ $off->name }}</option>@endforeach
                </select>
                <select name="manager_id" class="px-3 py-1.5 rounded border border-[#E2E8F0] bg-white">
                    <option value="">All managers</option>
                    @foreach($users as $u)<option value="{{ $u->id }}" @selected(request('manager_id') == $u->id)>{{ $u->name }}</option>@endforeach
                </select>
                <button type="submit" class="px-3 py-1.5 rounded bg-[#0F766E] text-white font-semibold">Apply</button>
            </form>
        </div>
        <div x-show="columnsOpen" class="flex flex-wrap gap-3 text-xs bg-white px-4 py-2 rounded border border-[#E2E8F0]" style="display: none;">
            <label class="flex items-center gap-1"><input type="checkbox" x-model="cols.type"> Type</label>
            <label class="flex items-center gap-1"><input type="checkbox" x-model="cols.manager"> Manager</label>
            <label class="flex items-center gap-1"><input type="checkbox" x-model="cols.ard"> ARD</label>
            <label class="flex items-center gap-1"><input type="checkbox" x-model="cols.email"> E-mail</label>
            <label class="flex items-center gap-1"><input type="checkbox" x-model="cols.mobile"> Mobile</label>
            <label class="flex items-center gap-1"><input type="checkbox" x-model="cols.fees"> Total fees</label>
        </div>

        <form method="GET" action="{{ route('app.clients.index') }}" class="ml-auto">
            <div class="relative">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Search by client name"
                       class="pl-8 pr-3 py-1.5 rounded-[6px] border border-[#E2E8F0] bg-white text-xs w-56 focus:outline-none focus:border-[#0F766E]">
                <i class="fa-solid fa-magnifying-glass absolute left-2.5 top-1/2 -translate-y-1/2 text-[#94A3A8] text-xs"></i>
            </div>
        </form>
    </div>

    {{-- Exact Client Data Table (Screenshot 6) --}}
    <div class="bg-white rounded-[12px] border border-[#E2E8F0] shadow-sm overflow-x-auto">
        <table class="w-full text-left text-xs whitespace-nowrap">
            <thead class="bg-[#F4F8F8] border-b border-[#E2E8F0] text-[#526568] font-semibold">
                <tr>
                    <th class="p-3 w-8"><input type="checkbox" class="rounded border-[#E2E8F0]"></th>
                    <th class="p-3" x-show="cols.id">ID</th>
                    <th class="p-3 text-[#0F766E]">Client name <i class="fa-solid fa-caret-down ml-0.5"></i></th>
                    <th class="p-3" x-show="cols.type">Type</th>
                    <th class="p-3" x-show="cols.manager">Manager</th>
                    <th class="p-3" x-show="cols.ard">Accounting reference date</th>
                    <th class="p-3" x-show="cols.title">Contact title</th>
                    <th class="p-3" x-show="cols.first">Contact first name</th>
                    <th class="p-3" x-show="cols.middle">Contact middle name</th>
                    <th class="p-3" x-show="cols.surname">Contact surname</th>
                    <th class="p-3" x-show="cols.email">E-mail</th>
                    <th class="p-3" x-show="cols.mobile">Mobile number</th>
                    <th class="p-3" x-show="cols.related">Related clients</th>
                    <th class="p-3 text-right" x-show="cols.fees">Total annual fee</th>
                    <th class="p-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#E2E8F0]">
                @foreach($clients as $c)
                    @php
                        $parts = explode(' ', trim($c->contact_name));
                        $first = $parts[0] ?? '—';
                        $surname = count($parts) > 1 ? end($parts) : '—';
                    @endphp
                    <tr class="hover:bg-[#F4F8F8]/80">
                        <td class="p-3"><input type="checkbox" class="rounded border-[#E2E8F0]"></td>
                        <td class="p-3 font-appMono text-[#526568]" x-show="cols.id">{{ $c->id }}</td>
                        <td class="p-3">
                            <a href="{{ route('app.clients.hub', ['client' => $c->id, 'section' => 'overview']) }}" class="font-semibold text-[#0F766E] hover:text-[#0D9488] hover:underline block">{{ $c->company_name }}</a>
                            <div class="mt-1 flex items-center gap-2.5 text-[#0F766E] text-[11px]">
                                <a href="{{ route('app.clients.hub', ['client' => $c->id, 'section' => 'communication']) }}" title="Communication"><i class="fa-regular fa-comment-dots"></i></a>
                                <a href="{{ route('app.clients.hub', ['client' => $c->id, 'section' => 'overview']) }}" title="Client Hub"><i class="fa-solid fa-at"></i></a>
                                <a href="{{ route('app.clients.hub', ['client' => $c->id, 'section' => 'files']) }}" title="Files &amp; Portal"><i class="fa-solid fa-cloud-arrow-down"></i></a>
                                <a href="{{ route('app.clients.hub', ['client' => $c->id, 'section' => 'jobs']) }}" title="Jobs"><i class="fa-regular fa-calendar-days"></i></a>
                            </div>
                        </td>
                        <td class="p-3 text-[#526568]" x-show="cols.type">{{ $c->business_type }}</td>
                        <td class="p-3 text-[#526568]" x-show="cols.manager">{{ $c->manager?->name ?? '—' }}</td>
                        <td class="p-3 text-[#526568]" x-show="cols.ard">{{ $c->year_end_date?->format('F j') ?? '—' }}</td>
                        <td class="p-3 text-[#526568]" x-show="cols.title">{{ $c->contact_title ?: '—' }}</td>
                        <td class="p-3 text-[#526568]" x-show="cols.first">{{ $first }}</td>
                        <td class="p-3 text-[#526568]" x-show="cols.middle">{{ $c->contact_middle_name ?: '—' }}</td>
                        <td class="p-3 text-[#526568]" x-show="cols.surname">{{ $c->contact_surname ?: $surname }}</td>
                        <td class="p-3 text-[#526568]" x-show="cols.email">{{ $c->contact_email ?: '—' }}</td>
                        <td class="p-3 text-[#526568]" x-show="cols.mobile">{{ $c->contact_phone ?: '—' }}</td>
                        <td class="p-3 text-[#526568]" x-show="cols.related">{{ count($c->related_individuals ?? []) ?: '—' }}</td>
                        <td class="p-3 text-right font-appMono font-semibold text-[#163A3A]" x-show="cols.fees">&pound;{{ number_format($c->total_annual_fee, 0) }}</td>
                        <td class="p-3 text-right">
                            <div class="inline-flex items-center gap-1.5">
                                <a href="{{ route('app.clients.hub', ['client' => $c->id, 'section' => 'overview']) }}"
                                   class="px-2.5 py-1 rounded-[6px] border border-[#E2E8F0] text-[#172B4D] hover:border-[#0F8B8D] hover:text-[#0F8B8D] font-semibold" title="Open Client Hub">
                                    Hub
                                </a>
                                <form method="POST" action="{{ route('app.clients.destroy', $c) }}" class="inline"
                                      onsubmit="return confirm('Delete {{ addslashes($c->company_name) }} and all its records? This cannot be undone.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 rounded-[6px] border border-red-200 text-red-600 hover:bg-red-50 transition-colors" title="Delete Client">
                                        <i class="fa-regular fa-trash-can"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div>{{ $clients->links() }}</div>
</div>
@endsection
