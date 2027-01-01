# Datenschutz – EduKSX-Portal

Arbeitsgrundlage für den Datenschutz in diesem Projekt (aus der Start-Checkliste des GitHub-Blueprints). Sie hält
fest, was zu klären ist – sie ist **keine Aussage, dass das Projekt datenschutzkonform ist**. Jeder Punkt startet mit
Status **OFFEN** und wird erst nach Klärung durch Projektverantwortliche:r auf **BESCHLOSSEN** gesetzt (mit Datum und
Quelle bzw. Entscheid).

| Grundlage         | Wert                    |
| ----------------- | ----------------------- |
| Daten             | besonders schützenswert |
| Schutzbedarf      | vertraulich             |
| Anwendbares Recht | IDG (Kanton Zürich)     |

Werte ändern: `[datenschutz]` in `.github/blueprint.toml`.

> **DSFA bzw. Vorabkontrolle:** Wegen besonders schützenswerter Daten ist zu klären, ob eine Datenschutz-Folgenabschätzung bzw. Vorabkontrolle nötig ist – dazu gibt es das Issue «Datenschutz: DSFA bzw. Vorabkontrolle klären». Der Entwurf steht in [DATENSCHUTZ-FOLGENABSCHAETZUNG.md](DATENSCHUTZ-FOLGENABSCHAETZUNG.md), die Unterlagen für die Einreichung in [vorabkontrolle/](vorabkontrolle/README.md).

## 1. Datenfluss

**Status: OFFEN**

Umgesetzt in 0.2.0 (zu bestätigen):

| Daten | Quelle | Ablage | Empfänger |
| --- | --- | --- | --- |
| Konto: Name, E-Mail, Rolle | Administration | PostgreSQL | die Person, Administration |
| Lernende: Name, Klasse, Datum der Volljährigkeit | Administration oder Dienst | PostgreSQL | Eltern mit Auskunftsrecht, Lehrpersonen der Klasse |
| Absenzen, Noten, Journal, Aufgaben | Eltern, Lehrpersonen oder Dienst | PostgreSQL, Freitexte verschlüsselt | Eltern, Lernende (nach Freigabe), Lehrpersonen der Klasse |
| Dokumente, Unterschriften | Lehrperson, Unterzeichnende | Datei auf dem Server, Bild verschlüsselt | Unterzeichnende, Lehrperson |
| Nachrichten, Bilder und PDF daran | Beteiligte | PostgreSQL bzw. Datei auf dem Server, verschlüsselt | nur Beteiligte |
| Antworten auf Umfragen, gebuchte Termine (ab 0.3.0) | Eltern, Lernende | PostgreSQL, Text der Antworten verschlüsselt | nur die Lehrperson, die gefragt hat, und die Person selbst |
| CSV-Datei für den Import (ab 0.3.0) | Administration | keine: wird gelesen und nicht aufbewahrt | niemand |
| Gesuche um Dispensation | Eltern | PostgreSQL, Text verschlüsselt | Lehrpersonen der Klasse, je nach Einstellung die Schulleitung |

Kein Geburtsdatum, keine AHV-Nummer, keine Adresse, keine Diagnose.

Zu klären:

- Welche Personendaten werden erhoben, von wem, zu welchem Zweck?
- Wo werden sie gespeichert (Server, Region, Anbieter) und wohin fliessen sie (Schnittstellen, Exporte, E-Mail)?
- Skizze oder Tabelle: Quelle → Verarbeitung → Ablage → Empfänger.

## 2. Aufbewahrung und Löschung

**Status: OFFEN**

Umgesetzt in 0.2.0 (zu bestätigen):

| Daten | Frist (einstellbar) |
| --- | --- |
| Gesperrte Konten, ausgetretene Lernende, beendete Beziehungen | 12 Monate |
| Absenzen, Noten, Journal, Aufgaben | 12 Monate nach Ende des Schuljahrs |
| Unterhaltungen mit Anhängen, Umfragen und Terminen | 12 Monate nach der letzten Nachricht |
| Dokumente mit Unterschriften | 24 Monate nach Abschluss, offene nach dem Versand |
| Mitteilungen | 90 Tage |
| Verlauf der Änderungen | 12 Monate |
| Sicherungen | 30 Tage |

Gelöscht wird erst, wenn die Administration es unter «Betrieb» einschaltet. Dort steht vorher, was gelöscht würde.

Zu klären:

- Aufbewahrungsfrist je Datenart (gesetzliche Grundlage bzw. Archivpflicht).
- Wer löscht wann und wie (automatisch, von Hand)? Wie werden Löschungen nachgewiesen?
- Umgang mit Daten ausgetretener Personen und mit Testdaten.

## 3. Zugriffskonzept

**Status: OFFEN**

Umgesetzt in 0.2.0 (zu bestätigen):

Rollen und Rechte: [KONZEPT-PORTAL.md](KONZEPT-PORTAL.md) Abschnitt 4 und [ROLLEN-RECHTE.md](ROLLEN-RECHTE.md). Zweiter Faktor oder
Passkey für alle ausser Lernenden. Zugriffe von Lehrpersonen auf einzelne Kinder und Dokumente stehen im Protokoll, Aufrufe von Listen nicht (H4).

