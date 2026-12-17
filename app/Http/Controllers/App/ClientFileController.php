<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ClientFolder;
use App\Models\PortalDocument;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class ClientFileController extends Controller
{
    public function createFolder(Request $request, Client $client): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'parent_id' => ['nullable', 'exists:client_folders,id'],
            'shared_with_client' => ['nullable', 'boolean'],
        ]);

        if (empty($validated['parent_id']) && $client->files_restricted) {
            return back()->withErrors(['folder' => 'Top-level folders are currently restricted for this client.']);
        }

        if (! empty($validated['parent_id'])) {
            $parent = ClientFolder::where('client_id', $client->id)->findOrFail($validated['parent_id']);
            $shared = $request->has('shared_with_client')
                ? $request->boolean('shared_with_client')
                : $parent->shared_with_client;
        } else {
            $shared = $request->boolean('shared_with_client');
        }

        ClientFolder::create([
            'tenant_id' => $client->tenant_id,
            'client_id' => $client->id,
            'parent_id' => $validated['parent_id'] ?? null,
            'name' => trim($validated['name']),
            'shared_with_client' => $shared,
            'sort_order' => 99,
        ]);

        return back()->with('success', "Folder \"{$validated['name']}\" created.");
    }

    public function toggleShare(Client $client, ClientFolder $folder): RedirectResponse
    {
        abort_unless($folder->client_id === $client->id, 404);
        $folder->update(['shared_with_client' => ! $folder->shared_with_client]);

        return back()->with('success', "Folder \"{$folder->name}\" is now " . ($folder->shared_with_client ? 'shared with Client Portal.' : 'internal only.'));
    }

    public function toggleRestrict(Client $client): RedirectResponse
    {
        $client->update(['files_restricted' => ! $client->files_restricted]);

        return back()->with('success', $client->files_restricted
            ? 'Top-level folder access restricted.'
            : 'Top-level folder restriction removed.');
    }

    public function upload(Request $request, Client $client): RedirectResponse
    {
        $validated = $request->validate([
            'folder_id' => ['required', 'exists:client_folders,id'],
            'title' => ['nullable', 'string', 'max:180'],
            'file' => ['required', 'file', 'max:2048'],
            'requires_signature' => ['nullable', 'boolean'],
        ], [
            'file.max' => 'The document must not be larger than 2 MB.',
        ]);

        $folder = ClientFolder::where('client_id', $client->id)->findOrFail($validated['folder_id']);
        $file = $request->file('file');
        $path = $file->store("client-files/{$client->tenant_id}/{$client->id}/{$folder->id}", 'public');
        $title = ! empty($validated['title']) ? trim($validated['title']) : $file->getClientOriginalName();

        PortalDocument::create([
            'tenant_id' => $client->tenant_id,
            'client_id' => $client->id,
            'folder_id' => $folder->id,
            'uploaded_by' => auth()->id(),
            'title' => $title,
            'file_path' => $path,
            'file_size' => $file->getSize(),
            'mime_type' => $file->getMimeType(),
            'direction' => 'practice_to_client',
            'requires_signature' => $request->boolean('requires_signature'),
        ]);

        if ($folder->shared_with_client) {
            NotificationService::notifyClient(
                $client,
                'shared_file',
                "New File in {$folder->name}",
                "Your accounting team uploaded \"{$title}\" to {$folder->name}.",
                route('portal.documents', ['folder' => $folder->id])
            );
        }

        return back()->with('success', "File \"{$title}\" uploaded to {$folder->name}.");
    }

    public function downloadFile(Client $client, PortalDocument $document)
    {
        abort_unless($document->client_id === $client->id, 404);
        abort_if(! $document->file_path || ! Storage::disk('public')->exists($document->file_path), 404);

        return Storage::disk('public')->response($document->file_path, basename($document->file_path));
    }

    public function deleteFile(Client $client, PortalDocument $document): RedirectResponse
    {
        abort_unless($document->client_id === $client->id, 404);
        if ($document->file_path && Storage::disk('public')->exists($document->file_path)) {
            Storage::disk('public')->delete($document->file_path);
        }
        $document->delete();

        return back()->with('success', 'File deleted.');
    }

    public function downloadAll(Client $client)
    {
        $docs = PortalDocument::where('client_id', $client->id)->with('folder')->get();
        if ($docs->isEmpty()) {
            return back()->withErrors(['files' => 'No files uploaded for this client yet.']);
        }

        $zipPath = storage_path('app/tmp-client-' . $client->id . '-' . time() . '.zip');
        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            abort(500, 'Unable to create zip archive.');
        }

        $added = 0;
        foreach ($docs as $doc) {
            if (! $doc->file_path || ! Storage::disk('public')->exists($doc->file_path)) {
                continue;
            }
            $folderName = $doc->folder?->name ? preg_replace('/[^A-Za-z0-9 _-]/', '', $doc->folder->name) : 'Root';
            $entryName = $folderName . '/' . basename($doc->file_path);
            $zip->addFile(Storage::disk('public')->path($doc->file_path), $entryName);
            $added++;
        }

        $zip->close();

        if ($added === 0) {
            @unlink($zipPath);
            return back()->withErrors(['files' => 'No physical files found to download.']);
        }

        $safeClient = preg_replace('/[^A-Za-z0-9_-]/', '-', $client->company_name);

        return response()->download($zipPath, "{$safeClient}-files.zip")->deleteFileAfterSend(true);
    }
}
