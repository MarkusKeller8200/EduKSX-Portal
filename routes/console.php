<?php

use Illuminate\Support\Facades\Schedule;

// Geplante Aufgaben; im Betrieb ausgeführt vom Dienst «zeitplan» (docker/compose.yaml). Zeiten in der Schweiz.
Schedule::command('portal:zustellen')->everyMinute()->withoutOverlapping(5);
Schedule::command('portal:loeschfristen')->timezone('Europe/Zurich')->dailyAt('03:15')->withoutOverlapping();
