<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_a_member_and_login_session_can_be_revoked(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Rana Putri',
            'email' => 'rana@example.test',
            'password' => 'strong-pass-123',
            'password_confirmation' => 'strong-pass-123',
        ])->assertCreated()
            ->assertJsonPath('user.role', 'member')
            ->assertJsonPath('user.member.name', 'Rana Putri');

        $this->assertDatabaseHas('members', ['name' => 'Rana Putri']);

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'rana@example.test',
            'password' => 'strong-pass-123',
        ])->assertOk()->assertJsonPath('token_type', 'Bearer');

        $headers = ['Authorization' => 'Bearer '.$login->json('token')];

        $this->getJson('/api/v1/auth/me', $headers)
            ->assertOk()
            ->assertJsonPath('user.email', 'rana@example.test');

        $this->postJson('/api/v1/auth/logout', [], $headers)->assertOk();
        $this->getJson('/api/v1/auth/me', $headers)->assertUnauthorized();
    }

    public function test_login_rejects_an_incorrect_password(): void
    {
        User::factory()->create(['email' => 'reader@example.test']);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'reader@example.test',
            'password' => 'not-the-password',
        ])->assertUnauthorized();
    }
}