Zu klären:

- Rollen und Rechte: wer sieht und ändert welche Daten?
- Anmeldung, Mehrfaktor, Protokollierung der Zugriffe.
- Administratorzugänge und Notfallzugriff.

## 4. Drittanbieter und KI-Dienste

**Status: OFFEN**

Umgesetzt in 0.2.0 (zu bestätigen):

Keine KI-Dienste, keine Analyse, keine fremden Schriften. Meldungen auf das Gerät laufen über den Push-Dienst des Browsers (Apple,
Google, Mozilla, Microsoft), ohne Inhalt und nur nach Zustimmung der Person; für die ganze Schule abschaltbar.

Zu klären:

- Welche externen Dienste (Hosting, E-Mail, Analyse, Bibliotheken mit Netzwerkzugriff) erhalten Daten?
- KI-Dienste: Werden Personendaten an KI-Dienste übermittelt? Wenn ja, mit welcher Rechtsgrundlage und welchem Vertrag
  (Auftragsbearbeitung, Datenstandort, keine Nutzung zum Training)?
- Verträge und Auftragsbearbeitungen sind festgehalten (Ablageort).

## 5. Backups und Wiederherstellung

**Status: OFFEN**

Umgesetzt in 0.2.0 (zu bestätigen):

Täglich entsteht eine verschlüsselte Sicherung von Datenbank und Dateien im Docker-Volume, aufbewahrt 30 Tage. `scripts/portal-sichern.sh`
kopiert sie nach aussen, prüft sie und spielt sie zurück ([KONZEPT-PORTAL.md](KONZEPT-PORTAL.md) Abschnitt 8.1). Der private Schlüssel und
der Schlüssel der verschlüsselten Felder (`APP_KEY`) stehen in `docker/wiederherstellung.txt`: getrennt aufbewahren, danach dort löschen.

Zu klären:

- Was wird wie oft gesichert, wo liegen die Sicherungen, wie lange werden sie aufbewahrt?
- Sind Sicherungen verschlüsselt? Wann wurde die Wiederherstellung zuletzt getestet?

## 6. Rechte der betroffenen Personen

**Status: OFFEN**

Umgesetzt in 0.2.0 (zu bestätigen):

«Konto › Meine Rechte» zeigt, was die Person sieht und darf und wer ihre Angaben sieht. «Konto › Meine Daten» lädt alles Eigene als Datei herunter. Berichtigen und sperren: Administration. Die Datenschutzerklärung der Anwendung ist ein Entwurf ohne Angaben zur Schule.

Zu klären:

- Auskunft, Berichtigung, Löschung: Ablauf und zuständige Stelle.
- Information der betroffenen Personen (Datenschutzerklärung bzw. Hinweis in der Anwendung).

## Entscheide

| Datum | Punkt | Entscheid | Quelle |
| ----- | ----- | --------- | ------ |
| 28.12.2026 | Führung der Daten | Vorerst führt das Portal Noten, Prüfungen, Journal und Absenzen | [FRAGEN.md](FRAGEN.md) F2, Projektverantwortliche:r |
| 28.12.2026 | Meldungen auf das Gerät | Push ohne Inhalt, je Person einzuschalten | [FRAGEN.md](FRAGEN.md) F4, Projektverantwortliche:r |
| 28.12.2026 | Volljährigkeit | Zugang der Eltern endet, ausser das volljährige Kind stimmt freiwillig zu (#32) | [FRAGEN.md](FRAGEN.md) F5, Projektverantwortliche:r |
| 28.12.2026 | Konto für Lernende | Die Schule entscheidet, keine Altersgrenze | [FRAGEN.md](FRAGEN.md) F6, Projektverantwortliche:r |
| 28.12.2026 | Nachrichten von Lernenden | An Lehrpersonen erlaubt, Eltern sehen sie nicht | [FRAGEN.md](FRAGEN.md) F11, Projektverantwortliche:r |
| 28.12.2026 | Fristen | 12 und 24 Monate, Löschen ab Werk aus | [FRAGEN.md](FRAGEN.md) F12, Projektverantwortliche:r |
| 28.12.2026 | Anhänge | Prüfung auf Viren auf dem eigenen Server (#35) | [FRAGEN.md](FRAGEN.md) F13, Projektverantwortliche:r |
| 28.12.2026 | Anmeldung | 8 Stunden ohne Nutzung, höchstens 12 Stunden | [FRAGEN.md](FRAGEN.md) F18, Projektverantwortliche:r |
| 28.12.2026 | Elternkonten ohne Kind | Sperre nach 3 Monaten (#38) | [FRAGEN.md](FRAGEN.md) F21, Projektverantwortliche:r |
| 28.12.2026 | Protokoll | Nur einzelne Kinder und Dokumente, keine Listen | [FRAGEN.md](FRAGEN.md) F22, Projektverantwortliche:r |
| 28.12.2026 | Sicherung | Verschlüsselte Kopien in einen Speicher in der Schweiz (#39) | [FRAGEN.md](FRAGEN.md) F23, Projektverantwortliche:r |
