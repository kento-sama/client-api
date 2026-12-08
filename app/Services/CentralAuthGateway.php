<?php

namespace App\Services;

use App\Exceptions\CentralAuthUnavailableException;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;

class CentralAuthGateway
{
    public function get(
        string $path,
        array $query = [],
        ?string $accessToken = null,
    ): JsonResponse {
        return $this->respond(
            $this->send(fn () => $this->request($accessToken)->get($path, $query)),
        );
    }

    public function post(
        string $path,
        array $data = [],
        ?string $accessToken = null,
    ): JsonResponse {
        return $this->respond(
            $this->send(fn () => $this->request($accessToken)->post($path, $data)),
        );
    }

    public function patch(
        string $path,
        array $data = [],
        ?string $accessToken = null,
    ): JsonResponse {
        return $this->respond(
            $this->send(fn () => $this->request($accessToken)->patch($path, $data)),
        );
    }

    public function delete(
        string $path,
        array $data = [],
        ?string $accessToken = null,
    ): JsonResponse {
        return $this->respond(
            $this->send(fn () => $this->request($accessToken)->delete($path, $data)),
        );
    }

    public function user(string $accessToken): Response
    {
        return $this->send(fn () => $this->request($accessToken)->get('/auth/me'));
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

        $headers = [
            'X-Client-Id' => $clientId,
            'X-Client-Secret' => $clientSecret,
        ];
        $requestId = trim((string) request()->header('X-Request-ID', ''));

        if ($requestId !== '') {
            $headers['X-Request-ID'] = $requestId;
        }

        $request = Http::baseUrl((string) config('central_auth.base_url'))
            ->acceptJson()
            ->asJson()
            ->connectTimeout((int) config('central_auth.connect_timeout'))
            ->timeout((int) config('central_auth.timeout'))
            ->withOptions(['verify' => (bool) config('central_auth.verify_tls')])
            ->withHeaders($headers);

        return $accessToken
            ? $request->withToken($accessToken)
            : $request;
    }

    private function respond(Response $response): JsonResponse
    {
        $body = $response->json();

        if (! \is_array($body)) {
            $body = [
                'message' => $response->successful()
                    ? 'The Central Auth server returned an invalid response.'
                    : 'The Central Auth server could not complete the request.',
            ];
        }

        return response()->json($body, $response->status());
    }

    /**
     * @param  Closure(): Response  $callback
     */
    private function send(Closure $callback): Response
    {
        try {
            return $callback();
        } catch (ConnectionException $exception) {
            throw new CentralAuthUnavailableException($exception);
        }
    }
}
