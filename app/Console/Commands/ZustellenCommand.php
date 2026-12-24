<?php

namespace App\Console\Commands;

use App\Dienste\Zustellung;
use Illuminate\Console\Command;

/** Wartende Mitteilungen zustellen (nach der Ruhezeit oder nach einem Ausfall) */
class ZustellenCommand extends Command
{
    protected $signature = 'portal:zustellen';

    protected $description = 'Wartende Mitteilungen als Push oder E-Mail zustellen';

    public function handle(Zustellung $delivery): int
    {
        $count = $delivery->run();
        if ($count > 0) {
            $this->info("{$count} Personen benachrichtigt.");
        }

        return self::SUCCESS;
    }
}
