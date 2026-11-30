<?php

namespace App\Services\MercadoLivre;

use App\Models\MercadoLivreConnection;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class MercadoLivreApiService
{
    protected string $baseUrl = 'https://api.mercadolibre.com';

    public function __construct(
        protected MercadoLivreAuthService $authService
    ) {
    }

    public function get(
        MercadoLivreConnection $connection,
        string $endpoint,
        array $query = [],
        array $headers = []
    ): array {
        $accessToken = $this->authService->getValidAccessToken($connection);

        $response = $this->request(
            $accessToken,
            $endpoint,
            $query,
            $headers
        );

        if ($response->status() === 401) {
            Log::warning('[Mercado Livre API] Token rejeitado. Renovando.', [
                'connection_id' => $connection->id,
                'endpoint' => $endpoint,
            ]);

            $connection = $this->authService->refreshToken(
                $connection->fresh()
            );

            $response = $this->request(
                $connection->access_token,
                $endpoint,
                $query,
                $headers
            );
        }

        return $this->processResponse($response, $endpoint);
    }

    protected function request(
        string $accessToken,
        string $endpoint,
        array $query = [],
        array $headers = []
    ): Response {
        return Http::withToken($accessToken)
            ->acceptJson()
            ->withHeaders($headers)
            ->timeout(20)
            ->get($this->baseUrl . $endpoint, $query);
    }

    protected function processResponse(
        Response $response,
        string $endpoint
    ): array {
        if (!$response->successful()) {
            $body = $response->json();

            Log::error('[Mercado Livre API] Erro na requisição.', [
                'endpoint' => $endpoint,
                'status' => $response->status(),
                'response' => $body,
                'body' => $response->body(),
            ]);

            $message = data_get(
                $body,
                'message',
                'Erro HTTP ' . $response->status()
            );

            if ($response->status() === 403) {
                throw new RuntimeException(
                    'Mercado Livre recusou a requisição (403): ' . $message,
                    403
                );
            }

            if ($response->status() === 429) {
                $retryAfter = $response->header('Retry-After');

                throw new RuntimeException(
                    'Mercado Livre limitou as requisições (429): '
                    . $message
                    . ($retryAfter ? ' Tente novamente após ' . $retryAfter . ' segundos.' : ''),
                    429
                );
            }

            throw new RuntimeException(
                'Erro na API do Mercado Livre: ' . $message,
                $response->status()
            );
        }

        return $response->json() ?? [];
    }
}
