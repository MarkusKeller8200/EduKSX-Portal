# EduKSX-Portal – Projektstand

> Stand 2026-12-28: 0.2.0 mit den Ergänzungen #19–#23 ist umgesetzt und im Beta-Test, EduKSX-UI 0.18.0 (#26) liegt als Pull Request vor. Es läuft lokal in Docker mit erfundenen Daten.
> Als Nächstes: testen, Fragen in [FRAGEN.md](FRAGEN.md) beantworten, Entwurf der Datenschutz-Folgenabschätzung (#3) prüfen lassen.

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
| Sicherung und Zurückspielen | #19 | Im Test | 0.2.0 |
| «Meine Rechte» im Konto | #20 | Im Test | 0.2.0 |
| Gesuche an die Schulleitung | #21 | Im Test | 0.2.0 |
| Anhänge im Messenger | #22 | Im Test | 0.2.0 |
| Sprachen für Eltern und Lernende | #23 | Im Test | 0.2.0 |
| Oberfläche auf `@eduksx/ui` 0.18.0 | #26 | In Arbeit | 0.2.0 |

## Offen bzw. geplant

| Punkt | Status |
| --- | --- |
| [Folgenabschätzung](DATENSCHUTZ-FOLGENABSCHAETZUNG.md) prüfen lassen und Vorabkontrolle klären (#3), vorher keine echten Daten | In Arbeit |
| Anbindung EduKSX-Sign, Ident, Connect, Registry: warten auf diese Module | Offen |
| Seitenübersicht und «Meine Rechte» auf die Bausteine von EduKSX-UI umstellen (#27, `triage`) | Offen |
| Übersetzungen durch Fachleute prüfen (F27) | Offen |
| Abschliessende Datenschutzprüfung vor dem Echtbetrieb | Offen |

## Technik

- Laravel 13, Inertia 3, React 19, PostgreSQL 18, `eduksx/core`, `@eduksx/ui`.
- Wer was sieht, steht nur in `app/Zugriff/Zugriff.php`; Abläufe in `app/Dienste/`; Seiten in `resources/js/pages/`.
- Der Container `eduksx-portal-zeitplan` verschickt Meldungen löscht nach Fristen und sichert täglich.
- Texte der Oberfläche stehen als `t('Deutsch')`; Übersetzungen in `lang/`, fehlende zeigt `php scripts/uebersetzung-schluessel.php --fehlend`.
- Prüfen: `composer ci:check`; der Job `container` in der CI baut und startet das Image.
