<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CollectionsApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_members_can_manage_only_their_own_shelf_and_duplicates_are_rejected(): void
    {
        $owner = User::factory()->create([
            'email' => 'owner@example.test',
            'password' => 'owner-pass-123',
        ]);
        $other = User::factory()->create();
        $ownerMember = Member::factory()->create(['user_id' => $owner->id]);
        $otherMember = Member::factory()->create(['user_id' => $other->id]);
        $media = Media::factory()->create();

        $token = $this->postJson('/api/v1/auth/login', [
            'email' => $owner->email,
            'password' => 'owner-pass-123',
        ])->assertOk()->json('token');
        $headers = ['Authorization' => 'Bearer '.$token];

        $this->postJson("/api/v1/members/{$ownerMember->id}/shelf", [
            'media_id' => $media->id,
        ], $headers)->assertCreated();

        $this->postJson("/api/v1/members/{$ownerMember->id}/shelf", [
            'media_id' => $media->id,
        ], $headers)->assertStatus(409);

        $this->getJson("/api/v1/members/{$otherMember->id}/shelf", $headers)->assertForbidden();
    }
}
