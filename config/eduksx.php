<?php

/*
 * Einstellungen für eduksx/core. Nicht genannte Abschnitte gelten wie im Core (Zusammenführung auf oberster Ebene).
 */
return [
    /*
    | Einstellungen der Administration (Betrieb). Was E-Mails verschickt oder löscht, ist ab Werk ausgeschaltet.
    */
    'settings' => ['definitions' => [
        'absenzen.jokertage' => ['type' => 'int', 'label' => 'Jokertage je Schuljahr', 'default' => 2, 'min' => 0, 'max' => 10, 'unit' => 'Tage'],
        'absenzen.schulleitung' => ['type' => 'bool', 'label' => 'Über Gesuche um Dispensation entscheidet die Schulleitung (braucht ein Konto mit dieser Rolle)', 'default' => false, 'env' => 'PORTAL_GESUCHE_SCHULLEITUNG'],
        'erfassung.aktiv' => ['type' => 'bool', 'label' => 'Lehrpersonen erfassen Noten, Journal und Aufgaben im Portal (aus, wenn ein anderes Modul sie liefert)', 'default' => true, 'env' => 'PORTAL_ERFASSUNG'],
        'nachrichten.lernende' => ['type' => 'bool', 'label' => 'Lernende dürfen Lehrpersonen anschreiben', 'default' => true, 'env' => 'PORTAL_NACHRICHTEN_LERNENDE'],
        'nachrichten.anhaenge' => ['type' => 'bool', 'label' => 'Bilder und PDF an Nachrichten anhängen', 'default' => true, 'env' => 'PORTAL_NACHRICHTEN_ANHAENGE'],
        'sprachen.aktiv' => ['type' => 'bool', 'label' => 'Bedienung in weiteren Sprachen anbieten (Übersetzungen noch nicht geprüft)', 'default' => true, 'env' => 'PORTAL_SPRACHEN'],
        'push.aktiv' => ['type' => 'bool', 'label' => 'Push-Meldungen auf Geräten (ohne Inhalt, über den Dienst des Browsers)', 'default' => true, 'env' => 'PORTAL_PUSH'],
        'konten.ohne_kind_monate' => ['type' => 'int', 'label' => 'Elternkonten ohne Kind sperren nach', 'default' => 3, 'min' => 3, 'max' => 24, 'unit' => 'Monate'],
        'loeschfristen.aktiv' => ['type' => 'bool', 'label' => 'Löschfristen täglich anwenden', 'default' => false, 'env' => 'PORTAL_LOESCHFRISTEN'],
        'loeschfristen.konten_monate' => ['type' => 'int', 'label' => 'Gesperrte Konten und ausgetretene Lernende', 'default' => 12, 'min' => 1, 'max' => 60, 'unit' => 'Monate'],
        'loeschfristen.schuldaten_monate' => ['type' => 'int', 'label' => 'Absenzen, Noten, Journal, Aufgaben und Nachrichten', 'default' => 12, 'min' => 1, 'max' => 60, 'unit' => 'Monate'],
        'loeschfristen.unterschriften_monate' => ['type' => 'int', 'label' => 'Dokumente mit Unterschriften', 'default' => 24, 'min' => 1, 'max' => 120, 'unit' => 'Monate'],
        'loeschfristen.mitteilungen_tage' => ['type' => 'int', 'label' => 'Liste der Mitteilungen', 'default' => 90, 'min' => 7, 'max' => 365, 'unit' => 'Tage'],
        'loeschfristen.verlauf_monate' => ['type' => 'int', 'label' => 'Verlauf der Änderungen', 'default' => 12, 'min' => 1, 'max' => 60, 'unit' => 'Monate'],
    ]],

    // Modulschlüssel aus dem Modulregister (EduKSX-Architektur docs/REGISTER-MODULE.md), nie geändert
    'module' => 'portal',
    'version' => env('EDUKSX_VERSION'),

    'manifest' => [
        'name' => 'EduKSX-Portal',
        'operation_mode' => 'central',
        'api_versions' => ['v1'],
        'scopes_offered' => ['portal:master_data.write', 'portal:school_records.write', 'portal:absences.read', 'portal:absences.write', 'portal:signature_requests.read'],
        'scopes_required' => [],
        'standards' => ['db' => '1.5', 'api' => '1.2'],
        'roles' => [],
        'events_emitted' => [],
        'events_consumed' => [],
        'classification' => 'confidential', // besonders schützenswerte Personendaten: Absenzen, Journal, Nachrichten
        'ui' => ['menu' => [['title' => 'Portal', 'url' => '/']]],
        'urls' => [
            'openapi' => '/api/openapi.json',
            'docs' => '/api/docs',
            'security_contact' => 'https://github.com/MarkusKeller8200/EduKSX-Portal/security',
        ],
    ],

    'health' => [
        'checks' => ['database', 'migrations', 'queue', 'storage'],
        'critical' => ['database', 'migrations'],
    ],
    'routes' => ['manifest' => true, 'health' => true, 'metrics' => true],

    'problem_base_url' => env('EDUKSX_PROBLEM_BASE_URL', 'https://docs.eduksx.ch/problems'),
    'api_paths' => ['api/*'],
    'rate_limit' => ['api' => (int) env('EDUKSX_RATE_LIMIT_API', 120)],

    'auth' => [
        'local' => true,
        'login_path' => '/anmelden',
        'admin_paths' => ['admin', 'admin/*'],
        'step_up_minutes' => 10,
    ],

    // Sicherung von Datenbank und Dateien (KONZEPT-PORTAL §8.1): App\Support\Sicherung, scripts/portal-sichern.sh
    'backups' => [
        'features' => ['list' => true, 'create' => true, 'download' => false, 'restore_command' => true],
        'sensitive' => true,
        'download_sensitive' => false,
        'self_hosted' => (bool) env('EDUKSX_SELF_HOSTED', true),
        'public_key' => env('EDUKSX_BACKUP_PUBLIC_KEY'),
        'path' => env('EDUKSX_BACKUP_PATH'),
        'work_path' => env('EDUKSX_BACKUP_WORK_PATH'),
        'operation_path' => null,
        'environments' => ['dev', 'test', 'staging', 'prod'],
        'skip_tables' => ['sessions', 'cache', 'cache_locks'],
        'keep_tables' => [],
        'retention_days' => 30,
        'manifest_retention_days' => 365,
        'max_age_hours' => 26,
        'routes' => false,
    ],

    // Rollen und Rechte (KONZEPT-ROLLEN RO1, RO2); durchgesetzt über Gates und App\Zugriff\Zugriff. Die Fachrollen des Portals stehen
    // neben den Standardrollen, weil die Administration keine Inhalte sieht (docs/KONZEPT-PORTAL.md E8).
    'access' => [
        'abilities' => [
            'portal.open' => ['scope_action' => 'read', 'label' => 'Portal öffnen, eigenes Konto und Mitteilungen'],
            'child_records.view' => ['scope_action' => 'read', 'label' => 'Absenzen, Noten, Journal und Aufgaben der eigenen Kinder bzw. die eigenen lesen'],
            'absences.report' => ['scope_action' => 'write', 'label' => 'Absenzen melden (Sorgerecht oder volljährig)'],
            'documents.sign' => ['scope_action' => 'write', 'label' => 'Dokumente unterschreiben (Sorgerecht oder volljährig)'],
            'messages.send' => ['scope_action' => 'write', 'label' => 'Nachrichten schreiben'],
            'class_records.edit' => ['scope_action' => 'write', 'label' => 'Absenzen bearbeiten, Noten, Journal, Aufgaben und Dokumente der eigenen Klassen erfassen'],
            'leave_requests.decide' => ['scope_action' => 'write', 'label' => 'Über Gesuche um Dispensation entscheiden (nur diese, keine anderen Schuldaten)'],
            'administration.access' => ['scope_action' => 'admin', 'label' => 'Administration: Konten, Klassen, Lernende, Dienstkonten, Protokoll, Betrieb (ohne Inhalte)'],
        ],
        'roles' => [
            'reader' => ['portal.open'],
            'editor' => ['reader'],
            'admin' => ['editor', 'administration.access'],
            'guardian' => ['portal.open', 'child_records.view', 'absences.report', 'documents.sign', 'messages.send'],
            'student' => ['portal.open', 'child_records.view', 'absences.report', 'documents.sign', 'messages.send'],
            'teacher' => ['portal.open', 'messages.send', 'class_records.edit'],
            'principal' => ['portal.open', 'leave_requests.decide'],
        ],
    ],

    // Heikle Schritte der Administration nur mit frischer Bestätigung (KONZEPT-ADMIN AD8)
    'step_up' => [
        'routes' => true,
        'path' => 'bestaetigen',
        'middleware' => ['web', 'auth', 'zweiter-faktor'],
        'view' => 'bestaetigen',
        'home' => '/admin',
        'own_factor' => false,
    ],

    // E-Mail nur über die Umgebung (MAIL_*); ohne Versand zeigt die Administration Links zum Weitergeben
    'mail' => ['environment' => true, 'routes' => false],

    // Dienstkonten: andere Module liefern Stammdaten und Schuldaten und lesen Absenzen
    'service_accounts' => [
        'scopes' => [
            'portal:master_data.write' => 'Klassen, Lernende und Beziehungen liefern',
            'portal:school_records.write' => 'Noten, Journaleinträge und Aufgaben liefern',
            'portal:absences.read' => 'Absenzen lesen',
            'portal:absences.write' => 'Absenzen erfassen und entscheiden',
            'portal:signature_requests.read' => 'Stand der Unterschriften lesen (ohne Bild)',
        ],
        'scope_abilities' => [
            'portal:master_data.write' => 'administration.access',
            'portal:school_records.write' => 'administration.access',
            'portal:absences.read' => 'administration.access',
            'portal:absences.write' => 'administration.access',
            'portal:signature_requests.read' => 'administration.access',
        ],
        'ability' => 'administration.access',
        'manage_all_ability' => 'administration.access',
    ],

    // Suchmaschinen: nur diese Seiten und nur mit PORTAL_SUCHMASCHINEN=true (AppServiceProvider)
    'search_index' => [
        'enabled' => true,
        'public_paths' => ['/', '/hilfe', '/entwickler', '/versionen', '/impressum', '/datenschutz', '/rechtliches'],
        'asset_paths' => ['/build/'],
        'setting' => null,
    ],

    // PDF zum Unterschreiben im eigenen Rahmen
    'security_headers' => [
        'frame_src' => ["'self'"],
        'hsts' => 'max-age=31536000; includeSubDomains',
    ],

    // Personendaten: keine Zugriffe aus fremden Websites
    'cors' => [
        'paths' => [],
        'allowed_methods' => ['GET'],
        'allowed_origins' => [],
        'allowed_origins_patterns' => [],
        'allowed_headers' => [],
        'exposed_headers' => [],
        'max_age' => 0,
        'supports_credentials' => false,
    ],
];
