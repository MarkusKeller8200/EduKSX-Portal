# Projektstart – EduKSX-Portal

Stand: 2026-12-24 · Status: **BESCHLOSSEN** – Projektverantwortliche:r hat die selbständige Umsetzung am 2026-12-24 freigegeben

Steckbrief aus der Start-Checkliste (`start.py --ziel …` im GitHub-Blueprint). Er ist die Grundlage für das Grundgerüst
und für die Konfiguration in `.github/blueprint.toml`. Änderungen hier festhalten und `start.py` erneut ausführen.

## Ziel

Portal für Eltern sowie Schülerinnen und Schüler: Absenzen, Noten, Prüfungen, Journal, Aufgaben, Unterschriften und Nachrichten als installierbare Web-App – die Schnittstelle nach aussen zur EduKSX-Plattform.

**Nichtziele:**

- nichts für die interne Arbeit der Schule (gehört zu Intranet bzw. zu den Fachmodulen)
- keine führenden Stammdaten von Personen und Klassen (gehören zu Connect bzw. Registry)
- keine Bearbeitung eingegangener Formulare (Ablauf in Flow, das Portal zeigt den Stand)
- keine eigene Signatur-Infrastruktur (EduKSX-Sign)

## Datenschutz

- Zielgruppe: öffentliche Organe
- Anwendbares Recht: IDG (Kanton Zürich)
- Daten: besonders schützenswert · Schutzbedarf: **vertraulich**

Die Zuordnung ist eine Arbeitshilfe, keine Rechtsberatung; bei öffentlichen Organen die zuständige
Datenschutzstelle einbeziehen (z. B. Vorabkontrolle bzw. Datenschutz-Folgenabschätzung).

## Antworten

| Frage                                                                     | Antwort                                                                                                                                                                                                                                                                                                                                      |
| ------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Wie heisst das Projekt (voller Name)?                                     | EduKSX-Portal                                                                                                                                                                                                                                                                                                                                |
| Was soll das Projekt leisten, und für wen? (ein bis zwei Sätze)           | Portal für Eltern sowie Schülerinnen und Schüler: Absenzen, Noten, Prüfungen, Journal, Aufgaben, Unterschriften und Nachrichten als installierbare Web-App – die Schnittstelle nach aussen zur EduKSX-Plattform.                                                                                                                             |
| Was gehört ausdrücklich nicht dazu (Nichtziele)?                          | nichts für die interne Arbeit der Schule (gehört zu Intranet bzw. zu den Fachmodulen), keine führenden Stammdaten von Personen und Klassen (gehören zu Connect bzw. Registry), keine Bearbeitung eingegangener Formulare (Ablauf in Flow, das Portal zeigt den Stand), keine eigene Signatur-Infrastruktur (EduKSX-Sign)                     |
| Welcher Kurzname soll in den Release-Titeln stehen?                       | Portal                                                                                                                                                                                                                                                                                                                                       |
| Ist es eine Web-Anwendung, eine Desktop-Anwendung oder beides?            | web                                                                                                                                                                                                                                                                                                                                          |
| Wer nutzt die Anwendung?                                                  | öffentliche Organe                                                                                                                                                                                                                                                                                                                           |
| Welche öffentlichen Organe?                                               | Kanton Zürich                                                                                                                                                                                                                                                                                                                                |
| Ist das Repository neu oder gibt es es schon?                             | neu                                                                                                                                                                                                                                                                                                                                          |
| Wer gibt Issues und Releases frei (Rolle genügt)?                         | Projektverantwortliche:r                                                                                                                                                                                                                                                                                                                     |
| Arbeitest du allein oder im Team?                                         | allein                                                                                                                                                                                                                                                                                                                                       |
| Ist das Repository öffentlich oder privat?                                | öffentlich                                                                                                                                                                                                                                                                                                                                   |
| Unter welcher Lizenz steht der Code?                                      | AGPL-3.0-or-later                                                                                                                                                                                                                                                                                                                            |
| Auf wen lautet die Lizenz?                                                | Markus Keller                                                                                                                                                                                                                                                                                                                                |
| Über welches Konto kann man das Projekt mit GitHub Sponsors unterstützen? | MarkusKeller8200                                                                                                                                                                                                                                                                                                                             |
| Und über welchen Namen bei Ko-fi?                                         | markussxch                                                                                                                                                                                                                                                                                                                                   |
| In welchen Programmiersprachen wird entwickelt?                           | PHP, JavaScript / TypeScript                                                                                                                                                                                                                                                                                                                 |
| Welcher Grundsatz gilt für Abhängigkeiten?                                | geprüfte Pakete                                                                                                                                                                                                                                                                                                                              |
| Wo läuft die Web-Anwendung?                                               | eigener Server / VPS (Docker)                                                                                                                                                                                                                                                                                                                |
| Wie kommt die Anwendung zu den Nutzer:innen?                              | Server, GitHub Pages                                                                                                                                                                                                                                                                                                                         |
| Welches Framework bzw. welche Grundlage?                                  | Laravel 13 + Inertia 3 + React 19 (TypeScript, @eduksx/ui, Tailwind 4), eduksx/core, PostgreSQL 18 (Entscheid E4)                                                                                                                                                                                                                                  |
| Braucht es getrennte Umgebungen für Entwicklung, Test und Produktion?     | entwicklung, test, produktion                                                                                                                                                                                                                                                                                                                |
| Welche Daten verarbeitet die Anwendung?                                   | besonders schützenswert                                                                                                                                                                                                                                                                                                                      |
| Welcher Schutzbedarf gilt für die Daten (Klassifizierung)?                | vertraulich                                                                                                                                                                                                                                                                                                                                  |
| Welche Anmeldungen und Zugänge braucht es?                                | eigene Benutzerkonten                                                                                                                                                                                                                                                                                                                        |
| Welche Topics (Schlagwörter) kommen zu «About»? Mindestens drei.          | eduksx, schule, elternportal, education, laravel, pwa, react                                                                                                                                                                                                                                                                                 |
| Welche Website steht bei «About»?                                         | automatisch                                                                                                                                                                                                                                                                                                                                  |
| In welchen Sprachen wird die Oberfläche ausgeliefert?                     | de-CH                                                                                                                                                                                                                                                                                                                                        |
| Gibt es Plugins oder Module mit eigener Version?                          | nein                                                                                                                                                                                                                                                                                                                                         |
| Mit welchem Befehl laufen alle Prüfungen?                                 | composer ci:check                                                                                                                                                                                                                                                                                                                            |
| In welcher Datei steht die Versionsnummer?                                | VERSION                                                                                                                                                                                                                                                                                                                                      |
| Mit welcher Version startet das Projekt?                                  | 0.1.0                                                                                                                                                                                                                                                                                                                                        |
| Mit welchen KI-Agenten wird gearbeitet?                                   | Claude                                                                                                                                                                                                                                                                                                                                       |
| Wie heisst der erste Meilenstein?                                         | 0.2.0 – Portal für Eltern und Lernende                                                                                                                                                                                                                                                                                                       |
| Übergabe und Projektstand auch als Kopie im Claude-Projekt führen?        | nein                                                                                                                                                                                                                                                                                                                                         |
| Welche ersten Funktionen gehören in diesen Meilenstein?                   | Anmeldung, Rollen und Bezug Eltern–Kind, Absenzen melden und einsehen, Noten und Prüfungsresultate, Journaleinträge, Aufgaben, Dokumente unterschreiben (Finger, EduKSX-Sign), Messenger, Installierbare Web-App (PWA) und Benachrichtigungen, Schnittstelle für Fachmodule (API), Skript: mergen, auschecken, bauen, Docker «eduksx-portal» |

