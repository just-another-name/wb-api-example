<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class RemoteWbApiClient
{
    private bool $rateLimitEnabled = false;

    public function __construct(
        private string $baseUrl,
        private string $apiKey,
        private int $timeoutSeconds = 120,
        private ?RemoteWbApiRateLimiter $rateLimiter = null
    ) {
    }

    public function withRateLimit(): self
    {
        $client = clone $this;
        $client->rateLimitEnabled = true;
        $client->rateLimiter = $this->rateLimiter ?? new RemoteWbApiRateLimiter();

        return $client;
    }

    public static function fromConfig(): self
    {
        $base = rtrim(config('services.wb_remote.base_url', ''), '/');
        $key = (string) config('services.wb_remote.api_key', '');

        if ($base === '' || $key === '') {
            throw new RuntimeException('Config error');
        }

        return new self(
            $base,
            $key,
            (int) config('services.wb_remote.timeout', 120)
        );
    }

    public function get(string $path, array $query = []): Response
    {
        if ($this->rateLimitEnabled && $this->rateLimiter) {
            $this->rateLimiter->acquire();
        }

        $url = $this->baseUrl.'/'.ltrim($path, '/');
        $query['key'] = $this->apiKey;

        return Http::timeout($this->timeoutSeconds)
            ->acceptJson()
            ->get($url, $query);
    }

    public function parsePaginatedJson(?array $json): array
    {
        if ($json === null) {
            return ['items' => [], 'current_page' => 1, 'last_page' => 1];
        }

        if (isset($json['data']) && is_array($json['data'])) {
            return [
                'items' => $json['data'],
                'current_page' => (int) ($json['current_page'] ?? data_get($json, 'meta.current_page', 1)),
                'last_page' => (int) ($json['last_page'] ?? data_get($json, 'meta.last_page', 1)),
            ];
        }

        if ($this->isListAssoc($json)) {
            return [
                'items' => $json,
                'current_page' => 1,
                'last_page' => 1,
            ];
        }

        return ['items' => [], 'current_page' => 1, 'last_page' => 1];
    }

    private function isListAssoc(array $arr): bool
    {
        if ($arr === []) {
            return false;
        }

        return array_keys($arr) === range(0, count($arr) - 1);
    }
}
