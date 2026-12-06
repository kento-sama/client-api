<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;
use Throwable;

class CentralAuthGateway
{
    public function get(
        string $path,
        array $query = [],
        ?string $accessToken = null,
    ): JsonResponse {
        return $this->respond(
            $this->request($accessToken)->get($path, $query),
        );
    }

    public function post(
        string $path,
        array $data = [],
        ?string $accessToken = null,
    ): JsonResponse {
        return $this->respond(
            $this->request($accessToken)->post($path, $data),
        );
    }

    public function patch(
        string $path,
        array $data = [],
        ?string $accessToken = null,
    ): JsonResponse {
        return $this->respond(
            $this->request($accessToken)->patch($path, $data),
        );
    }

    public function delete(
        string $path,
        array $data = [],
        ?string $accessToken = null,
    ): JsonResponse {
        return $this->respond(
            $this->request($accessToken)->delete($path, $data),
        );
    }

    public function user(string $accessToken): ?array
    {
        $response = $this->request($accessToken)->get('/auth/me');

        return $response->successful() ? $response->json() : null;
    }

    private function request(?string $accessToken = null): PendingRequest
    {
        $clientId = config('central_auth.client_id');
        $clientSecret = config('central_auth.client_secret');

        abort_unless(
            $clientId && $clientSecret,
            503,
            'The Central Auth client is not configured.',
        );

        $request = Http::baseUrl((string) config('central_auth.base_url'))
            ->acceptJson()
            ->asJson()
            ->connectTimeout((int) config('central_auth.connect_timeout'))
            ->timeout((int) config('central_auth.timeout'))
            ->withOptions(['verify' => (bool) config('central_auth.verify_tls')])
            ->withHeaders([
                'X-Client-Id' => $clientId,
                'X-Client-Secret' => $clientSecret,
            ]);

        return $accessToken
            ? $request->withToken($accessToken)
            : $request;
    }

    private function respond(Response $response): JsonResponse
    {
        $body = $response->json();

        if (! is_array($body)) {
            $body = [
                'message' => $response->successful()
                    ? 'The Central Auth server returned an invalid response.'
                    : 'The Central Auth server could not complete the request.',
            ];
        }

        return response()->json($body, $response->status());
    }

    public function unavailable(Throwable $exception): JsonResponse
    {
        report($exception);

        return response()->json([
            'message' => 'The authentication service is temporarily unavailable.',
            'error' => 'central_auth_unavailable',
        ], 502);
    }
}
