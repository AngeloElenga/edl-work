<?php

namespace Tests\Feature\Organizations;

use App\Enums\OrganizationRole;
use App\Enums\PlatformRole;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

class VerificationTest extends OrganizationTestCase
{
    private User $owner;

    private Organization $organization;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');

        $this->owner = User::factory()->create();
        $this->organization = $this->createOrganization($this->owner, [
            'name' => 'Société Fleuve SARL',
            'registration_type' => 'registered',
            'rccm' => 'CD/KIN/RCCM/24-B-01234',
            'id_nat' => '01-83-N12345K',
        ]);
    }

    private function upload(string $type): int
    {
        return $this->post($this->url($this->organization, 'documents'), [
            'type' => $type,
            'file' => UploadedFile::fake()->create($type.'.pdf', 200, 'application/pdf'),
        ])->assertCreated()->json('data.id');
    }

    public function test_documents_are_stored_privately_and_downloadable_by_authorized_people_only(): void
    {
        $id = $this->upload('rccm');
        $path = $this->organization->documents()->value('path');

        Storage::disk('local')->assertExists($path);
        $this->assertStringNotContainsString('storage', (string) $this->getJson($this->url($this->organization, 'documents'))->getContent());

        $this->get($this->url($this->organization, "documents/{$id}"))->assertOk()->assertDownload('rccm.pdf');

        $recruiter = User::factory()->create();
        $this->addMember($this->organization, $recruiter, OrganizationRole::Recruiter);
        Sanctum::actingAs($recruiter);
        $this->get($this->url($this->organization, "documents/{$id}"))->assertForbidden();

        Sanctum::actingAs(User::factory()->create());
        $this->get($this->url($this->organization, "documents/{$id}"))->assertForbidden();

        Sanctum::actingAs($this->staff(PlatformRole::VerificationAgent));
        $this->get($this->url($this->organization, "documents/{$id}"))->assertOk();
    }

    public function test_only_pdf_and_images_are_accepted(): void
    {
        $this->post($this->url($this->organization, 'documents'), [
            'type' => 'rccm',
            'file' => UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload'),
        ])->assertUnprocessable()->assertJsonValidationErrors(['file']);
    }

    public function test_a_registered_company_needs_rccm_and_id_nat_documents(): void
    {
        $this->upload('rccm');

        $this->postJson($this->url($this->organization, 'verification'))
            ->assertUnprocessable()
            ->assertJsonPath('code', 'documents_missing')
            ->assertJsonPath('errors.documents', ['id_nat']);

        $this->upload('id_nat');

        $this->postJson($this->url($this->organization, 'verification'))
            ->assertOk()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.level', 'registered');
    }

    public function test_an_informal_activity_gets_the_activity_badge_never_the_registered_one(): void
    {
        $artisan = User::factory()->create();
        $organization = $this->createOrganization($artisan, ['name' => 'Papa Jean Plomberie', 'registration_type' => 'informal']);

        $this->postJson($this->url($organization, 'verification'))->assertUnprocessable()->assertJsonPath('code', 'documents_missing');

        $this->post($this->url($organization, 'documents'), [
            'type' => 'activity_proof',
            'file' => UploadedFile::fake()->image('atelier.jpg'),
        ])->assertCreated();
        $this->postJson($this->url($organization, 'verification'))->assertOk()->assertJsonPath('data.level', 'activity');

        Sanctum::actingAs($this->staff(PlatformRole::VerificationAgent));
        $this->postJson('/api/v1/admin/organizations/'.$organization->public_id.'/verification/approve')->assertOk();

        $this->getJson('/api/v1/organizations/'.$organization->slug)
            ->assertJsonPath('data.verified', true)
            ->assertJsonPath('data.verification_badge', 'Activité vérifiée')
            ->assertJsonPath('data.registration_label', 'Activité indépendante ou non immatriculée');
    }

    public function test_a_verification_agent_approves_a_registered_company(): void
    {
        $this->upload('rccm');
        $this->upload('id_nat');
        $this->postJson($this->url($this->organization, 'verification'))->assertOk();

        $agent = $this->staff(PlatformRole::VerificationAgent);
        Sanctum::actingAs($agent);

        $this->getJson('/api/v1/admin/organizations/verifications')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Société Fleuve SARL');

        $this->getJson('/api/v1/admin/organizations/'.$this->organization->public_id)
            ->assertOk()
            ->assertJsonCount(2, 'data.documents');

        $this->postJson('/api/v1/admin/organizations/'.$this->organization->public_id.'/verification/approve', ['note' => 'RCCM conforme'])->assertOk();

        $fresh = $this->organization->fresh();
        $this->assertTrue($fresh->isVerified());
        $this->assertSame($agent->id, $fresh->verified_by);
        $this->assertSame(2, $fresh->documents()->where('status', 'accepted')->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'organization.verified', 'actor_id' => $agent->id]);

        $this->getJson('/api/v1/organizations/'.$this->organization->slug)
            ->assertJsonPath('data.verification_badge', 'Entreprise immatriculée vérifiée');
    }

    public function test_a_rejection_requires_a_reason_shown_to_the_organization(): void
    {
        $this->upload('rccm');
        $this->upload('id_nat');
        $this->postJson($this->url($this->organization, 'verification'))->assertOk();

        Sanctum::actingAs($this->staff(PlatformRole::VerificationAgent));
        $url = '/api/v1/admin/organizations/'.$this->organization->public_id.'/verification/reject';
        $this->postJson($url, ['reason' => 'court'])->assertUnprocessable();
        $this->postJson($url, ['reason' => 'Le RCCM fourni est illisible, merci de le renvoyer.'])->assertOk();

        Sanctum::actingAs($this->owner);
        $this->getJson($this->url($this->organization, 'manage'))
            ->assertJsonPath('data.verification.status', 'rejected')
            ->assertJsonPath('data.verification.note', 'Le RCCM fourni est illisible, merci de le renvoyer.');
    }

    public function test_documents_are_locked_while_a_verification_is_pending(): void
    {
        $id = $this->upload('rccm');
        $this->upload('id_nat');
        $this->postJson($this->url($this->organization, 'verification'))->assertOk();

        $this->deleteJson($this->url($this->organization, "documents/{$id}"))->assertStatus(409);
        $this->postJson($this->url($this->organization, 'verification'))->assertStatus(409);
    }

    public function test_moderators_cannot_verify_and_members_cannot_reach_the_queue(): void
    {
        Sanctum::actingAs($this->staff(PlatformRole::Moderator));
        $this->getJson('/api/v1/admin/organizations/verifications')->assertForbidden();

        Sanctum::actingAs($this->owner);
        $this->getJson('/api/v1/admin/organizations/verifications')->assertForbidden();
    }

    public function test_an_admin_can_suspend_and_reactivate_with_a_reason(): void
    {
        $admin = $this->staff(PlatformRole::Admin);
        Sanctum::actingAs($admin);
        $base = '/api/v1/admin/organizations/'.$this->organization->public_id;

        $this->postJson($base.'/suspend', ['reason' => 'Offres frauduleuses signalées'])->assertOk();
        $this->getJson('/api/v1/organizations/'.$this->organization->slug)->assertNotFound();

        $this->postJson($base.'/reactivate', ['reason' => 'Contrôle terminé'])->assertOk();
        $this->getJson('/api/v1/organizations/'.$this->organization->slug)->assertOk();

        Sanctum::actingAs($this->staff(PlatformRole::VerificationAgent));
        $this->postJson($base.'/suspend', ['reason' => 'Je tente ma chance'])->assertForbidden();
    }

    public function test_logo_upload(): void
    {
        $this->post($this->url($this->organization, 'logo'), ['logo' => UploadedFile::fake()->image('logo.png', 200, 200)])
            ->assertOk()
            ->assertJsonStructure(['data' => ['logo_url']]);

        Storage::disk('public')->assertExists($this->organization->fresh()->logo_path);
    }
}
