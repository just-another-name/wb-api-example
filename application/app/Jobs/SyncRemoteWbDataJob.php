<?php

namespace App\Jobs;

use App\Services\RemoteWbApiClient;
use App\Services\RemoteWbSyncService;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use InvalidArgumentException;

class SyncRemoteWbDataJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 3600;

    public function __construct(
        public string $resource,
        public ?string $dateFrom = null,
        public ?string $dateTo = null,
        public int $limit = 500
    ) {
    }

    public function handle(): void
    {
        $client = RemoteWbApiClient::fromConfig()->withRateLimit();
        $service = new RemoteWbSyncService($client);

        match ($this->resource) {
            'stocks' => $service->syncStocks($this->dateFrom, $this->dateTo, $this->limit),
            'incomes' => $service->syncIncomes(
                $this->dateFrom ?? throw new InvalidArgumentException('требуется dateFrom'),
                $this->dateTo ?? throw new InvalidArgumentException('требуется dateTo'),
                $this->limit
            ),
            'sales' => $service->syncSales($this->dateFrom ?? throw new InvalidArgumentException('требуется dateFrom'), $this->dateTo, $this->limit),
            'orders' => $service->syncOrders($this->dateFrom ?? throw new InvalidArgumentException('требуется dateFrom'), $this->dateTo, $this->limit),
            default => throw new InvalidArgumentException('Неизвестный тип операции: '.$this->resource),
        };
    }

}
