<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Token;
use Tests\TestCase;

class ApiAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $this->assertNotFalse($key);
        $this->assertTrue(openssl_pkey_export($key, $privateKey));
        $details = openssl_pkey_get_details($key);
        $this->assertIsArray($details);

        config(['passport.private_key' => $privateKey, 'passport.public_key' => $details['key']]);
    }

    public function test_all_api_routes_require_authentication_even_without_an_accept_header(): void
    {
        foreach (Route::getRoutes() as $route) {
            if (! str_starts_with($route->uri(), 'api/v1/')) {
                continue;
            }

            $url = '/'.preg_replace('/\{[^}]+\}/', '1', $route->uri());
            foreach (array_diff($route->methods(), ['HEAD']) as $method) {
                $this->call($method, $url)->assertUnauthorized()->assertHeader('Content-Type', 'application/json');
            }
        }

        $this->withToken('invalid')->getJson('/api/v1/events')->assertUnauthorized();
    }

    public function test_admin_api_key_can_be_used_and_revoked_and_role_changes_take_effect(): void
    {
        app(ClientRepository::class)->createPersonalAccessGrantClient('API keys', 'users');
        $admin = User::factory()->create(['role' => 'Admin']);
        $nonAdmin = User::factory()->create();

        $this->assertSame(1, Artisan::call('api-key:create', ['user' => $nonAdmin->id, 'name' => 'denied']));
        $this->assertSame(0, Artisan::call('api-key:create', ['user' => $admin->id, 'name' => 'integration']));
        preg_match('/API key \\(shown once\\): (\\S+)/', Artisan::output(), $matches);
        $this->assertArrayHasKey(1, $matches);
        $key = $matches[1];
        $token = Token::where('name', 'integration')->firstOrFail();
        $this->assertNotSame($key, $token->id);
        $this->assertTrue($token->expires_at->between(now()->addDays(89), now()->addDays(91)));

        $this->withToken($key)->getJson('/api/v1/events')->assertOk();
        $admin->update(['role' => 'User']);
        Auth::forgetGuards();
        $this->withToken($key)->getJson('/api/v1/events')->assertForbidden();
        $admin->update(['role' => 'Admin']);
        Auth::forgetGuards();
        $this->withToken($key)->getJson('/api/v1/events')->assertOk();

        $this->assertSame(0, Artisan::call('api-key:revoke', ['token' => $token->id]));
        Auth::forgetGuards();
        $this->withToken($key)->getJson('/api/v1/events')->assertUnauthorized();
        $this->assertSame(1, Artisan::call('api-key:revoke', ['token' => 'missing']));
    }

    public function test_admin_can_authorize_a_pkce_client_and_use_its_access_token(): void
    {
        $admin = User::factory()->create(['role' => 'Admin', 'password' => 'correct-password']);
        $client = app(ClientRepository::class)->createAuthorizationCodeGrantClient(
            'Example client', ['https://client.example/callback'], false
        );
        $verifier = str_repeat('a', 64);
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

        $this->post('/login', ['email' => $admin->email, 'password' => 'correct-password'])
            ->assertRedirect('/');
        $this->get('/oauth/authorize?'.http_build_query([
            'client_id' => $client->id,
            'redirect_uri' => 'https://client.example/callback',
            'response_type' => 'code',
            'state' => 'test-state',
            'code_challenge' => $challenge,
            'code_challenge_method' => 'S256',
        ]))->assertOk()->assertSee('full administrator access');
        $response = $this->post('/oauth/authorize', [
            'client_id' => $client->id,
            'state' => 'test-state',
            'auth_token' => session('authToken'),
        ])->assertRedirect();
        parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);
        $this->assertSame('test-state', $query['state']);

        $this->postJson('/oauth/token', [
            'grant_type' => 'authorization_code',
            'client_id' => $client->id,
            'redirect_uri' => 'https://client.example/callback',
            'code_verifier' => str_repeat('b', 64),
            'code' => $query['code'],
        ])->assertBadRequest()->assertJsonPath('error', 'invalid_grant');

        $tokenResponse = $this->postJson('/oauth/token', [
            'grant_type' => 'authorization_code',
            'client_id' => $client->id,
            'redirect_uri' => 'https://client.example/callback',
            'code_verifier' => $verifier,
            'code' => $query['code'],
        ])->assertOk()->assertJsonStructure(['access_token', 'refresh_token']);
        $this->assertLessThanOrEqual(3600, $tokenResponse->json('expires_in'));
        $this->postJson('/oauth/token', [
            'grant_type' => 'authorization_code',
            'client_id' => $client->id,
            'redirect_uri' => 'https://client.example/callback',
            'code_verifier' => $verifier,
            'code' => $query['code'],
        ])->assertBadRequest()->assertJsonPath('error', 'invalid_grant');

        Auth::forgetGuards();
        $this->withToken($tokenResponse->json('access_token'))->getJson('/api/v1/events')->assertOk();
        $this->assertSame(0, Artisan::call('oauth-client:revoke', ['client' => $client->id]));
        Auth::forgetGuards();
        $this->withToken($tokenResponse->json('access_token'))->getJson('/api/v1/events')->assertUnauthorized();
        $this->postJson('/oauth/token', [
            'grant_type' => 'refresh_token',
            'client_id' => $client->id,
            'refresh_token' => $tokenResponse->json('refresh_token'),
        ])->assertBadRequest()->assertJsonPath('error', 'invalid_grant');
    }

    public function test_local_login_accepts_both_roles_and_logout_ends_the_session(): void
    {
        foreach (['User', 'Admin'] as $role) {
            $user = User::factory()->create(['role' => $role, 'password' => 'correct-password']);

            $this->post('/login', ['email' => $user->email, 'password' => 'correct-password'])
                ->assertRedirect('/');
            $this->assertAuthenticatedAs($user);
            $this->get('/')->assertOk()->assertSeeText("Signed in as {$user->name} ({$role})")
                ->assertSee('Sign out');
            $this->post('/logout')->assertRedirect('/');
            $this->assertGuest();
        }
    }

    public function test_local_login_rejects_invalid_passwords(): void
    {
        $user = User::factory()->create(['password' => 'correct-password']);

        $this->post('/login', ['email' => $user->email, 'password' => 'incorrect'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_regular_users_cannot_authorize_oauth_clients_or_access_admin_web_routes(): void
    {
        $user = User::factory()->create(['password' => 'correct-password']);
        $client = app(ClientRepository::class)->createAuthorizationCodeGrantClient(
            'Example client', ['https://client.example/callback'], false
        );
        $url = '/oauth/authorize?'.http_build_query([
            'client_id' => $client->id,
            'redirect_uri' => 'https://client.example/callback',
            'response_type' => 'code',
            'state' => 'test-state',
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', str_repeat('a', 64), true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
        ]);

        $this->get($url)->assertRedirect('/login');
        $this->post('/login', ['email' => $user->email, 'password' => 'correct-password'])
            ->assertRedirectContains('/oauth/authorize?');
        $this->get($url)->assertForbidden();
        $this->post('/oauth/authorize')->assertForbidden();
        $this->post('/associations/test')->assertForbidden();
    }

    public function test_demoted_admin_cannot_approve_an_existing_oauth_request(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        $client = app(ClientRepository::class)->createAuthorizationCodeGrantClient(
            'Example client', ['https://client.example/callback'], false
        );
        $this->actingAs($admin)->get('/oauth/authorize?'.http_build_query([
            'client_id' => $client->id,
            'redirect_uri' => 'https://client.example/callback',
            'response_type' => 'code',
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', str_repeat('a', 64), true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
        ]))->assertOk();

        $admin->update(['role' => 'User']);
        $this->post('/oauth/authorize', [
            'client_id' => $client->id,
            'auth_token' => session('authToken'),
        ])->assertForbidden();
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', ['email' => 'unknown@example.com', 'password' => 'wrong'])
                ->assertSessionHasErrors('email');
        }

        $this->post('/login', ['email' => 'unknown@example.com', 'password' => 'wrong'])
            ->assertTooManyRequests();
    }
}
