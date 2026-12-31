# EduKSX-Portal

Portal für Eltern sowie Schülerinnen und Schüler: Absenzen, Noten, Prüfungen, Journal, Aufgaben, Unterschriften und Nachrichten als installierbare Web-App – die Schnittstelle nach aussen zur EduKSX-Plattform.

**Stand:** Version 0.2.0, zum Ausprobieren mit erfundenen Daten. Vor echten Daten sind Datenschutz-Folgenabschätzung und
Vorabkontrolle offen ([docs/DATENSCHUTZ.md](docs/DATENSCHUTZ.md)).

| Start | Noten | Unterschreiben | Mitteilung |
| --- | --- | --- | --- |
| ![Start mit dem, was zu erledigen ist](docs/bilder/start.png) | ![Noten eines Kindes](docs/bilder/noten.png) | ![Unterschrift mit dem Finger](docs/bilder/unterschreiben.png) | ![Mitteilung der Lehrperson](docs/bilder/nachricht.png) |

Alle Namen auf den Bildern sind erfunden.

## Was es kann

- **Eltern:** Absenzen melden, Noten und Prüfungen, Journal, Aufgaben, Dokumente mit dem Finger unterschreiben, Nachrichten mit Bildern und PDF,
  Umfragen beantworten und Gesprächstermine buchen. Bedienung auf Deutsch, Englisch, Albanisch, Portugiesisch, Italienisch, Türkisch,
  Serbisch oder Spanisch.
- **Lernende:** dieselben Bereiche für sich selbst, ab Volljährigkeit mit allen Rechten; dann entscheiden sie selbst, ob die Eltern noch mitlesen.
- **Lehrpersonen:** erfassen, Absenzen bestätigen, Dokumente verschicken, Nachrichten, Umfragen und Termine an Klassen.
- **Schulleitung:** entscheidet auf Wunsch der Schule über Gesuche um Dispensation, sieht sonst nichts.
- **Administration:** Konten, Klassen, Beziehungen (auch als CSV-Import), Dienstkonten, Protokoll. Inhalte zu Kindern sieht sie nicht.
- **App:** auf Handy und Computer installierbar, mit Meldungen ohne Inhalt auf dem Sperrbildschirm.
- **Schnittstelle:** `/api/v1` für Fachmodule und Connectors, beschrieben unter `/api/docs`.

## Lokal installieren

Voraussetzung ist Docker mit Compose und Git, unter Windows Docker Desktop und Git for Windows. Der Rechner braucht
rund 2 GB freien Arbeitsspeicher; davon belegt die Virenprüfung 1 bis 1,5 GB.

```bash
bash scripts/portal-aktualisieren.sh --demo          # erster Start mit erfundener Schule
bash scripts/portal-aktualisieren.sh                 # später: neuester Stand, Daten bleiben
bash scripts/portal-aktualisieren.sh --merge 12      # Pull Request 12 zeigen, nach «ja» mergen, bauen, ersetzen
bash scripts/portal-aktualisieren.sh --zweig <name>  # einen Zweig ausprobieren, ohne zu mergen
```

Unter Windows genügt ein Doppelklick auf `scripts/portal-aktualisieren.cmd`. Das Skript funktioniert auch allein in einem leeren
Ordner und holt das Repository dann selbst. Startet die neue Version nicht, läuft die vorherige weiter. Die Adresse steht am Ende
der Ausgabe (meist <http://localhost:8080>), Einstellungen in `docker/.env`.

**Erste Anmeldung:** Das Skript schreibt den Zugang nach `docker/einmalpasswort.txt`. Das Einmalpasswort gilt 72 Stunden und
führt direkt zum Setzen des eigenen Passworts. Danach die Datei löschen; sonst entfernt sie der nächste Lauf. Die Adresse des
ersten Kontos lässt sich mit `PORTAL_ADMIN_EMAIL=…` vor dem Aufruf bestimmen.

Beispielkonten im Demobetrieb: `eltern@`, `lernende@`, `volljaehrig@`, `lehrperson@`, `schulleitung@` und `admin@portal.example`, Passwort `portal-demo-2026`.
Meldungen auf das Gerät und die Installation als App verlangen HTTPS oder `localhost`.

**Virenprüfung:** Der Container `eduksx-portal-viren` (ClamAV) prüft Anhänge und Dokumente. Nach dem Start braucht er etwa eine
Minute; bis dahin und bei einem Ausfall weist das Portal Dateien ab. Neue Definitionen holt er viermal am Tag von
`database.clamav.net`, Dateien verlassen den Rechner nie. Den Stand zeigt «Betrieb», testen lässt er sich mit
`docker exec -u www-data eduksx-portal php artisan portal:viren`.

## Sichern und zurückspielen

Jede Nacht entsteht eine verschlüsselte Sicherung im Docker-Volume, aufbewahrt 30 Tage. Für eine Kopie ausserhalb:

```bash
bash scripts/portal-sichern.sh --nach /pfad/zum/netzlaufwerk    # sofort sichern und kopieren
bash scripts/portal-sichern.sh --pruefen                        # ist die neuste lesbar und vollständig?
bash scripts/portal-sichern.sh --zurueckspielen                 # heutigen Stand ersetzen, nach «ja»
bash scripts/portal-sichern.sh --neuer-rechner <ordner> --schluessel <datei>
```

Unter Windows genügt ein Doppelklick auf `scripts/portal-sichern.cmd`. **Wichtig:** `docker/wiederherstellung.txt` getrennt von den
Kopien aufbewahren, z. B. im Passwortmanager, und danach löschen. Ohne diese Datei ist keine Sicherung lesbar.

## Entwickeln

```bash
composer install && npm ci && cp .env.example .env && php artisan key:generate
php artisan migrate && composer dev    # PostgreSQL 18 nach .env; Demodaten mit PORTAL_DEMO=true und «php artisan portal:demo»
composer ci:check                      # alle Prüfungen
```

Konzept: [docs/KONZEPT-PORTAL.md](docs/KONZEPT-PORTAL.md). Offene Fragen: [docs/FRAGEN.md](docs/FRAGEN.md).

## Mitmachen

Fehler, Verbesserungen und Ideen bitte über die Issue-Formulare melden. Wie Meldungen freigegeben und umgesetzt
werden, steht in [CONTRIBUTING.md](CONTRIBUTING.md) und [docs/GITHUB-ABLAUF.md](docs/GITHUB-ABLAUF.md).
Sicherheitslücken bitte nicht öffentlich melden, sondern wie in [SECURITY.md](SECURITY.md) beschrieben.

## Versionen

Änderungen stehen im [CHANGELOG.md](CHANGELOG.md). Releases entstehen nach Freigabe automatisch (`VERSION`,
Workflow `release.yml`).

## Unterstützen

[![GitHub Sponsors](docs/unterstuetzen-github-sponsors.svg)](https://github.com/sponsors/MarkusKeller8200)
[![Unterstützen auf Ko-fi](docs/unterstuetzen-ko-fi.svg)](https://ko-fi.com/markussxch)

Weitere Wege, auch ohne Geld: [docs/UNTERSTUETZEN.md](docs/UNTERSTUETZEN.md)
