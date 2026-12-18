<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_login_access_me_and_logout(): void
    {
        $registerResponse = $this->postJson('/api/auth/register', [
            'name' => 'Elena Torres',
            'email' => 'elena@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'consent_accepted' => true,
        ]);

        $registerResponse
            ->assertCreated()
            ->assertJsonStructure([
                'token',
                'token_type',
                'user' => ['id', 'name', 'email', 'days_since_start', 'has_onboarding'],
            ])
            ->assertJsonPath('user.email', 'elena@example.com')
            ->assertJsonPath('user.has_onboarding', false)
            ->assertJsonPath('user.days_since_start', null);

        // Wrong password returns 401
        $this->postJson('/api/auth/login', [
            'email' => 'elena@example.com',
            'password' => 'WrongPass999!',
        ])->assertUnauthorized();

        // Correct login returns 200 and token
        $loginResponse = $this->postJson('/api/auth/login', [
            'email' => 'elena@example.com',
            'password' => 'Password123!',
        ]);

        $loginResponse
            ->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.name', 'Elena Torres');

        $token = $loginResponse->json('token');

        // Set journey_start_date to verify days_since_start on /api/auth/me
        $user = User::where('email', 'elena@example.com')->firstOrFail();
        $user->update([
            'journey_start_date' => now()->subDays(9)->toDateString(),
            'onboarding_completed_at' => now(),
        ]);

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('email', 'elena@example.com')
            ->assertJsonPath('days_since_start', 10)
            ->assertJsonPath('has_onboarding', true);

        // Logout revokes token
        $this->withToken($token)
            ->postJson('/api/auth/logout')
            ->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 1); // Only the register token remains
    }

    public function test_unauthenticated_api_request_always_returns_json_401(): void
    {
        $response = $this->get('/api/auth/me');

        $response
            ->assertUnauthorized()
            ->assertHeader('content-type', 'application/json')
            ->assertJsonStructure(['message']);
    }

    public function test_google_auth_creates_user_and_verifies_audience(): void
    {
        config(['services.google.client_id' => 'expected-client-id.apps.googleusercontent.com']);

        Http::fake([
            'https://oauth2.googleapis.com/tokeninfo*' => Http::sequence()
                ->push([
                    'sub' => 'google-sub-999',
                    'email' => 'carlos.google@example.com',
                    'name' => 'Carlos Google',
                    'picture' => 'https://example.com/carlos.jpg',
                    'aud' => 'wrong-client-id',
                ], 200)
                ->push([
                    'sub' => 'google-sub-999',
                    'email' => 'carlos.google@example.com',
                    'name' => 'Carlos Google',
                    'picture' => 'https://example.com/carlos.jpg',
                    'aud' => 'expected-client-id.apps.googleusercontent.com',
                ], 200),
        ]);

        // Mismatched audience rejected with 401
        $this->postJson('/api/auth/google', [
            'id_token' => 'fake-token-1',
            'consent_accepted' => true,
        ])->assertUnauthorized();

        // Matching audience creates Google-only user (password null)
        $this->postJson('/api/auth/google', [
            'id_token' => 'fake-token-2',
            'consent_accepted' => true,
        ])
            ->assertOk()
            ->assertJsonPath('user.email', 'carlos.google@example.com')
            ->assertJsonPath('user.avatar_url', 'https://example.com/carlos.jpg');

        $user = User::where('google_id', 'google-sub-999')->firstOrFail();
        $this->assertNull($user->password);
        $this->assertNotNull($user->consent_accepted_at);
    }

    public function test_delete_account_cascades_user_data(): void
    {
        $user = User::factory()->create();
        $user->userContext()->create(['raw_story' => 'Historia temporal']);
        $user->posts()->create(['content' => 'Post temporal']);
        $token = $user->createToken('mobile-app')->plainTextToken;

        $this->withToken($token)
            ->deleteJson('/api/auth/account')
            ->assertOk();

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseCount('user_contexts', 0);
        $this->assertDatabaseCount('posts', 0);
    }
}
