<?php

namespace App\Console\Commands;

use App\Services\AzureSubscriptionSyncService;
use App\Services\MandatoryNotificationService;
use Illuminate\Console\Command;

class SyncAzureSubscriptions extends Command
{
    protected $signature = 'azure:sync-subscriptions';
    protected $description = 'Discover and synchronize Azure subscriptions';

    public function handle(AzureSubscriptionSyncService $syncService): int
    {
        $this->info('Azure subscription synchronization');
        $this->line('================================');

        try {
            $stats = $syncService->sync();
        } catch (\Throwable $exception) {
            $this->error('Synchronization failed: ' . $exception->getMessage());
            $this->notifyFailure();
            return self::FAILURE;
        }

        foreach (['discovered', 'created', 'updated', 'unchanged', 'failed', 'pending_removal', 'restored', 'archived'] as $key) {
            $this->line(ucfirst(str_replace('_', ' ', $key)) . ': ' . $stats[$key]);
        }

        if ($stats['cleanup_skipped']) {
            $this->warn('Cleanup skipped because subscription discovery processing was incomplete.');
        }

        if ($stats['failed'] > 0) {
            $this->notifyFailure();
            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function notifyFailure(): void
    {
        try {
            app(MandatoryNotificationService::class)->synchronizationFailed();
        } catch (\Throwable $exception) {
            report($exception);
        }
    }
}
