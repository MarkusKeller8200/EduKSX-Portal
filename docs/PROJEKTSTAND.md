# EduKSX-Portal – Projektstand

> Stand 2026-12-24 (03:12): 0.2.0 ist umgesetzt und als Pull Request im Beta-Test. Es läuft lokal in Docker mit erfundenen Daten.
> Als Nächstes: testen, Fragen in [FRAGEN.md](FRAGEN.md) beantworten, Datenschutz-Folgenabschätzung (#3).

## Umgesetzt

Konzept für alle Bereiche: [KONZEPT-PORTAL.md](KONZEPT-PORTAL.md).

| Bereich | Issue | Status | Seit Version |
| --- | --- | --- | --- |
| Anmeldung, Rollen, Bezug Eltern–Kind | #5 | Im Test | 0.2.0 |
| Absenzen | #6 | Im Test | 0.2.0 |
| Noten und Prüfungsresultate | #7 | Im Test | 0.2.0 |
| Journal | #8 | Im Test | 0.2.0 |
| Aufgaben | #9 | Im Test | 0.2.0 |
| Dokumente unterschreiben (Finger, Name) | #10 | Im Test | 0.2.0 |
| Messenger | #11 | Im Test | 0.2.0 |
| Installierbare Web-App, Benachrichtigungen | #12 | Im Test | 0.2.0 |
| Schnittstelle `/api/v1` | #13 | Im Test | 0.2.0 |
| Skript und Docker «eduksx-portal» | #14 | Im Test | 0.2.0 |
| Erste Anmeldung mit Einmalpasswort-Datei | #5, #14 | Im Test | 0.2.0 |
| Oberfläche aus `@eduksx/ui` | #12 | Im Test | 0.2.0 |

## Offen bzw. geplant

| Punkt | Status |
| --- | --- |
| Datenschutz-Folgenabschätzung und Vorabkontrolle (#3), vorher keine echten Daten | Offen |
| Anbindung EduKSX-Sign, Ident, Connect, Registry: warten auf diese Module | Offen |
| Sicherung der Daten | Offen |
| Abschliessende Datenschutzprüfung vor dem Echtbetrieb | Offen |

## Technik

- Laravel 13, Inertia 3, React 19, PostgreSQL 18, `eduksx/core`, `@eduksx/ui`.
- Wer was sieht, steht nur in `app/Zugriff/Zugriff.php`; Abläufe in `app/Dienste/`; Seiten in `resources/js/pages/`.
- Der Container `eduksx-portal-zeitplan` verschickt Meldungen und löscht nach Fristen.
- Prüfen: `composer ci:check`; der Job `container` in der CI baut und startet das Image.
