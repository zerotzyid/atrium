<?php

namespace Pterodactyl\Console\Commands\Billing;

use Illuminate\Console\Command;
use Pterodactyl\Services\Billing\BillingService;

class ProcessDueSubscriptionsCommand extends Command
{
    protected $signature = 'billing:process';
    protected $description = 'Process due billing subscriptions (renew/suspend)';

    public function handle(BillingService $billing): int
    {
        $stats = $billing->processDueSubscriptions();
        $this->info("Renewed: {$stats['renewed']}, Suspended: {$stats['suspended']}");
        return self::SUCCESS;
    }
}