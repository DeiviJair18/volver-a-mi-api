<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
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

    public function test_google_auth_creates_user_links_existing_email_and_validates_token(): void
    {
        config(['services.google.client_id' => 'expected-client-id.apps.googleusercontent.com']);

        $this->getJson('/api/auth/config')
            ->assertOk()
            ->assertJsonPath('google_client_id', 'expected-client-id.apps.googleusercontent.com');

        $existingUser = User::factory()->create([
            'name' => 'Sofía Normal',
            'email' => 'sofia.existente@example.com',
            'password' => 'Password123!',
            'google_id' => null,
        ]);

        Http::fake([
            'https://oauth2.googleapis.com/tokeninfo*' => Http::sequence()
                ->push(['error_description' => 'Invalid Value'], 400)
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
                ], 200)
                ->push([
                    'sub' => 'google-sub-existing-777',
                    'email' => 'sofia.existente@example.com',
                    'name' => 'Sofía Google',
                    'picture' => 'https://example.com/sofia.jpg',
                    'aud' => 'expected-client-id.apps.googleusercontent.com',
                ], 200),
        ]);

        // 1) Token rejected by Google tokeninfo -> 401
        $this->postJson('/api/auth/google', [
            'id_token' => 'expired-or-invalid-token',
        ])->assertUnauthorized();

        // 2) Mismatched audience -> 401
        $this->postJson('/api/auth/google', [
            'id_token' => 'fake-token-wrong-aud',
            'consent_accepted' => true,
        ])->assertUnauthorized();

        // 3) Valid token for new account -> creates user with consent_accepted_at and returns { token, token_type, user }
        $this->postJson('/api/auth/google', [
            'id_token' => 'fake-token-new-user',
        ])
            ->assertOk()
            ->assertJsonStructure([
                'token',
                'token_type',
                'user' => ['id', 'name', 'email', 'role', 'avatar_url', 'days_since_start', 'days_until_start', 'has_onboarding'],
            ])
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.email', 'carlos.google@example.com')
            ->assertJsonPath('user.avatar_url', 'https://example.com/carlos.jpg');

        $newUser = User::where('google_id', 'google-sub-999')->firstOrFail();
        $this->assertNull($newUser->password);
        $this->assertNotNull($newUser->consent_accepted_at);

        // 4) Valid token for existing email -> links google_id without duplicating user
        $usersBefore = User::count();
        $this->postJson('/api/auth/google', [
            'id_token' => 'fake-token-existing-email',
            'consent_accepted' => true,
        ])
            ->assertOk()
            ->assertJsonPath('user.id', $existingUser->id)
            ->assertJsonPath('user.email', 'sofia.existente@example.com')
            ->assertJsonPath('user.avatar_url', 'https://example.com/sofia.jpg');

        $this->assertSame($usersBefore, User::count());
        $this->assertSame('google-sub-existing-777', $existingUser->fresh()->google_id);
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

    public function test_user_can_upload_profile_avatar(): void
    {
        Storage::fake('public');

        $user = User::factory()->create(['avatar_url' => null]);
        Sanctum::actingAs($user);

        // Minimal valid 1x1 PNG (does not require PHP GD extension)
        $pngBytes = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=',
        );
        $file = UploadedFile::fake()->createWithContent('mi-foto.png', (string) $pngBytes);

        $response = $this->post('/api/auth/avatar', [
            'avatar' => $file,
        ], ['Accept' => 'application/json']);

        $response
            ->assertOk()
            ->assertJsonPath('id', $user->id);

        $avatarUrl = (string) $response->json('avatar_url');
        $this->assertStringContainsString('/storage/avatars/', $avatarUrl);

        $storedRelative = 'avatars/'.basename($avatarUrl);
        Storage::disk('public')->assertExists($storedRelative);
    }
}