## Grundgerüst

Vorschlag für Aufbau, Ordner und erste Dateien – wird vor dem Anlegen mit Projektverantwortliche:r
abgestimmt (Status je Punkt: BESCHLOSSEN, EMPFOHLEN, OFFEN, ZU PRÜFEN):

| Punkt        | Vorschlag                                                                                                                                  | Status |
| ------------ | ------------------------------------------------------------------------------------------------------------------------------------------ | ------ |
| Technik      | PHP, JavaScript / TypeScript · Laravel 13 + Inertia 3 + React 19 (TypeScript, @eduksx/ui, Tailwind 4), eduksx/core, PostgreSQL 18 (Entscheid E4) | BESCHLOSSEN |
| Ordner       | Quellcode, `tests/`, `docs/`                                                                                                               | BESCHLOSSEN |
| Prüfungen    | `composer ci:check` (Workflow «pruefungen»)                                                                                                | BESCHLOSSEN |
| Version      | `VERSION` mit 0.1.0                                                                                                                        | BESCHLOSSEN |
| Auslieferung | Server, GitHub Pages                                                                                                                       | BESCHLOSSEN |

## Erster Meilenstein: 0.2.0 – Portal für Eltern und Lernende

- [ ] Anmeldung, Rollen und Bezug Eltern–Kind
- [ ] Absenzen melden und einsehen
- [ ] Noten und Prüfungsresultate
- [ ] Journaleinträge
- [ ] Aufgaben
- [ ] Dokumente unterschreiben (Finger, EduKSX-Sign)
- [ ] Messenger
- [ ] Installierbare Web-App (PWA) und Benachrichtigungen
- [ ] Schnittstelle für Fachmodule (API)
- [ ] Skript: mergen, auschecken, bauen, Docker «eduksx-portal»

Diese Punkte werden nach Bestätigung als Issues mit Testliste angelegt (vom Blueprint aus:
`python3 .github/blueprint/apply.py --ziel ../projekt --funktionen-anlegen`; bereits vorhandene Titel werden übersprungen).
