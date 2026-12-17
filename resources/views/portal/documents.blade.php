@extends('layouts.portal')

@section('content')
<div class="space-y-6 text-xs">
    <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-4">
        <h1 class="text-base font-bold text-[#172B4D]">Requested Documents</h1>
        @forelse($requestedDocs as $doc)
            <div class="p-4 rounded-[10px] border border-[#E2E8F0] space-y-2.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="font-bold text-sm text-[#172B4D]">{{ $doc->document_name }}</span>
                        <span class="ml-2 px-2 py-0.5 rounded bg-[#F7F9FC] border border-[#E2E8F0] text-[10px] uppercase">{{ $doc->requirement_type }}</span>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full font-mono text-[10px] {{ $doc->status === 'verified' ? 'bg-[#0F8B8D]/10 text-[#0F8B8D]' : ($doc->status === 'rejected' ? 'bg-red-50 text-red-700' : 'bg-amber-50 text-amber-800') }}">
                        {{ strtoupper($doc->status) }}
                    </span>
                </div>
                @if($doc->description || $doc->instructions)
                    <p class="text-[#64748B]">{{ $doc->instructions ?: $doc->description }}</p>
                @endif
                @if($doc->file_path)
                    <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-[8px] bg-[#F7F9FC] border border-[#E2E8F0]">
                        <span class="text-[#172B4D] font-medium truncate">
                            <i class="fa-solid fa-file-lines text-[#0F8B8D] mr-1.5"></i>Uploaded: {{ basename($doc->file_path) }}
                        </span>
                        <a href="{{ route('portal.documents.download', $doc) }}" target="_blank"
                           class="shrink-0 px-3 py-1 rounded-[6px] bg-white border border-[#E2E8F0] text-[#0F8B8D] hover:bg-[#0F8B8D]/10 font-semibold transition">
                            <i class="fa-solid fa-eye mr-1"></i>View / Download
                        </a>
                    </div>
                @endif
                <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                    <span class="text-[11px] text-[#64748B]">
                        Formats: {{ strtoupper(implode(', ', $doc->accepted_formats ?? ['pdf'])) }} &middot; Max {{ min(2, max(1, (int) ($doc->max_file_size_mb ?: 2))) }} MB
                        @if($doc->due_date) &middot; Due {{ $doc->due_date->format('d M Y') }} @endif
                    </span>
                    <form method="POST" action="{{ route('portal.documents.upload', $doc) }}" enctype="multipart/form-data" class="flex items-center gap-2">
                        @csrf
                        <input type="file" name="file" required class="text-[11px] w-52">
                        <button type="submit" class="px-3.5 py-1.5 rounded-[6px] bg-[#0F8B8D] hover:bg-[#0c7476] text-white font-semibold">{{ $doc->file_path ? 'Replace' : 'Upload' }}</button>
                    </form>
                </div>
            </div>
        @empty
            <p class="text-[#64748B]">No document requests pending.</p>
        @endforelse
    </div>

    <div class="bg-white rounded-[12px] border border-[#E2E8F0] p-6 shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <h2 class="text-base font-bold text-[#172B4D]">Shared Client Folders</h2>
                @if($currentFolder)
                    <span class="text-[#64748B]">&rsaquo;</span>
                    <a href="{{ route('portal.documents') }}" class="text-[#0F8B8D] hover:underline font-semibold">Root</a>
                    <span class="text-[#64748B]">&rsaquo;</span>
                    <span class="font-bold text-[#172B4D]">{{ $currentFolder->name }}</span>
                @endif
            </div>
            @if($currentFolder)
                <a href="{{ route('portal.documents') }}" class="px-3 py-1 rounded border border-[#E2E8F0] text-[#172B4D] hover:border-[#0F8B8D] font-semibold">&larr; All Folders</a>
            @endif
        </div>

        @if($sharedFolders->count() > 0)
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                @foreach($sharedFolders as $folder)
                    <a href="{{ route('portal.documents', ['folder' => $folder->id]) }}"
                       class="p-4 rounded-[10px] border border-[#E2E8F0] hover:border-[#0F8B8D] bg-[#F7F9FC] flex flex-col items-center text-center transition">
                        <i class="fa-regular fa-folder text-xl text-[#0F8B8D]"></i>
                        <div class="mt-2 font-semibold text-[#172B4D]">{{ $folder->name }}</div>
                        <div class="text-[10px] text-[#64748B]">{{ $folder->documents_count }} file(s)</div>
                    </a>
                @endforeach
            </div>
        @endif

        @if($currentFolder)
            <form method="POST" action="{{ route('portal.folders.upload', $currentFolder) }}" enctype="multipart/form-data" class="p-4 rounded-[10px] bg-[#F7F9FC] border border-[#E2E8F0] flex flex-wrap items-end gap-3">
                @csrf
                <div class="flex-1 min-w-[160px]">
                    <label class="block font-semibold text-[#172B4D] mb-1">Upload to "{{ $currentFolder->name }}" (Max 2 MB)</label>
                    <input type="text" name="title" placeholder="Document title (optional)" class="w-full px-3 py-1.5 rounded border border-[#E2E8F0] bg-white">
                </div>
                <input type="file" name="file" required class="text-[11px] w-52">
                <button type="submit" class="px-4 py-2 rounded-[6px] bg-[#0F8B8D] hover:bg-[#0c7476] text-white font-semibold">Upload</button>
            </form>
        @endif

        <div class="divide-y divide-[#E2E8F0]">
            @forelse($sharedFiles as $file)
                <div class="py-3 flex items-center justify-between gap-2">
                    <div>
                        <div class="font-semibold text-[#172B4D]">{{ $file->title }}</div>
                        <div class="text-[10px] text-[#64748B]">{{ basename($file->file_path) }} &middot; {{ $file->created_at->format('d M Y') }}</div>
                    </div>
                    <a href="{{ route('portal.folders.file.download', $file) }}" target="_blank" class="px-3 py-1 rounded border border-[#E2E8F0] hover:border-[#0F8B8D] text-[#0F8B8D] font-semibold">
                        <i class="fa-solid fa-eye mr-1"></i>View / Download
                    </a>
                </div>
            @empty
                @if($currentFolder)
                    <p class="py-3 text-[#64748B]">No files in "{{ $currentFolder->name }}" yet.</p>
                @endif
            @endforelse
        </div>
    </div>
</div>
@endsection
