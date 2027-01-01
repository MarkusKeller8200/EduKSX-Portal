<?php

/*
 * EduKSX-Portal: Version, Build und Einstellungen.
 */
return [
    'version' => trim((string) @file_get_contents(base_path('VERSION'))) ?: '0.0.0',
    'build' => env('PORTAL_BUILD'),
    'build_date' => env('PORTAL_BUILD_DATE'),
    'build_describe' => env('PORTAL_BUILD_DESCRIBE'),
    'stufe' => env('APP_STUFE'),
    'app_version' => env('APP_VERSION'),
    'commit' => env('APP_COMMIT'),
    'source_url' => env('PORTAL_SOURCE_URL', 'https://github.com/MarkusKeller8200/EduKSX-Portal'),
    'pages_url' => env('PORTAL_PAGES_URL', 'https://markuskeller8200.github.io/EduKSX-Portal/'),
    'support_url' => env('PORTAL_SUPPORT_URL', 'https://ko-fi.com/markussxch'),
    'imprint' => [
        'operator' => (string) env('PORTAL_IMPRESSUM_BETREIBER', ''),
        'address' => (string) env('PORTAL_IMPRESSUM_ADRESSE', ''),
        'email' => (string) env('PORTAL_IMPRESSUM_EMAIL', ''),
        'privacy_email' => (string) env('PORTAL_IMPRESSUM_DATENSCHUTZ', ''),
    ],
    'search_engines' => (bool) env('PORTAL_SUCHMASCHINEN', false),
    'csp_enforce' => (bool) env('PORTAL_CSP_ENFORCE', true),
    // Nur mit erfundenen Daten: zweiter Faktor freiwillig, Beispielkonten auf der Anmeldeseite, Hinweisband
    'demo' => (bool) env('PORTAL_DEMO', false),
    // Virenprüfung (docker/compose.yaml «viren»). Ohne Adresse werden Dateien abgewiesen, nie ungeprüft gespeichert
    'viren' => [
        'host' => (string) env('PORTAL_VIREN_HOST', ''),
        'port' => (int) env('PORTAL_VIREN_PORT', 3310),
        // Sekunden; so lange dauert höchstens auch das Neuladen der Definitionen
        'timeout' => (int) env('PORTAL_VIREN_TIMEOUT', 45),
    ],
    'push' => [
        // Push-Dienste von Chrome/Edge/Android, Firefox, Safari und Windows; andere Adressen lehnt der Server ab
        'hosts' => ['fcm.googleapis.com', 'updates.push.services.mozilla.com', '.push.apple.com', '.notify.windows.com'],
        'key' => (string) env('PORTAL_PUSH_SCHLUESSEL', ''),
        'key_file' => storage_path('app/private/vapid.pem'),
        // Angabe für den Push-Dienst nach RFC 8292; keine persönliche Adresse
        'contact' => (string) env('PORTAL_PUSH_KONTAKT', env('APP_URL', 'http://localhost')),
    ],
];
