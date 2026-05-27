<?php

namespace App\Services;

use App\Models\Income;
use App\Models\Order;
use App\Models\Sale;
use App\Models\Stock;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class RemoteWbSyncService
{
    public function __construct(private RemoteWbApiClient $client)
    {
    }

    public function syncStocks(?string $dateFrom, ?string $dateTo, int $limit, ?callable $onPage = null): array
    {
        $query = array_filter([
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'limit' => $limit,
        ], static fn ($v) => $v !== null && $v !== '');

        return $this->pullEndpoint('api/stocks', $query, function (array $rows) {
            $batch = [];
            foreach ($rows as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $key = $this->externalKeyStock($row);
                $ts = $this->stockTimestamps($row);
                $batch[] = [
                    'external_key' => $key,
                    'payload' => json_encode($row, JSON_UNESCAPED_UNICODE),
                    'created_at' => $ts,
                    'updated_at' => $ts,
                ];
            }
            $this->upsertInChunks(Stock::class, $batch, ['external_key'], ['payload', 'updated_at']);

            return count($batch);
        }, $onPage);
    }

    public function syncIncomes(string $dateFrom, string $dateTo, int $limit, ?callable $onPage = null): array
    {
        $query = [
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'limit' => $limit,
        ];

        return $this->pullEndpoint('api/incomes', $query, function (array $rows) {
            $batch = [];
            $now = now()->toDateTimeString();
            foreach ($rows as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $batch[] = [
                    'external_key' => $this->externalKeyIncome($row),
                    'date' => $this->rowDate($row),
                    'payload' => json_encode($row, JSON_UNESCAPED_UNICODE),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            $this->upsertInChunks(Income::class, $batch, ['external_key'], ['date', 'payload', 'updated_at']);

            return count($batch);
        }, $onPage);
    }

    public function syncSales(string $dateFrom, ?string $dateTo, int $limit, ?callable $onPage = null): array
    {
        $query = array_filter([
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'limit' => $limit,
        ], static fn ($v) => $v !== null && $v !== '');

        return $this->pullEndpoint('api/sales', $query, function (array $rows) {
            $batch = [];
            $now = now()->toDateTimeString();
            foreach ($rows as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $batch[] = [
                    'external_key' => $this->externalKeySale($row),
                    'date' => $this->rowDate($row),
                    'payload' => json_encode($row, JSON_UNESCAPED_UNICODE),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            $this->upsertInChunks(Sale::class, $batch, ['external_key'], ['date', 'payload', 'updated_at']);

            return count($batch);
        }, $onPage);
    }

    public function syncOrders(string $dateFrom, ?string $dateTo, int $limit, ?callable $onPage = null): array
    {
        $query = array_filter([
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'limit' => $limit,
        ], static fn ($v) => $v !== null && $v !== '');

        return $this->pullEndpoint('api/orders', $query, function (array $rows) {
            $batch = [];
            $now = now()->toDateTimeString();
            foreach ($rows as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $batch[] = [
                    'external_key' => $this->externalKeyOrder($row),
                    'date' => $this->rowDate($row),
                    'payload' => json_encode($row, JSON_UNESCAPED_UNICODE),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            $this->upsertInChunks(Order::class, $batch, ['external_key'], ['date', 'payload', 'updated_at']);
            return count($batch);
        }, $onPage);
    }

    private function pullEndpoint(string $path, array $baseQuery, callable $handleRows, ?callable $onPage = null): array
    {
        $synced = 0;
        $pages = 0;
        $page = 1;
        $lastPage = 1;

        do {
            $query = array_merge($baseQuery, ['page' => $page]);
            $response = $this->client->get($path, $query);

            if (! $response->successful()) {
                Log::warning('Remote WB API non-success', [
                    'path' => $path,
                    'page' => $page,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                throw new RuntimeException('Ошибка API HTTP '.$response->status().' on '.$path.' page '.$page);
            }

            $parsed = $this->client->parsePaginatedJson($response->json());
            $items = $parsed['items'];
            $lastPage = max(1, $parsed['last_page']);
            $pages++;

            $count = 0;
            try {
                $count = $handleRows($items);
            } catch (Throwable $e) {
                Log::error('Ошибка при синхронизации', ['path' => $path, 'page' => $page, 'exception' => $e]);
                throw $e;
            }

            $synced += $count;

            if ($onPage) {
                $onPage($page, $lastPage, $count);
            }

            if ($items === []) {
                break;
            }

            $page++;
        } while ($page <= $lastPage);

        return ['synced' => $synced, 'pages' => $pages];
    }

    private function upsertInChunks(string $modelClass, array $batch, ?array $uniqueBy = null, ?array $update = null): void
    {
        if ($batch === []) {
            return;
        }

        $uniqueBy = $uniqueBy ?? ['external_key'];
        $update = $update ?? ['payload', 'created_at', 'updated_at'];

        foreach (array_chunk($batch, 100) as $chunk) {
            $modelClass::upsert($chunk, $uniqueBy, $update);
        }
    }

    private function externalKeyStock(array $row): string
    {
        $nm = (string) ($row['nmId'] ?? $row['nm_id'] ?? '');
        $bar = (string) ($row['barcode'] ?? '');
        $wh = (string) ($row['warehouseName'] ?? $row['warehouse_name'] ?? '');

        return hash('sha256', "stock|{$nm}|{$bar}|{$wh}");
    }

    private function externalKeySale(array $row): string
    {
        if (! empty($row['srid'])) {
            return hash('sha256', 'sale|srid|'.$row['srid']);
        }
        if (! empty($row['saleID'])) {
            return hash('sha256', 'sale|saleID|'.$row['saleID']);
        }

        return hash('sha256', 'sale|json|'.json_encode($row, JSON_UNESCAPED_UNICODE));
    }

    private function externalKeyOrder(array $row): string
    {
        if (! empty($row['srid'])) {
            return hash('sha256', 'order|srid|'.$row['srid']);
        }

        return hash('sha256', 'order|json|'.json_encode($row, JSON_UNESCAPED_UNICODE));
    }

    private function externalKeyIncome(array $row): string
    {
        $parts = [
            $row['incomeId'] ?? $row['income_id'] ?? '',
            $row['barcode'] ?? '',
            $row['date'] ?? '',
            $row['techSize'] ?? $row['tech_size'] ?? '',
            $row['nmId'] ?? $row['nm_id'] ?? '',
            $row['number'] ?? '',
        ];

        return hash('sha256', 'income|'.implode('|', $parts));
    }

    private function rowDate(array $row): string
    {
        $d = $row['date'] ?? $row['lastChangeDate'] ?? $row['last_change_date'] ?? null;
        if ($d === null || $d === '') {
            return Carbon::today()->toDateString();
        }

        return Carbon::parse($d)->toDateString();
    }

    private function stockTimestamps(array $row): string
    {
        $raw = $row['lastChangeDate'] ?? $row['last_change_date'] ?? null;

        return $raw ? Carbon::parse($raw)->toDateTimeString() : now()->toDateTimeString();
    }
}
