<?php

namespace App\Console\Commands;

use App\Services\SugarMarketPriceService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class SyncSugarMarketPricesCommand extends Command
{
    protected $signature = 'sugar-market-prices:sync';

    protected $description = 'Synchronize Sugar Market Price data from MSCA.';

    private readonly SugarMarketPriceService $sugarMarketPriceService;

    public function __construct(SugarMarketPriceService $sugarMarketPriceService)
    {
        parent::__construct();

        $this->sugarMarketPriceService = $sugarMarketPriceService;
    }

    public function handle(): int
    {
        try {
            $result = $this->sugarMarketPriceService->synchronize();
        } catch (Throwable $exception) {
            Log::error('Sugar Market Price synchronization failed.', [
                'exception' => $exception,
            ]);

            $this->error(
                'Sugar Market Price synchronization failed. Check the application logs for details.'
            );

            return self::FAILURE;
        }

        $this->info(
            'Sugar Market Price synchronization completed. '
            . "Pages fetched: {$result['pages_fetched']}; "
            . "Source rows fetched: {$result['source_rows_fetched']}; "
            . "Records processed: {$result['records_processed']}; "
            . "Database affected rows reported: {$result['database_affected_rows_reported']}."
        );

        return self::SUCCESS;
    }
}
