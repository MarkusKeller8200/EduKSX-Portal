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

> **DSFA bzw. Vorabkontrolle:** Wegen besonders schützenswerter Daten ist zu klären, ob eine Datenschutz-Folgenabschätzung bzw. Vorabkontrolle nötig ist – dazu gibt es das Issue «Datenschutz: DSFA bzw. Vorabkontrolle klären».

## 1. Datenfluss

**Status: OFFEN**

Umgesetzt in 0.2.0 (zu bestätigen):

| Daten | Quelle | Ablage | Empfänger |
| --- | --- | --- | --- |
| Konto: Name, E-Mail, Rolle | Administration | PostgreSQL | die Person, Administration |
| Lernende: Name, Klasse, Datum der Volljährigkeit | Administration oder Dienst | PostgreSQL | Eltern mit Auskunftsrecht, Lehrpersonen der Klasse |
| Absenzen, Noten, Journal, Aufgaben | Eltern, Lehrpersonen oder Dienst | PostgreSQL, Freitexte verschlüsselt | Eltern, Lernende (nach Freigabe), Lehrpersonen der Klasse |
| Dokumente, Unterschriften | Lehrperson, Unterzeichnende | Datei auf dem Server, Bild verschlüsselt | Unterzeichnende, Lehrperson |
| Nachrichten | Beteiligte | PostgreSQL, verschlüsselt | nur Beteiligte |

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
| Unterhaltungen | 12 Monate nach der letzten Nachricht |
| Dokumente mit Unterschriften | 24 Monate nach Abschluss, offene nach dem Versand |
| Mitteilungen | 90 Tage |
| Verlauf der Änderungen | 12 Monate |

Gelöscht wird erst, wenn die Administration es unter «Betrieb» einschaltet. Dort steht vorher, was gelöscht würde.

Zu klären:

- Aufbewahrungsfrist je Datenart (gesetzliche Grundlage bzw. Archivpflicht).
- Wer löscht wann und wie (automatisch, von Hand)? Wie werden Löschungen nachgewiesen?
- Umgang mit Daten ausgetretener Personen und mit Testdaten.

## 3. Zugriffskonzept

**Status: OFFEN**

Umgesetzt in 0.2.0 (zu bestätigen):

Rollen und Rechte: [KONZEPT-PORTAL.md](KONZEPT-PORTAL.md) Abschnitt 4 und [ROLLEN-RECHTE.md](ROLLEN-RECHTE.md). Zweiter Faktor oder
Passkey für alle ausser Lernenden. Zugriffe auf einzelne Kinder stehen im Protokoll, Aufrufe von Listen nicht (H4).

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

Daten liegen in den Docker-Volumes der Datenbank und der Ablage. **Eine Sicherung ist noch nicht eingerichtet.** Zum Lesen verschlüsselter Felder gehört `APP_KEY` aus `docker/.env` dazu, getrennt aufbewahrt.

Zu klären:

- Was wird wie oft gesichert, wo liegen die Sicherungen, wie lange werden sie aufbewahrt?
- Sind Sicherungen verschlüsselt? Wann wurde die Wiederherstellung zuletzt getestet?

## 6. Rechte der betroffenen Personen

**Status: OFFEN**

Umgesetzt in 0.2.0 (zu bestätigen):

«Konto › Meine Daten» lädt alles Eigene als Datei herunter. Berichtigen und sperren: Administration. Die Datenschutzerklärung der Anwendung ist ein Entwurf ohne Angaben zur Schule.

Zu klären:

- Auskunft, Berichtigung, Löschung: Ablauf und zuständige Stelle.
- Information der betroffenen Personen (Datenschutzerklärung bzw. Hinweis in der Anwendung).

## Entscheide

| Datum | Punkt | Entscheid | Quelle |
| ----- | ----- | --------- | ------ |
|       |       |           |        |
