# Unterlagen für die Vorabkontrolle – EduKSX-Portal

Stand: 2026-12-28 · Erstellt von: Claude (Entwurf, #3) · Geprüft durch Fachperson: **OFFEN** ·
Freigabe durch die verantwortliche Stelle: **OFFEN**

Dieses Paket bereitet vor, was eine Schule bzw. Schulgemeinde im Kanton Zürich der Datenschutzbeauftragten vorlegt, bevor sie das
Portal mit echten Daten einsetzt. Einreichen kann nur sie. Das Projekt bereitet die Texte vor (Entscheid Projektverantwortliche:r,
28.12.2026, F3 in [FRAGEN.md](../FRAGEN.md)).

Das Paket ist eine Arbeitshilfe und keine Rechtsberatung. Es enthält keine Personendaten und keine Einzelheiten zur Absicherung. Solche
Angaben ergänzt die Schule in ihrer eigenen, **nicht öffentlichen** Fassung.

Status an jedem Punkt: Offen · In Arbeit · Im Test · 🟢 Erledigt. «Im Test» heisst hier: als Entwurf zur Prüfung vorgelegt.

## 1. Bestandteile

Nach dem [Merkblatt «Vorabkontrolle»](https://docs.datenschutz.ch/u/d/publikationen/formulare-merkblaetter/merkblatt_vorabkontrolle.pdf)
der Datenschutzbeauftragten des Kantons Zürich (V 3.1, Oktober 2025):

| Nr. | Unterlage | Wo | Wer füllt aus | Status |
| --- | --- | --- | --- | --- |
| 1 | Datenschutz-Folgenabschätzung auf dem Formular der Datenschutzbeauftragten | [FORMULAR-DSFA.md](FORMULAR-DSFA.md), Texte je Feld zum Übertragen | Projekt bereitet vor, Schule ergänzt und unterschreibt | Im Test |
| 2 | Informationssicherheits- und Datenschutzkonzept (ISDS-Konzept) | [ISDS-KONZEPT.md](ISDS-KONZEPT.md) | Projekt bereitet vor, Schule und Betrieb ergänzen | Im Test |
| 3 | Rechtsgrundlagenanalyse | [VORLAGE-RECHTSGRUNDLAGENANALYSE.md](VORLAGE-RECHTSGRUNDLAGENANALYSE.md) | Schule | Offen |
| 4 | Bei Auslagerung (§ 6 IDG): Vertragsentwurf und Nachweis der Geheimhaltung | [Vorlage Auftragsbearbeitung](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/vorlagen/AUFTRAGSBEARBEITUNG-ZH.md) | Schule mit Betrieb | Offen |

| Beilage | Inhalt | Status |
| --- | --- | --- |
| [Folgenabschätzung](../DATENSCHUTZ-FOLGENABSCHAETZUNG.md) | Risiken R1 bis R16, offene Punkte P1 bis P15 | Im Test |
| [Konzept](../KONZEPT-PORTAL.md), [Rollen und Rechte](../ROLLEN-RECHTE.md) | Funktionen, Zugriff, Fristen, Sicherung | Im Test |
| [Auflagen](../DATENSCHUTZ-AUFLAGEN.md) | Ergebnis der Datenschutzprüfungen am Code | Im Test |

## 2. Was die Schule tut

| Nr. | Schritt | Status |
| --- | --- | --- |
| 1 | Betriebsart wählen: eigener Server oder Anbieter in der Schweiz. Davon hängen Vertrag und ISDS-Konzept ab | Offen |
| 2 | Rechtsgrundlagenanalyse ausfüllen (Unterlage 3) | Offen |
| 3 | Aktuelles Formular bei der Datenschutzbeauftragten holen ([datenschutz.ch](https://www.datenschutz.ch)), Aufbau vergleichen, Texte übertragen | Offen |
| 4 | Felder in [eckigen Klammern] ausfüllen | Offen |
| 5 | Risiken mit einer Fachperson prüfen und zur eigenen Beurteilung machen | Offen |
| 6 | ISDS-Konzept mit dem Betrieb ergänzen, in der nicht öffentlichen Fassung | Offen |
| 7 | Bei Auslagerung Vertragsentwurf und Geheimhaltung beilegen | Offen |
| 8 | Zeitpunkt mit der Datenschutzbeauftragten vereinbaren. Die Vorabkontrolle gehört in die Konzeptphase, also vor den Einsatz | Offen |

## 3. Grenzen dieses Entwurfs

| Punkt | Folge | Status |
| --- | --- | --- |
| Das Formular lag beim Schreiben nicht im Original vor. Der Aufbau folgt den Merkblättern und den Unterlagen von EduKSX-Core | Vor dem Übertragen mit dem aktuellen Formular vergleichen | Offen |
| Anmeldung über Ident, Unterschrift über Sign und Stammdaten aus Connect sind nicht angebunden | Kommt eines dazu, das Paket nachführen; für Ident gibt es ein [eigenes Paket](https://github.com/MarkusKeller8200/EduKSX-Core/blob/main/docs/vorabkontrolle/README.md) | Offen |
| Beschlossen, aber nicht gebaut: Kopien in einen Speicher in der Schweiz (#39) | Die Unterlagen nennen sie als geplant. Vor der Einreichung den Stand nachführen | Offen |
| Das totalrevidierte IDG ist beschlossen (23. März 2026), aber noch nicht in Kraft | Begriffe und Paragrafen vor der Einreichung prüfen | Offen |

## 4. Verlauf

- 2026-12-31: Umfragen und Termine (#34) und Import aus CSV (#37) als gebaut nachgeführt.
- 2026-12-31: Zustimmung Volljähriger (#32), Virenprüfung (#35) und Sperre ohne Kind (#38) als gebaut nachgeführt.
- 2026-12-28: angelegt als Entwurf (#3).
