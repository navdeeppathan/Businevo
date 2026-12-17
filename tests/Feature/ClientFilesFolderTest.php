<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ClientFolder;
use App\Models\ClientPortalUser;
use App\Models\PortalDocument;
use App\Models\Tenant;
use App\Models\User;
use App\Services\ClientPortalProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ClientFilesFolderTest extends TestCase
{
    use RefreshDatabase;

    public function test_engager_style_client_folders_upload_sharing_zip_and_portal_sync(): void
    {
        Mail::fake();
        Storage::fake('public');

        $tenant = Tenant::create(['name' => 'Folder Practice', 'slug' => 'folder-practice', 'status' => 'active']);
        $staff = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Practice Admin',
            'email' => 'admin@folders.test',
            'password' => bcrypt('password123'),
            'role' => 'owner',
            'is_active' => true,
        ]);

        $client = Client::withoutGlobalScope('tenant')->create([
            'tenant_id' => $tenant->id,
            'manager_id' => $staff->id,
            'business_type' => 'Limited Company',
            'company_name' => 'Nexteck Limited',
            'contact_name' => 'Jane Director',
            'contact_email' => 'jane@nexteck.test',
            'status' => 'active',
        ]);
        app(ClientPortalProvisioner::class)->provisionAndSendWelcome($client);

        // 1. Opening Client Hub Files auto-creates all 11 default folders
        $this->actingAs($staff)
            ->get("/app/clients/hub/{$client->id}/files")
            ->assertOk()
            ->assertSee('Accountancy Bills')
            ->assertSee('Client Uploads')
            ->assertSee('VAT')
            ->assertSee('Workings');

        $this->assertSame(11, ClientFolder::withoutGlobalScope('tenant')->where('client_id', $client->id)->count());

        $vatFolder = ClientFolder::withoutGlobalScope('tenant')->where('client_id', $client->id)->where('name', 'VAT')->firstOrFail();
        $archiveFolder = ClientFolder::withoutGlobalScope('tenant')->where('client_id', $client->id)->where('name', 'Archive')->firstOrFail();
        $uploadsFolder = ClientFolder::withoutGlobalScope('tenant')->where('client_id', $client->id)->where('name', 'Client Uploads')->firstOrFail();

        // 2. Staff creates sub-folder inside VAT and uploads a file
        $this->actingAs($staff)->post("/app/clients/{$client->id}/files/folders", [
            'parent_id' => $vatFolder->id,
            'name' => '2026 Q1',
        ])->assertRedirect();

        $this->actingAs($staff)->post("/app/clients/{$client->id}/files/upload", [
            'folder_id' => $vatFolder->id,
            'title' => 'Q1 VAT Return',
            'file' => UploadedFile::fake()->create('q1-vat.pdf', 200, 'application/pdf'),
        ])->assertRedirect();

        // Also upload internal file into Archive (not shared)
        $this->actingAs($staff)->post("/app/clients/{$client->id}/files/upload", [
            'folder_id' => $archiveFolder->id,
            'title' => 'Internal Working Paper',
            'file' => UploadedFile::fake()->create('internal.pdf', 150, 'application/pdf'),
        ])->assertRedirect();

        // 3. Restrict top-level folders blocks creating new root folder
        $this->actingAs($staff)->post("/app/clients/{$client->id}/files/restrict")->assertRedirect();
        $this->actingAs($staff)->post("/app/clients/{$client->id}/files/folders", [
            'name' => 'Blocked Root Folder',
        ])->assertSessionHasErrors('folder');

        // 4. Download all files as ZIP
        $this->actingAs($staff)
            ->get("/app/clients/{$client->id}/files-zip")
            ->assertOk();

        // 5. Client Portal sees shared VAT folder, NOT internal Archive folder
        $portalUser = ClientPortalUser::where('client_id', $client->id)->firstOrFail();
        $this->actingAs($portalUser, 'client_portal');

        $this->get('/portal/documents')
            ->assertOk()
            ->assertSee('VAT')
            ->assertSee('Client Uploads')
            ->assertDontSee('Archive');

        $internalDoc = PortalDocument::withoutGlobalScope('tenant')->where('folder_id', $archiveFolder->id)->firstOrFail();
        $this->get("/portal/documents/files/{$internalDoc->id}/download")->assertForbidden();

        // Client uploads into Client Uploads -> Firm gets notification
        $this->post("/portal/documents/folders/{$uploadsFolder->id}/upload", [
            'title' => 'Bank Statement Jan',
            'file' => UploadedFile::fake()->create('bank.pdf', 180, 'application/pdf'),
        ])->assertRedirect();

        $this->assertDatabaseHas('app_notifications', [
            'client_id' => $client->id,
            'audience' => 'firm',
            'type' => 'portal_file_uploaded',
        ]);
    }
}
