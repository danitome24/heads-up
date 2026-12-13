<?php

namespace App\Console\Commands;

use App\Actions\Maintenances\StartDueMaintenances;
use Illuminate\Console\Command;

class StartDueMaintenancesCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'app:start-due-maintenances';

    /**
     * @var string
     */
    protected $description = 'Move scheduled maintenances whose scheduled start has passed to in progress';

    public function handle(StartDueMaintenances $startDueMaintenances): int
    {
        $started = $startDueMaintenances->handle();

        $this->info("Started {$started} maintenance(s).");

        return self::SUCCESS;
    }
}
