<?php

namespace Tests\Feature;

use App\Mail\EngagementLetterMail;
use App\Models\Client;
use App\Models\ClientPortalUser;
use App\Models\EngagementLetter;
use App\Models\Tenant;
use App\Models\User;
use App\Services\ClientPortalProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EngagementLetterPdfAndSignatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_engagement_letter_pdf_email_and_three_signature_modes(): void
    {
        Mail::fake();
        Storage::fake('public');

        $tenant = Tenant::create(['name' => 'Sign Practice', 'slug' => 'sign-practice', 'status' => 'active']);
        $owner = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Partner',
            'email' => 'partner@sign.test',
            'password' => bcrypt('password123'),
            'role' => 'owner',
            'is_active' => true,
        ]);

        $client = Client::withoutGlobalScope('tenant')->create([
            'tenant_id' => $tenant->id,
            'manager_id' => $owner->id,
            'business_type' => 'Limited Company',
            'company_name' => 'Sign Client Ltd',
            'contact_name' => 'Bob Signer',
            'contact_email' => 'bob@signclient.test',
            'status' => 'active',
        ]);
        app(ClientPortalProvisioner::class)->provisionAndSendWelcome($client);
        $portalUser = ClientPortalUser::where('client_id', $client->id)->firstOrFail();

        // 1. Staff sends a special Engagement Letter -> emails PDF + creates letter
        $this->actingAs($owner)->post('/app/letters', [
            'client_id' => $client->id,
            'type' => 'engagement',
            'title' => '2026 Engagement Agreement',
            'body_html' => '<p>Please sign this engagement agreement.</p>',
        ])->assertRedirect();

        $letter1 = EngagementLetter::withoutGlobalScope('tenant')->where('client_id', $client->id)->firstOrFail();

        Mail::assertSent(EngagementLetterMail::class, function (EngagementLetterMail $mail) use ($client, $letter1) {
            return $mail->hasTo($client->contact_email)
                && $mail->letter->id === $letter1->id
                && count($mail->attachments()) === 1
                && str_starts_with($mail->pdfBytes, '%PDF');
        });

        // 2. Mode A: Drawn Signature (Cursor Canvas PNG base64) via Client Portal
        $tinyPngBase64 = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';
        $this->actingAs($portalUser, 'client_portal')
            ->post("/portal/agreements/{$letter1->id}/sign", [
                'signed_by' => 'Bob Signer',
                'signature_type' => 'drawn',
                'signature_drawn' => $tinyPngBase64,
                'agree_terms' => '1',
            ])->assertRedirect();

        $letter1->refresh();
        $this->assertSame('signed', $letter1->status);
        $this->assertSame('drawn', $letter1->signature_type);
        $this->assertSame($tinyPngBase64, $letter1->signature_data);

        // Signed PDF downloads cleanly from Portal, Staff, and Public link
        $this->actingAs($portalUser, 'client_portal')
            ->get("/portal/agreements/{$letter1->id}/pdf")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs($owner)
            ->get("/app/letters/{$letter1->id}/pdf")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->get("/sign/{$letter1->signing_token}/pdf")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        // 3. Mode B: Uploaded Signature Image via Public /sign/{token}
        $letter2 = EngagementLetter::withoutGlobalScope('tenant')->create([
            'tenant_id' => $tenant->id,
            'client_id' => $client->id,
            'type' => 'engagement',
            'reference' => 'LOE-2026-UPLD',
            'title' => 'Upload Sig Letter',
            'body_html' => '<p>Sign with uploaded image.</p>',
            'status' => 'sent',
            'sent_at' => now(),
        ]);

        $this->post("/sign/{$letter2->signing_token}", [
            'signed_by' => 'Bob Signer',
            'signature_type' => 'uploaded',
            'signature_image' => UploadedFile::fake()->image('sig.png', 200, 80),
            'agree_terms' => '1',
        ])->assertRedirect();

        $letter2->refresh();
        $this->assertSame('signed', $letter2->status);
        $this->assertSame('uploaded', $letter2->signature_type);
        $this->assertTrue(Storage::disk('public')->exists($letter2->signature_data));
        $this->get("/sign/{$letter2->signing_token}/pdf")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }
}
