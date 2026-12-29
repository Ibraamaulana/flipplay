<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_catalog_can_filter_by_category_and_rating(): void
    {
        Media::factory()->create([
            'title' => 'Quiet Orbit',
            'slug' => 'quiet-orbit',
            'category' => 'Anime',
            'rating' => 9.2,
        ]);
        Media::factory()->create([
            'title' => 'Low Tide',
            'slug' => 'low-tide',
            'category' => 'Drama',
            'rating' => 7.2,
        ]);

        $this->getJson('/api/v1/media?category=Anime&min_rating=8')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'quiet-orbit');
    }

    public function test_regular_members_cannot_write_creator_media(): void
    {
        $member = User::factory()->create([
            'email' => 'member@example.test',
            'password' => 'member-pass-123',
            'role' => 'member',
        ]);

        $token = $this->postJson('/api/v1/auth/login', [
            'email' => $member->email,
            'password' => 'member-pass-123',
        ])->assertOk()->json('token');

        $this->postJson('/api/v1/creator/media', [
            'title' => 'A New Shelf',
            'category' => 'Anime',
            'release_year' => 2026,
            'genres' => ['Adventure'],
        ], ['Authorization' => 'Bearer '.$token])->assertForbidden();
    }

    public function test_creators_can_add_edit_and_remove_catalog_entries(): void
    {
        $creator = User::factory()->create([
            'email' => 'creator@example.test',
            'password' => 'creator-pass-123',
            'role' => 'creator',
        ]);

        $token = $this->postJson('/api/v1/auth/login', [
            'email' => $creator->email,
            'password' => 'creator-pass-123',
        ])->assertOk()->json('token');
        $headers = ['Authorization' => 'Bearer '.$token];

        $created = $this->postJson('/api/v1/creator/media', [
            'title' => 'The Indigo Workshop',
            'category' => 'Manga',
            'release_year' => 2026,
            'genres' => ['Mystery', 'Slice of Life'],
            'rating' => 8.6,
        ], $headers)->assertCreated()->assertJsonPath('data.slug', 'the-indigo-workshop');

        $mediaId = $created->json('data.id');

        $this->patchJson("/api/v1/creator/media/{$mediaId}", [
            'title' => 'The Indigo Atelier',
        ], $headers)->assertOk()->assertJsonPath('data.slug', 'the-indigo-atelier');

        $this->deleteJson("/api/v1/creator/media/{$mediaId}", [], $headers)->assertOk();
        $this->assertDatabaseMissing('media', ['id' => $mediaId]);
    }
}
