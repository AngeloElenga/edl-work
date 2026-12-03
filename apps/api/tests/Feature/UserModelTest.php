<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\EdlId;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_edl_id_and_public_id_are_generated_on_creation(): void
    {
        $user = User::factory()->create();

        $this->assertTrue(EdlId::isValid($user->edl_id));
        $this->assertTrue(\Illuminate\Support\Str::isUuid($user->public_id));
        $this->assertIsInt($user->id);
    }

    public function test_edl_ids_are_unique_across_users(): void
    {
        $ids = User::factory()->count(50)->create()->pluck('edl_id');

        $this->assertCount(50, $ids->unique());
    }

    public function test_edl_id_cannot_be_changed(): void
    {
        $user = User::factory()->create();

        $this->expectException(\LogicException::class);
        $user->forceFill(['edl_id' => 'EDL-2222-2222'])->save();
    }

    public function test_email_is_lowercased_and_phone_normalized(): void
    {
        $user = User::factory()->create(['email' => '  Grace.Mbuyi@Example.COM ', 'phone' => '081 234 56 78']);

        $this->assertSame('grace.mbuyi@example.com', $user->email);
        $this->assertSame('+243812345678', $user->phone);
    }

    public function test_an_account_may_exist_with_phone_only_and_no_password(): void
    {
        $user = User::factory()->create(['email' => null, 'password' => null]);

        $this->assertNull($user->email);
        $this->assertNotNull($user->phone);
    }
}
