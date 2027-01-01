# Lizenzen

Eigene Einschätzungen (Rechte am Code, Dienste, Vorlagen) gehören hierher; beim Neuerzeugen ersetzt `third_party.py --lizenzen` nur den markierten Block unten.

## Komponenten und Lizenzen

<!-- third-party:liste -->

Erzeugt aus `docs/third-party.json` mit `python3 .github/blueprint/third_party.py --lizenzen`. Die Spalte «Vermarkten» sagt, ob ein vermarktetes bzw. kostenpflichtiges Angebot die Komponente so einsetzen darf.

### Dieses Projekt

| Komponente                                                         | Verwendung     | Lizenz            | Vermarkten |
| ------------------------------------------------------------------ | -------------- | ----------------- | ---------- |
| [EduKSX-Portal](https://github.com/MarkusKeller8200/EduKSX-Portal) | Dieses Projekt | AGPL-3.0-or-later | ❔ offen   |

### Im Programm bzw. auf dem Server enthalten

| Komponente                                                                                             | Verwendung                                                                                  | Lizenz               | Vermarkten |
| ------------------------------------------------------------------------------------------------------ | ------------------------------------------------------------------------------------------- | -------------------- | ---------- |
| [@eduksx/ui](https://github.com/MarkusKeller8200/EduKSX-UI)                                            | Kopf- und Fusszeile, Farben, Bausteine der EduKSX-Oberfläche                                | MIT                  | ❔ offen   |
| [@fontsource-variable/inter](https://www.npmjs.com/package/@fontsource-variable/inter)                 | Schrift Inter, vom eigenen Server                                                           | OFL-1.1              | ❔ offen   |
| [@fontsource-variable/space-grotesk](https://www.npmjs.com/package/@fontsource-variable/space-grotesk) | Schrift Space Grotesk für Titel in den Stilen Campus und Bühne, vom eigenen Server          | OFL-1.1              | ❔ offen   |
| [@inertiajs/react](https://www.npmjs.com/package/@inertiajs/react)                                     | Verbindung von Laravel und React                                                            | MIT                  | ❔ offen   |
| [@scalar/api-reference](https://www.npmjs.com/package/@scalar/api-reference)                           | Ansicht der Schnittstelle unter /api/docs                                                   | MIT                  | ❔ offen   |
| [clsx](https://www.npmjs.com/package/clsx)                                                             | Klassen zusammensetzen                                                                      | MIT                  | ❔ offen   |
| [qrcode](https://www.npmjs.com/package/qrcode)                                                         | QR-Code beim Einrichten des zweiten Faktors                                                 | MIT                  | ❔ offen   |
| [react](https://www.npmjs.com/package/react)                                                           | Oberfläche                                                                                  | MIT                  | ❔ offen   |
| [react-dom](https://www.npmjs.com/package/react-dom)                                                   | Oberfläche                                                                                  | MIT                  | ❔ offen   |
| [tailwind-merge](https://www.npmjs.com/package/tailwind-merge)                                         | Klassen zusammensetzen                                                                      | MIT                  | ❔ offen   |
| [eduksx/core](https://github.com/MarkusKeller8200/EduKSX-Core)                                         | Anmeldung, Dienstkonten, Protokolle, Einstellungen                                          | MIT                  | ❔ offen   |
| [inertiajs/inertia-laravel](https://github.com/inertiajs/inertia-laravel)                              | Verbindung von Laravel und React                                                            | MIT                  | ❔ offen   |
| [laravel/framework](https://github.com/laravel/framework)                                              | Grundlage der Anwendung                                                                     | MIT                  | ❔ offen   |
| [laravel/tinker](https://github.com/laravel/tinker)                                                    | Konsole für den Betrieb                                                                     | MIT                  | ❔ offen   |
| [web-auth/webauthn-lib](https://github.com/web-auth/webauthn-lib)                                      | Passkeys                                                                                    | MIT                  | ❔ offen   |
| [PostgreSQL 18](https://www.postgresql.org)                                                            | Datenbank (Image postgres:18)                                                               | PostgreSQL           | ❔ offen   |
| [ClamAV 1.5](https://www.clamav.net)                                                                   | Virenprüfung in eigenem Container (Image clamav/clamav:1.5), nur über das Netz angesprochen | GPL-2.0-only         | ❔ offen   |
| [PHP 8.5 mit Apache](https://hub.docker.com/_/php)                                                     | Basis-Image der Laufzeit (php:8.5-apache)                                                   | PHP-3.01, Apache-2.0 | ❔ offen   |

### Bau, Tests und Entwicklung (nicht ausgeliefert)

| Komponente                                                                                           | Verwendung                                           | Lizenz       | Vermarkten |
| ---------------------------------------------------------------------------------------------------- | ---------------------------------------------------- | ------------ | ---------- |
| [@inertiajs/vite](https://www.npmjs.com/package/@inertiajs/vite)                                     | Inertia im Bau                                       | MIT          | ❔ offen   |
| [@tailwindcss/vite](https://www.npmjs.com/package/@tailwindcss/vite)                                 | Bau der Stile                                        | MIT          | ❔ offen   |
| [@types/qrcode](https://www.npmjs.com/package/@types/qrcode)                                         | Typen                                                | MIT          | ❔ offen   |
| [@types/react](https://www.npmjs.com/package/@types/react)                                           | Typen                                                | MIT          | ❔ offen   |
| [@types/react-dom](https://www.npmjs.com/package/@types/react-dom)                                   | Typen                                                | MIT          | ❔ offen   |
| [@vitejs/plugin-react](https://www.npmjs.com/package/@vitejs/plugin-react)                           | React im Bau                                         | MIT          | ❔ offen   |
| [laravel-vite-plugin](https://www.npmjs.com/package/laravel-vite-plugin)                             | Vite in Laravel                                      | MIT          | ❔ offen   |
| [tailwindcss](https://www.npmjs.com/package/tailwindcss)                                             | Stile                                                | MIT          | ❔ offen   |
| [typescript](https://www.npmjs.com/package/typescript)                                               | Typprüfung                                           | Apache-2.0   | ❔ offen   |
| [vite](https://www.npmjs.com/package/vite)                                                           | Bau der Oberfläche                                   | MIT          | ❔ offen   |
| [@rolldown/plugin-babel](https://www.npmjs.com/package/@rolldown/plugin-babel)                       | React Compiler im Bau                                | MIT          | ❔ offen   |
| [@types/node](https://www.npmjs.com/package/@types/node)                                             | Typen                                                | MIT          | ❔ offen   |
| [babel-plugin-react-compiler](https://www.npmjs.com/package/babel-plugin-react-compiler)             | React Compiler                                       | MIT          | ❔ offen   |
| [concurrently](https://www.npmjs.com/package/concurrently)                                           | Entwicklungsserver                                   | MIT          | ❔ offen   |
| [vite-plus](https://www.npmjs.com/package/vite-plus)                                                 | Formatierung und Prüfung der Oberfläche              | MIT          | ❔ offen   |
| [@rollup/rollup-linux-x64-gnu](https://www.npmjs.com/package/@rollup/rollup-linux-x64-gnu)           | Bau der Oberfläche auf dieser Plattform (freiwillig) | MIT          | ❔ offen   |
| [@rollup/rollup-win32-x64-msvc](https://www.npmjs.com/package/@rollup/rollup-win32-x64-msvc)         | Bau der Oberfläche auf dieser Plattform (freiwillig) | MIT          | ❔ offen   |
| [@tailwindcss/oxide-linux-x64-gnu](https://www.npmjs.com/package/@tailwindcss/oxide-linux-x64-gnu)   | Bau der Oberfläche auf dieser Plattform (freiwillig) | MIT          | ❔ offen   |
| [@tailwindcss/oxide-win32-x64-msvc](https://www.npmjs.com/package/@tailwindcss/oxide-win32-x64-msvc) | Bau der Oberfläche auf dieser Plattform (freiwillig) | MIT          | ❔ offen   |
| [lightningcss-linux-x64-gnu](https://www.npmjs.com/package/lightningcss-linux-x64-gnu)               | Bau der Oberfläche auf dieser Plattform (freiwillig) | MPL-2.0      | ❔ offen   |
| [lightningcss-win32-x64-msvc](https://www.npmjs.com/package/lightningcss-win32-x64-msvc)             | Bau der Oberfläche auf dieser Plattform (freiwillig) | MPL-2.0      | ❔ offen   |
| [fakerphp/faker](https://github.com/FakerPHP/Faker)                                                  | Erfundene Testdaten                                  | MIT          | ❔ offen   |
| [larastan/larastan](https://github.com/larastan/larastan)                                            | Statische Analyse                                    | MIT          | ❔ offen   |
| [laravel/pail](https://github.com/laravel/pail)                                                      | Protokoll beim Entwickeln                            | MIT          | ❔ offen   |
| [laravel/pao](https://github.com/laravel/pao)                                                        | Ausgabe der Werkzeuge für KI-Agenten                 | MIT          | ❔ offen   |
| [laravel/pint](https://github.com/laravel/pint)                                                      | Formatierung PHP                                     | MIT          | ❔ offen   |
| [mockery/mockery](https://github.com/mockery/mockery)                                                | Tests                                                | BSD-3-Clause | ❔ offen   |
| [nunomaduro/collision](https://github.com/nunomaduro/collision)                                      | Fehleranzeige beim Entwickeln                        | MIT          | ❔ offen   |
| [phpunit/phpunit](https://github.com/sebastianbergmann/phpunit)                                      | Tests                                                | BSD-3-Clause | ❔ offen   |

### Online-Dienste

| Komponente                                                                                                                                                            | Verwendung                                                                                    | Lizenz                         | Vermarkten |
| --------------------------------------------------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------- | ------------------------------ | ---------- |
| [Apple Push (web.push.apple.com)](https://developer.apple.com/documentation/usernotifications)                                                                        | Weckruf für Meldungen, ohne Inhalt; nur mit Zustimmung der Person, für die Schule abschaltbar | Dienst des Browser-Herstellers | ❔ offen   |
| [Firebase Cloud Messaging (fcm.googleapis.com)](https://firebase.google.com/docs/cloud-messaging)                                                                     | Weckruf für Meldungen, ohne Inhalt; nur mit Zustimmung der Person, für die Schule abschaltbar | Dienst des Browser-Herstellers | ❔ offen   |
| [Mozilla Autopush](https://mozilla-push-service.readthedocs.io)                                                                                                       | Weckruf für Meldungen, ohne Inhalt; nur mit Zustimmung der Person, für die Schule abschaltbar | Dienst des Browser-Herstellers | ❔ offen   |
| [Windows Push Notification Services](https://learn.microsoft.com/windows/apps/design/shell/tiles-and-notifications/windows-push-notification-services--wns--overview) | Weckruf für Meldungen, ohne Inhalt; nur mit Zustimmung der Person, für die Schule abschaltbar | Dienst des Browser-Herstellers | ❔ offen   |

**Noch zu klären (Vermarkten):** @eduksx/ui, @fontsource-variable/inter, @fontsource-variable/space-grotesk, @inertiajs/react, @inertiajs/vite, @scalar/api-reference, @tailwindcss/vite, @types/qrcode, @types/react, @types/react-dom, @vitejs/plugin-react, clsx, laravel-vite-plugin, qrcode, react, react-dom, tailwind-merge, tailwindcss, typescript, vite, @rolldown/plugin-babel, @types/node, babel-plugin-react-compiler, concurrently, vite-plus, @rollup/rollup-linux-x64-gnu, @rollup/rollup-win32-x64-msvc, @tailwindcss/oxide-linux-x64-gnu, @tailwindcss/oxide-win32-x64-msvc, lightningcss-linux-x64-gnu, lightningcss-win32-x64-msvc, eduksx/core, inertiajs/inertia-laravel, laravel/framework, laravel/tinker, web-auth/webauthn-lib, fakerphp/faker, larastan/larastan, laravel/pail, laravel/pao, laravel/pint, mockery/mockery, nunomaduro/collision, phpunit/phpunit, PostgreSQL 18, ClamAV 1.5, PHP 8.5 mit Apache, Apple Push (web.push.apple.com), Firebase Cloud Messaging (fcm.googleapis.com), Mozilla Autopush, Windows Push Notification Services

<!-- /third-party:liste -->
