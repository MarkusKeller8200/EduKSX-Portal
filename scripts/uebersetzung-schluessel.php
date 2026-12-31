<?php

/*
 * Alle deutschen Texte, die das Portal für Eltern und Lernende übersetzt (KONZEPT-PORTAL §9).
 *
 *     php scripts/uebersetzung-schluessel.php            Liste der Schlüssel
 *     php scripts/uebersetzung-schluessel.php --fehlend  je Sprache, was fehlt oder zu viel ist
 *
 * Der Test SprachenTest nutzt dieselbe Liste.
 */
$root = dirname(__DIR__);
$keys = [];
$add = function (string $raw) use (&$keys): void {
    $keys[strtr($raw, ["\\'" => "'", '\\\\' => '\\'])] = true;
};
$files = fn (string $dir, string $pattern): RegexIterator => new RegexIterator(new RecursiveIteratorIterator(new RecursiveDirectoryIterator("{$root}/{$dir}", FilesystemIterator::SKIP_DOTS)), $pattern);

// Oberfläche: t('…'), dazu Listen mit Texten, die erst bei der Ausgabe durch t() laufen
foreach ($files('resources/js', '/\.tsx?$/') as $file) {
    preg_match_all("/(?<![\\w.])t\\(\\s*'((?:[^'\\\\]|\\\\.)*)'/", (string) file_get_contents((string) $file), $m);
    array_map($add, $m[1]);
}
$constants = [
    'resources/js/pages/familie/absenzen.tsx' => '/HINWEIS.*?\n};/s', 'resources/js/pages/willkommen.tsx' => '/const TEILE.*?\n\]/s', 'resources/js/components/kindseite.tsx' => '/const BEREICHE.*?\n\]/s',
    'resources/js/components/navigation.tsx' => '/const FAMILIE.*?\n\];/s', 'resources/js/pages/info/sitemap.tsx' => '/const (?:FAMILIE|AUSTAUSCH|KONTO|INFORMATION).*?\n\];/s',
];
foreach ($constants as $file => $block) {
    preg_match_all($block, (string) file_get_contents("{$root}/{$file}"), $blocks);
    preg_match_all("/'([^'\\/]*[A-ZÄÖÜa-zäöü]{3,}[^'\\/]*)'/", implode("\n", $blocks[0]), $m);
    array_map($add, array_filter($m[1], fn (string $s): bool => preg_match('/^[a-z]+$/', $s) !== 1));
}
array_map($add, ['ungelesene Unterhaltung', 'ungelesene Unterhaltungen', 'Person', 'Personen', 'Kinder', 'Austausch', 'Schule', 'Information', 'Eltern', 'Lernende', 'Lehrperson',
    'Entwickler', 'Unbefristet gültig']); // aus @eduksx/ui: Fusszeile und Rechteübersicht, siehe sprache.ts

// Server: __('…') sowie Meldungen, welche die Ausgabe übersetzt (Status, Fehler, Rechte, Bezeichnungen)
foreach ($files('app', '/\.php$/') as $file) {
    if (preg_match('#/(Admin|Lehrperson|Api|Console)/|/Stammdatenimport\.php$#', (string) $file) === 1) {
        continue;
    }
    $code = (string) file_get_contents((string) $file);
    preg_match_all("/(?:__|self::fail)\\(\\s*'((?:[^'\\\\]|\\\\.)*)'/", $code, $m);
    array_map($add, $m[1]);
    preg_match_all("/(?:with\\('status', |withErrors|withMessages|\\], \\[')[^;]*;/", $code, $statements);
    preg_match_all("/'([^']*[a-zäöü]{2,} [^']*[.])'/u", implode("\n", $statements[0]), $m);
    array_map($add, $m[1]);
}
$constantsPhp = ['Models/Absence.php' => 'KINDS|DAY_PARTS|STATUSES', 'Models/Assessment.php' => 'KINDS', 'Models/JournalEntry.php' => 'CATEGORIES', 'Models/SignatureRequest.php' => 'STATUSES'];
foreach ($constantsPhp as $file => $names) {
    preg_match_all("/const (?:{$names}) = (.*)/", (string) file_get_contents("{$root}/app/{$file}"), $lines);
    preg_match_all("/=> '([^']+)'/u", implode("\n", $lines[1]), $m);
    array_map($add, $m[1]);
}
preg_match('/const KINDS = \[(.*?)\n    \];/s', (string) file_get_contents("{$root}/app/Models/Notice.php"), $block);
preg_match_all("/=> \\['([^']+)'/u", $block[1] ?? '', $m);
array_map($add, array_diff($m[1], ['Neue Absenzmeldung', 'Neues Gesuch um Dispensation', 'Dokument beantwortet']));
preg_match_all("/=> \\['([^']+)', '([^']+)'\\]/u", (string) file_get_contents("{$root}/app/Support/Fehlerseite.php"), $m);
array_map($add, [...$m[1], ...$m[2]]);
$rights = (string) file_get_contents("{$root}/app/Konten/MeineRechte.php");
preg_match_all("/'guardian' => .*?'teacher' =>/s", $rights, $family);
preg_match_all("/'([A-ZÄÖÜ][^']+ [^']+)'/u", implode("\n", $family[0])."'Angaben lesen' 'Angeschlossene Programme der Schule: Absenzen und Unterschriften' 'Absenzen melden' 'Dokumente unterschreiben'", $m);
array_map($add, $m[1]);
foreach (['Http/Controllers/Auth/PasskeyController.php' => '/const \w+ = \[(.*?)\];/s', 'Http/Controllers/NachrichtenController.php' => '/const FILE_MESSAGES = \[(.*?)\];/s'] as $file => $pattern) {
    preg_match_all($pattern, (string) file_get_contents("{$root}/app/{$file}"), $lists);
    preg_match_all("/=> '([^']+\\.)'/u", implode("\n", $lists[1]), $m);
    array_map($add, $m[1]);
}
// Texte aus dem Framework in E-Mails
array_map($add, ['Hello!', 'Whoops!', 'Regards,', "If you're having trouble clicking the \":actionText\" button, copy and paste the URL below\ninto your web browser:"]);

// Sieht nur, wer verwaltet oder unterrichtet
$others = ['Das Einmalpasswort ist abgelaufen. Ein neues entsteht beim nächsten Lauf des Installationsskripts.', 'Bitte eine PDF-Datei wählen.', 'Diese Stufe braucht EduKSX-Sign. Die Anbindung ist noch nicht eingerichtet.',
    'Das Gesuch ist abgelehnt.', 'Das Gesuch ist bewilligt.', 'Die Mitteilung ist verschickt.',
    'Beendet. Antworten lassen sich nicht mehr ändern.', 'Der Termin ist wieder frei. Die Person erhält eine Mitteilung.', 'Das Ende eines Termins muss am selben Tag nach dem Beginn liegen.', 'Die Frist muss spätestens am Tag des ersten Termins enden.', 'Zwei Termine überschneiden sich.'];
$keys = array_diff(array_map(strval(...), array_keys($keys)), $others);
sort($keys);
if (! isset($argv) || realpath($argv[0]) !== __FILE__) {
    return $keys;
}
if (in_array('--fehlend', $argv, true)) {
    foreach (glob("{$root}/lang/*.json") ?: [] as $file) {
        $texts = (array) json_decode((string) file_get_contents($file), true);
        echo basename($file), "\n  fehlt: ", implode("\n  fehlt: ", array_diff($keys, array_keys($texts))), "\n  zu viel: ", implode("\n  zu viel: ", array_diff(array_keys($texts), $keys)), "\n";
    }
    exit;
}
echo implode("\n", $keys), "\n";
