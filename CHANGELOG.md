# Changelog – EduKSX-Portal

Format angelehnt an [Keep a Changelog](https://keepachangelog.com/de/), Versionen nach
[Semantic Versioning](https://semver.org/lang/de/) (MAJOR.MINOR.PATCH). Neue Einträge kommen laufend unter
**Unveröffentlicht**; `python3 .github/blueprint/release.py set X.Y.Z --commit` macht daraus eine Version.

## [Unveröffentlicht]

### Neu

- «Meine Rechte» zeigt zusätzlich, wer die eigenen Angaben sieht (#27)
- Unterlagen für die Vorabkontrolle als Entwurf: Texte für das Formular, ISDS-Konzept, Vorlage der Rechtsgrundlagenanalyse (#3)
- Volljährige Lernende geben ihren Eltern den Zugang frei, je Person und jederzeit widerrufbar; Eltern lesen dann nur (#32)
- Anhänge und Dokumente werden auf dem eigenen Server auf Viren geprüft; ohne Prüfung und bei geschützten PDF wird nichts gespeichert (#35)
- Elternkonten ohne Kind an der Schule werden nach 3 Monaten gesperrt, mit Ankündigung mindestens 14 Tage vorher (#38)
- Umfragen mit zwei bis sechs Antworten und Termine zum Buchen an einer Mitteilung; die Antworten sieht nur die Lehrperson (#34)
- Klassen, Lernende, Eltern und Beziehungen aus einer CSV-Datei importieren, mit Vorschau und ohne die Datei aufzubewahren (#37)
- Bedienung für Eltern und Lernende auch auf Türkisch, Serbisch und Spanisch (#33)

### Geändert

- `eduksx/core` auf 0.19.0 (bisher 0.12.0-beta.12), mit fünf Migrationen für Sicherheitsprotokoll und Servicekonten; sie laufen beim Start
- Seitenübersicht mit Suche und «Meine Rechte» aus den Bausteinen von `@eduksx/ui` (#27)
- Alle 27 gesammelten Fragen sind beantwortet und in Konzept und Folgenabschätzung nachgeführt; Folgearbeit in #32 bis #39

### Behoben

- Gemeldete Lücken in Fremdpaketen geschlossen (`egulias/email-validator`, `league/commonmark`, `vite-plus` und weitere)
- Bild der Unterschrift wird ohne angehängte Daten gespeichert
- Einsicht von Lehrpersonen in Dokumente und die Zuteilung zu Klassen stehen im Sicherheitsprotokoll
- Im Container endete die Anmeldung schon nach 2 statt nach 8 Stunden ohne Nutzung

## [0.2.0] – 2026-12-28

### In Kürze

- Eltern und Lernende sehen im Portal Absenzen, Noten, Aufgaben und Nachrichten an einem Ort.
- Eltern melden Absenzen, unterschreiben Dokumente und schreiben der Lehrperson direkt am Handy.
- Diese Version ist zum Ausprobieren mit erfundenen Daten. Echte Daten kommen erst nach der Prüfung des Datenschutzes.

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
- Tägliche verschlüsselte Sicherung; `scripts/portal-sichern.sh` sichert, prüft, spielt zurück und baut auf einem neuen Rechner auf (#19)
- «Meine Rechte» im Konto: was ich sehe und darf, und wer meine Angaben sieht (#20)
- Rolle Schulleitung, die auf Wunsch der Schule über Gesuche um Dispensation entscheidet (#21)
- Bilder und PDF an Nachrichten, verschlüsselt und ohne Aufnahmeort (#22)
- Bedienung für Eltern und Lernende auf Englisch, Albanisch, Portugiesisch und Italienisch (#23)
- Entwurf der Datenschutz-Folgenabschätzung (#3)

### Geändert

- Oberfläche auf `@eduksx/ui` 0.18.0: wählbare Stile Klassisch, Campus, Bühne und Clay, Anzahl ungelesener Einträge in der
  Seitenleiste, alle Pflichtlinks in der Fusszeile, übersetzte Bausteine. Neu ausgeliefert: Schrift Space Grotesk (#26)
- **Repository-Einstellungen eingerichtet:** Die Einstellungen aus `.github/blueprint.toml` sind auf GitHub gesetzt
  (Workflow «Einstellungen anwenden»), die Schalter ohne API von Hand. Die erledigten Schalter und das Admin-Issue
  stehen in `.github/blueprint.toml`. (#1)
