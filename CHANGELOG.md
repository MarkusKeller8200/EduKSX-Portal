# Changelog – EduKSX-Portal

Format angelehnt an [Keep a Changelog](https://keepachangelog.com/de/), Versionen nach
[Semantic Versioning](https://semver.org/lang/de/) (MAJOR.MINOR.PATCH). Neue Einträge kommen laufend unter
**Unveröffentlicht**; `python3 .github/blueprint/release.py set X.Y.Z --commit` macht daraus eine Version.

## [Unveröffentlicht]

### Neu

- Anmeldung mit Einladung, zweitem Faktor und Passkeys; Rollen Eltern, Lernende, Lehrperson, Administration (#5)
- Absenzen melden, Jokertage, Dispensation, Bestätigung durch die Lehrperson (#6)
- Noten und Prüfungsresultate mit «gesehen» (#7), Journal (#8), Aufgaben (#9)
- Dokumente mit dem Finger oder mit getipptem Namen unterschreiben, mit Nachweis; EduKSX-Sign vorbereitet (#10)
- Messenger zwischen Eltern, Lernenden und Lehrpersonen, Mitteilungen an Klassen (#11)
- Installierbare Web-App mit Meldungen ohne Inhalt, Ruhezeit und E-Mail (#12)
- Schnittstelle `/api/v1` für Fachmodule mit Beschreibung nach OpenAPI (#13)
- Skript `scripts/portal-aktualisieren.sh`: mergen, auschecken, bauen, Docker «eduksx-portal» (#14)
- Erste Anmeldung mit Einmalpasswort: Das Skript schreibt den Zugang nach `docker/einmalpasswort.txt` (#5, #14)
- Oberfläche aus den Bausteinen von `@eduksx/ui` (#12)

### Geändert

- **Repository-Einstellungen eingerichtet:** Die Einstellungen aus `.github/blueprint.toml` sind auf GitHub gesetzt
  (Workflow «Einstellungen anwenden»), die Schalter ohne API von Hand. Die erledigten Schalter und das Admin-Issue
  stehen in `.github/blueprint.toml`. (#1)
