<?php

namespace App\Console\Commands;

use App\Konten\OhneKind;
use Illuminate\Console\Command;

/** Elternkonten ohne Kind ankündigen und nach der Frist sperren (F21). */
class KontenPruefenCommand extends Command
{
    protected $signature = 'portal:konten-pruefen';

    protected $description = 'Elternkonten ohne Kind ankündigen und nach der Frist sperren';

    public function handle(OhneKind $accounts): int
    {
        $count = $accounts->run();
        $this->info("Elternkonten ohne Kind: {$count['neu']} neu festgestellt, {$count['angekuendigt']} angekündigt, {$count['gesperrt']} gesperrt.");

        return self::SUCCESS;
    }
}
