<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLoggerTest extends TestCase
{
    use RefreshDatabase;

    public function test_sensitive_action_is_recorded_with_actor_subject_values_and_reason(): void
    {
        $admin = User::factory()->create();
        $target = User::factory()->create();

        $log = app(AuditLogger::class)->log(
            action: 'user.suspended',
            subject: $target,
            actor: $admin,
            oldValues: ['status' => 'active', 'password' => 'secret'],
            newValues: ['status' => 'suspended'],
            reason: 'Faux profil signalé',
        );

        $this->assertSame($admin->id, $log->actor_id);
        $this->assertTrue($log->subject->is($target));
        $this->assertSame('[masqué]', $log->old_values['password']);
        $this->assertSame('suspended', $log->new_values['status']);
        $this->assertSame('Faux profil signalé', $log->reason);
    }

    public function test_audit_entries_cannot_be_modified_or_deleted(): void
    {
        $log = app(AuditLogger::class)->log('test.action');

        try {
            $log->update(['action' => 'autre']);
            $this->fail('La modification aurait dû être refusée.');
        } catch (\LogicException) {
        }

        $this->expectException(\LogicException::class);
        $log->delete();
    }
}
