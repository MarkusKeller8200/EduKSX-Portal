# EduKSX-Portal – Projektstand

> Stand 2026-12-31: Version 0.2.0 ist abgeschlossen (#5–#14, #19–#23, #26). Sie läuft lokal in Docker mit erfundenen Daten.
> Als Nächstes: 0.3.0. #27 und die Unterlagen für die Vorabkontrolle (#3) liegen vor, #32, #35 und #38 sind im Test,
> #33, #34 und #37 freigegeben. #36 und #39 warten auf Anbieter und Vertrag.

## Umgesetzt

Konzept für alle Bereiche: [KONZEPT-PORTAL.md](KONZEPT-PORTAL.md).

| Bereich | Issue | Status | Seit Version |
| --- | --- | --- | --- |
| Anmeldung, Rollen, Bezug Eltern–Kind | #5 | Erledigt | 0.2.0 |
| Absenzen | #6 | Erledigt | 0.2.0 |
| Noten und Prüfungsresultate | #7 | Erledigt | 0.2.0 |
| Journal | #8 | Erledigt | 0.2.0 |
| Aufgaben | #9 | Erledigt | 0.2.0 |
| Dokumente unterschreiben (Finger, Name) | #10 | Erledigt | 0.2.0 |
| Messenger | #11 | Erledigt | 0.2.0 |
| Installierbare Web-App, Benachrichtigungen | #12 | Erledigt | 0.2.0 |
| Schnittstelle `/api/v1` | #13 | Erledigt | 0.2.0 |
| Skript und Docker «eduksx-portal» | #14 | Erledigt | 0.2.0 |
| Erste Anmeldung mit Einmalpasswort-Datei | #5, #14 | Erledigt | 0.2.0 |
| Oberfläche aus `@eduksx/ui` | #12 | Erledigt | 0.2.0 |
| Sicherung und Zurückspielen | #19 | Erledigt | 0.2.0 |
| «Meine Rechte» im Konto | #20 | Erledigt | 0.2.0 |
| Gesuche an die Schulleitung | #21 | Erledigt | 0.2.0 |
| Anhänge im Messenger | #22 | Erledigt | 0.2.0 |
| Sprachen für Eltern und Lernende | #23 | Erledigt | 0.2.0 |
| Oberfläche auf `@eduksx/ui` 0.18.0 | #26 | Erledigt | 0.2.0 |
| Seitenübersicht und «Meine Rechte» aus `@eduksx/ui`, «Wer Ihre Angaben sieht» | #27 | Im Test | 0.3.0 |
| Zugang der Eltern nach der Volljährigkeit mit Zustimmung des Kindes | #32 | Im Test | 0.3.0 |
| Virenprüfung für Anhänge und Dokumente auf dem eigenen Server | #35 | Im Test | 0.3.0 |
| Elternkonten ohne Kind nach 3 Monaten sperren | #38 | Im Test | 0.3.0 |

## Offen bzw. geplant

| Punkt | Status |
| --- | --- |
| [Unterlagen für die Vorabkontrolle](vorabkontrolle/README.md) (#3): prüfen, ergänzen und einreichen muss die Schule, vorher keine echten Daten | Im Test |
| Türkisch, Serbisch und Spanisch (#33, freigegeben) | Offen |
| Umfragen und Termine im Messenger (#34, freigegeben) | Offen |
| Testumgebung im Internet (#36, `triage`) | Offen |
| Import aus CSV mit Vorschau (#37, freigegeben) | Offen |
| Kopien der Sicherung in einen Speicher in der Schweiz (#39, `triage`) | Offen |
| Fremdkomponenten prüfen (#17) | Offen |
| Anbindung EduKSX-Sign, Ident, Connect, Registry: warten auf diese Module | Offen |
| Übersetzungen durch Personen der Schule gegenlesen (#29, F27) | Offen |
| Abschliessende Datenschutzprüfung vor dem Echtbetrieb | Offen |

## Technik

- Laravel 13, Inertia 3, React 19, PostgreSQL 18, `eduksx/core`, `@eduksx/ui`.
- Wer was sieht, steht nur in `app/Zugriff/Zugriff.php`; Abläufe in `app/Dienste/`; Seiten in `resources/js/pages/`.
- Der Container `eduksx-portal-zeitplan` verschickt Meldungen, löscht nach Fristen und sichert täglich. `eduksx-portal-viren` prüft Dateien auf Viren (rund 1 GB Arbeitsspeicher).
- Texte der Oberfläche stehen als `t('Deutsch')`; Übersetzungen in `lang/`, fehlende zeigt `php scripts/uebersetzung-schluessel.php --fehlend`.
- Prüfen: `composer ci:check`; der Job `container` in der CI baut und startet das Image.
