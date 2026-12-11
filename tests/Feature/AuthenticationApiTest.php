<?php

namespace Tests\Feature;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AuthenticationApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('central_auth.base_url', 'https://central-auth.example/api/v1');
        config()->set('central_auth.client_id', 'client_test');
        config()->set('central_auth.client_secret', 'secret_test');
    }

    public function test_login_is_forwarded_with_confidential_client_credentials(): void
    {
        Http::fake([
            'https://central-auth.example/api/v1/auth/login' => Http::response([
                'access_token' => 'at_test',
                'refresh_token' => 'rt_test',
                'user' => ['id' => 1],
            ]),
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'ada@example.com',
            'password' => 'LongSecurePass123',
        ]);

        $response->assertOk()->assertJsonPath('access_token', 'at_test');
        Http::assertSent(fn (Request $request) => $request->hasHeader('X-Client-Id', 'client_test')
            && $request->hasHeader('X-Client-Secret', 'secret_test')
            && $request->data() === [
                'email' => 'ada@example.com',
                'password' => 'LongSecurePass123',
            ]);
    }

    public function test_signup_forwards_password_confirmation(): void
    {
        Http::fake([
            'https://central-auth.example/api/v1/auth/signup' => Http::response([
                'access_token' => 'at_test',
                'refresh_token' => 'rt_test',
                'user' => ['id' => 1],
            ], 201),
        ]);

        $response = $this->postJson('/api/v1/auth/signup', [
            'first_name' => 'Ada',
            'last_name' => 'Lovelace',
            'email' => 'ada@example.com',
            'password' => 'LongSecurePass123',
            'password_confirmation' => 'LongSecurePass123',
        ]);

        $response->assertCreated();
        Http::assertSent(fn (Request $request) => $request->url() === 'https://central-auth.example/api/v1/auth/signup'
            && $request->data()['password_confirmation'] === 'LongSecurePass123');
    }

    public function test_invalid_login_input_is_rejected_before_forwarding(): void
    {
        Http::preventStrayRequests();

        $this->postJson('/api/v1/auth/login', [
            'email' => 'not-an-email',
            'password' => '',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);

        Http::assertNothingSent();
    }

    public function test_two_factor_challenge_status_is_preserved(): void
    {
        Http::fake([
            'https://central-auth.example/api/v1/auth/login' => Http::response([
                'message' => 'A two-factor challenge is required.',
                'two_factor' => [
                    'challenge_token' => '2fa_test',
                    'method' => 'email',
                    'expires_in' => 300,
                ],
            ], 202),
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'ada@example.com',
            'password' => 'LongSecurePass123',
        ])->assertStatus(202)
            ->assertJsonPath('two_factor.challenge_token', '2fa_test');
    }

    public function test_protected_endpoint_requires_an_access_token(): void
    {
        $this->getJson('/api/v1/auth/me')
            ->assertUnauthorized()
            ->assertJsonPath('error', 'missing_token');
    }

    public function test_invalid_upstream_token_is_not_reported_as_an_outage(): void
    {
        Http::fake([
            'https://central-auth.example/api/v1/auth/me' => Http::response([
                'message' => 'Invalid token.',
            ], 401),
        ]);

        $this->withToken('invalid-token')
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized()
            ->assertJsonPath('error', 'invalid_token');
    }

    public function test_upstream_server_error_is_reported_as_unavailable(): void
    {
        Http::fake([
            'https://central-auth.example/api/v1/auth/me' => Http::response([
                'message' => 'Database unavailable.',
            ], 503),
        ]);

        $this->withToken('access-token')
            ->getJson('/api/v1/auth/me')
            ->assertStatus(502)
            ->assertJsonPath('error', 'central_auth_unavailable');
    }

    public function test_upstream_connection_failure_is_reported_as_unavailable(): void
    {
        Http::fake(function () {
            throw new ConnectionException('Connection timed out.');
        });

        $this->withToken('access-token')
            ->getJson('/api/v1/auth/me')
            ->assertStatus(502)
            ->assertJsonPath('error', 'central_auth_unavailable');
    }

    public function test_request_id_is_preserved_and_forwarded(): void
    {
        Http::fake([
            'https://central-auth.example/api/v1/auth/login' => Http::response(['ok' => true]),
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'ada@example.com',
            'password' => 'LongSecurePass123',
        ], ['X-Request-ID' => 'mobile-req-123']);

        $response
            ->assertOk()
            ->assertHeader('X-Request-ID', 'mobile-req-123')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        Http::assertSent(fn (Request $request) => $request->hasHeader('X-Request-ID', 'mobile-req-123'));
    }
}
