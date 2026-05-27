<?php

namespace App\Console\Commands;

use App\Jobs\SyncRemoteWbDataJob;
use App\Services\RemoteWbApiClient;
use App\Services\RemoteWbSyncService;
use Illuminate\Console\Command;

class SyncRemoteWbCommand extends Command
{
    protected $signature = 'wb:sync
        {resource : stocks|incomes|sales|orders|all}
        {--dateFrom= : Начальная дата, Y-m-d}
        {--dateTo= : Конечная дата, Y-m-d}
        {--limit=500 : Лимит возвращаемых записей (максимум 500)}
        {--queue : Использовать ли очередь (Redis)}';

    protected $description = 'Получить данные по API и записать их в MySQL';

    public function handle(): int
    {
        $resource = strtolower($this->argument('resource'));
        $limit = min(500, max(1, (int) $this->option('limit')));
        $dateFrom = $this->option('dateFrom') ?: null;
        $dateTo = $this->option('dateTo') ?: null;

        if ($this->option('queue')) {
            return $this->dispatchQueue($resource, $dateFrom, $dateTo, $limit);
        }

        try {
            $client = RemoteWbApiClient::fromConfig();
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $service = new RemoteWbSyncService($client);
        $resources = $resource === 'all' ? ['stocks', 'incomes', 'sales', 'orders'] : [$resource];

        foreach ($resources as $name) {
            if (! $this->validateDates($name, $dateFrom, $dateTo)) {
                return self::FAILURE;
            }

            $this->info("Получение {$name}...");

            $onPage = function (int $page, int $lastPage, int $count) use ($name) {
                $this->line("  {$name}: стр. {$page}/{$lastPage}, строк: {$count}");
            };

            try {
                $result = match ($name) {
                    'stocks' => $service->syncStocks($dateFrom, $dateTo, $limit, $onPage),
                    'incomes' => $service->syncIncomes($dateFrom, $dateTo, $limit, $onPage),
                    'sales' => $service->syncSales($dateFrom, $dateTo, $limit, $onPage),
                    'orders' => $service->syncOrders($dateFrom, $dateTo, $limit, $onPage),
                    default => throw new \InvalidArgumentException("Неизвестный тип операции: {$name}"),
                };
            } catch (\Throwable $e) {
                $this->error("{$name} failed: ".$e->getMessage());

                return self::FAILURE;
            }

            $this->info("{$name}: вставлено/обновлено {$result['synced']} строк, страниц: {$result['pages']}.");
        }

        return self::SUCCESS;
    }

    private function dispatchQueue(string $resource, ?string $dateFrom, ?string $dateTo, int $limit): int
    {
        $names = $resource === 'all' ? ['stocks', 'incomes', 'sales', 'orders'] : [$resource];

        foreach ($names as $name) {
            if (! $this->validateDates($name, $dateFrom, $dateTo)) {
                return self::FAILURE;
            }
            SyncRemoteWbDataJob::dispatch($name, $dateFrom, $dateTo, $limit);
            $this->info("Job поставлены в очередь для {$name}.");
        }

        $this->comment('Запустите: php artisan queue:work');

        return self::SUCCESS;
    }

    private function validateDates(string $resource, ?string $dateFrom, ?string $dateTo): bool
    {
        // if ($resource === 'incomes' && (! $dateFrom || ! $dateTo)) {
        //     $this->error('incomes requires --dateFrom and --dateTo (Y-m-d).');

        //     return false;
        // }

        if (in_array($resource, ['sales', 'orders', 'stocks'], true) && ! $dateFrom) {
            $this->error("Для {$resource} нужно указать --dateFrom (Y-m-d).");

            return false;
        }

        return true;
    }
}
