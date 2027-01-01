<?php

use EduKSX\Core\Backup\BackupCipher;
use Illuminate\Support\Facades\Schedule;

// Geplante Aufgaben; im Betrieb ausgeführt vom Dienst «zeitplan» (docker/compose.yaml). Zeiten in der Schweiz.
Schedule::command('portal:zustellen')->everyMinute()->withoutOverlapping(5);
Schedule::command('portal:sicherung --ausloeser=scheduled')->timezone('Europe/Zurich')->dailyAt('02:30')->withoutOverlapping()->when(fn (): bool => BackupCipher::configuredKeyValid());
Schedule::command('portal:konten-pruefen')->timezone('Europe/Zurich')->dailyAt('07:00')->withoutOverlapping();
Schedule::command('portal:loeschfristen')->timezone('Europe/Zurich')->dailyAt('03:15')->withoutOverlapping();
