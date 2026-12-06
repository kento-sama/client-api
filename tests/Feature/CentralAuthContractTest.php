<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Modules\Authentication\Services\AuthenticationService;
use Modules\Users\Services\UsersService;
use Tests\TestCase;

class CentralAuthContractTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('central_auth.base_url', 'https://central-auth.example/api/v1');
        config()->set('central_auth.client_id', 'client_test');
        config()->set('central_auth.client_secret', 'secret_test');
    }

    public function test_authentication_gateway_uses_central_auth_route_contract(): void
    {
        Http::fake([
            '*' => Http::response(['ok' => true]),
        ]);

        $authentication = app(AuthenticationService::class);

        $authentication->client();
        $authentication->signup(['email' => 'ada@example.com']);
        $authentication->login(['email' => 'ada@example.com', 'password' => 'StrongPass123']);
        $authentication->refresh(['refresh_token' => 'refresh_test']);
        $authentication->verifyTwoFactor(['challenge_token' => 'challenge_test', 'code' => '123456']);
        $authentication->logout('access_test');
        $authentication->enableTwoFactor(['password' => 'StrongPass123', 'method' => 'email'], 'access_test');
        $authentication->confirmAuthenticator(['code' => '123456'], 'access_test');
        $authentication->disableTwoFactor(['password' => 'StrongPass123'], 'access_test');

        $sentUrls = collect(Http::recorded())
            ->map(fn (array $record) => $record[0]->url())
            ->all();

        $this->assertSame([
            'https://central-auth.example/api/v1/clients/current',
            'https://central-auth.example/api/v1/auth/signup',
            'https://central-auth.example/api/v1/auth/login',
            'https://central-auth.example/api/v1/auth/token/refresh',
            'https://central-auth.example/api/v1/auth/two-factor/verify',
            'https://central-auth.example/api/v1/auth/logout',
            'https://central-auth.example/api/v1/auth/two-factor',
            'https://central-auth.example/api/v1/auth/two-factor/confirm',
            'https://central-auth.example/api/v1/auth/two-factor',
        ], $sentUrls);

        Http::assertSent(fn (Request $request) => $request->hasHeader('X-Client-Id', 'client_test')
            && $request->hasHeader('X-Client-Secret', 'secret_test'));
    }

    public function test_user_gateway_uses_central_auth_user_routes(): void
    {
        Http::fake([
            '*' => Http::response(['message' => 'Not found.'], 404),
        ]);

        $users = app(UsersService::class);

        $users->index(['per_page' => 25]);
        $users->show(123);
        $users->update(123, ['status' => 'active']);
        $users->delete(123);

        $sentUrls = collect(Http::recorded())
            ->map(fn (array $record) => $record[0]->url())
            ->all();

        $this->assertSame([
            'https://central-auth.example/api/v1/users?per_page=25',
            'https://central-auth.example/api/v1/users/123',
            'https://central-auth.example/api/v1/users/123',
            'https://central-auth.example/api/v1/users/123',
        ], $sentUrls);
    }
}
