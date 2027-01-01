# Datenschutz-Folgenabschätzung – EduKSX-Portal

Stand: 2026-12-28 · Grundlage: [KONZEPT-PORTAL.md](KONZEPT-PORTAL.md) · Erstellt von: Claude (Entwurf, #3) ·
Geprüft durch Fachperson: **OFFEN** · Freigabe durch die verantwortliche Stelle: **OFFEN**

**Ergebnis in Kürze (Einschätzung, keine Rechtsberatung):** Die Folgenabschätzung ist nötig, und eine **Vorabkontrolle durch
die Datenschutzbeauftragte ist voraussichtlich nötig**, weil das Portal eine Vielzahl besonderer Personendaten von Kindern
bearbeitet. Das Restrisiko ist aus Sicht des Projekts erst tragbar, wenn die offenen Punkte in [Abschnitt 7](#7-offene-punkte)
geklärt sind. Bis dahin gehören nur erfundene Daten ins Portal. Einreichen kann nur das öffentliche Organ, also die Schule
bzw. Schulgemeinde, die das Portal einsetzt.

Der Aufbau folgt dem Merkblatt «Datenschutz-Folgenabschätzung» der Datenschutzbeauftragten des Kantons Zürich (V 2.1, Oktober
2025). Für die Einreichung gilt deren Formular; die Texte dafür stehen in den
[Unterlagen für die Vorabkontrolle](vorabkontrolle/README.md). Es enthält keine Personendaten.

Status an jedem Punkt: Offen · In Arbeit · Im Test · 🟢 Erledigt. «Im Test» heisst: umgesetzt oder als Entwurf vorgelegt.

## 1. Vorhaben

**Zweck:** Eltern und Lernende erhalten von der Schule Informationen zum Schulalltag und erledigen dort, was die Schule von ihnen
braucht: Absenzen melden, Kenntnis nehmen, unterschreiben, Nachrichten schreiben.

**Umfang:** eine Installation je Schule. Nicht dazu gehören Stammdaten (Connect, Registry), Signaturen über EduKSX-Sign und die
Akten der Schule. Rollenmodell, Protokoll und Sicherung aus `eduksx/core` beschreibt
[dessen eigene Folgenabschätzung](https://github.com/MarkusKeller8200/EduKSX-Core/blob/main/docs/DATENSCHUTZ-FOLGENABSCHAETZUNG.md).

### 1.1 Daten

| Daten | Betroffene | Besondere Personendaten | Frist (Vorgabe, einstellbar) | Status |
| --- | --- | --- | --- | --- |
| Konto: Name, E-Mail, Rolle, Sprache, letzte Anmeldung | alle | nein | 12 Monate nach der Sperre; Elternkonten ohne Kind werden nach 3 Monaten gesperrt (#38) | Im Test |
| Name, Klasse, Datum der Volljährigkeit | Lernende | nein | 12 Monate nach dem Austritt | Im Test |
| Beziehung mit Auskunfts- und Sorgerecht | Eltern, Lernende | möglich, lässt auf Familienverhältnisse schliessen | 12 Monate nach dem Ende | Im Test |
| Absenzen mit Grund und Bemerkung | Lernende | ja, Gesundheit möglich | 12 Monate nach Ende des Schuljahrs | Im Test |
| Noten, Prüfungsresultate, Journal | Lernende | so behandelt | 12 Monate nach Ende des Schuljahrs | Im Test |
| Nachrichten mit Bildern und PDF | alle ausser Administration | möglich, Inhalt ist frei | 12 Monate nach der letzten Nachricht | Im Test |
| Dokumente mit Unterschriften | Eltern, volljährige Lernende | möglich, je nach Dokument | 24 Monate nach Abschluss | Im Test |
| Adresse des Geräts beim Push-Dienst | wer Meldungen einschaltet | nein | bis zum Abmelden des Geräts | Im Test |
| Sicherheitsprotokoll, Verlauf der Änderungen | alle | nein, ohne Inhalte | nach Core bzw. 12 Monate | Im Test |
| Sicherungen von allem Genannten | alle | ja | 30 Tage | Im Test |

Nicht erhoben werden Geburtsdatum, AHV-Nummer, Wohnadresse, Telefonnummer und Diagnose.

### 1.2 Vorgänge und Empfänger

| Empfänger | Erhält | Status |
| --- | --- | --- |
| Eltern | Angaben zu eigenen Kindern, solange das Auskunftsrecht eingetragen und das Kind minderjährig ist | Im Test |
| Lernende | eigene Angaben; Journal nur, wenn freigegeben | Im Test |
| Lehrpersonen | Lernende der eigenen Klassen | Im Test |
| Schulleitung | nur Gesuche um Dispensation, wenn die Schule es so einstellt | Im Test |
| Administration | Konten, Klassen, Beziehungen, Protokoll; keine Inhalte | Im Test |
| Andere Module der Schule | nur mit Dienstkonto und je Ressource erteiltem Recht; Nachrichten nie | Im Test |
| Push-Dienste von Apple, Google, Mozilla, Microsoft | dass ein Gerät eine Meldung erhält; kein Name, kein Inhalt. Bekanntgabe ins Ausland | Offen (P5) |
| Hosting und E-Mail-Versand | je nach Betrieb der Schule | Offen (P4) |

Keine KI-Dienste, keine Statistikdienste, kein automatischer Entscheid über eine Person.

## 2. Notwendigkeit und Verhältnismässigkeit

| Frage | Antwort | Status |
| --- | --- | --- |
| Gibt es eine Rechtsgrundlage? | Aufgabe der Volksschule; welche Bestimmung welche Daten und den Zugang online trägt, zeigt erst die Rechtsgrundlagenanalyse der Schule | Offen (P1) |
| Ist jede Angabe nötig? | Statt des Geburtsdatums genügt das Datum der Volljährigkeit. Bei Jokertagen fragt das Portal keinen Grund ab. Es rechnet keinen Durchschnitt und zeigt keinen Vergleich mit der Klasse | Im Test |
| Gibt es eine mildere Lösung? | E-Mail und Papier sind nicht milder: E-Mail ist unverschlüsselt und ohne Frist, Papier ohne Kontrolle, wer mitliest. Bereiche, die eine Schule nicht braucht, lassen sich zum Teil ausschalten (Erfassung, Anhänge, Nachrichten von Lernenden, Push) | Im Test |
| Bleibt die Nutzung freiwillig? | Die Schule muss Eltern ohne Portal gleich gut erreichen, z. B. auf Papier | Offen (P6) |
| Ist die Bearbeitung erkennbar? | Datenschutzerklärung im Portal als Entwurf, in «Konto» stehen die eigenen Rechte und wer die eigenen Angaben sieht. Angaben zur Schule fehlen noch | In Arbeit (P7) |

## 3. Risiken für die Betroffenen

Schwere und Wahrscheinlichkeit: niedrig, mittel, hoch. «Rest» ist die Einschätzung nach den Massnahmen.

| Nr. | Risiko | Schwere | Ohne Massnahmen | Massnahmen | Rest | Status |
| --- | --- | --- | --- | --- | --- | --- |
| R1 | Ein Elternteil ohne Auskunftsrecht sieht Angaben zum Kind, z. B. nach einer Trennung oder bei Schutzbedarf | hoch | mittel | Auskunfts- und Sorgerecht getrennt, mit Enddatum; Prüfung bei jeder Abfrage; Änderungen stehen im Protokoll. **Falsch erfasste oder verspätet gemeldete Rechte erkennt das Portal nicht** | mittel | Offen (P2) |
| R2 | Fremde Personen übernehmen ein Konto | hoch | mittel | zweiter Faktor oder Passkey für alle ausser Lernenden, Schutz vor Fehlversuchen, Einladung statt Selbstregistrierung | niedrig | Im Test |
| R3 | Konto einer lernenden Person wird übernommen, weil der zweite Faktor dort freiwillig ist | mittel | mittel | sieht nur eigene Angaben; Passkey möglich; Sitzung endet nach 8 Stunden ohne Nutzung | mittel | Offen (P3) |
| R4 | Mitlesen auf einem geteilten oder verlorenen Gerät | mittel | mittel | keine Inhalte in Meldungen und im Speicher der App, Verlauf des Browsers verschlüsselt; heruntergeladene PDF bleiben auf dem Gerät | niedrig | Im Test |
| R5 | Lehrpersonen oder Administration sehen mehr als nötig | mittel | mittel | Lehrpersonen nur eigene Klassen und nur, solange sie zugeteilt sind; Administration ohne Inhalte; Einsicht in ein Kind steht im Protokoll | niedrig | Im Test |
| R6 | Jemand mit Zugang zum Server liest mit | hoch | mittel | Freitexte, Nachrichten, Anhänge und Unterschriften verschlüsselt. Noten, Titel und verschickte PDF nicht; der Betrieb hat den Schlüssel. Es bleibt der Vertrag mit dem Betrieb und die Verschlüsselung des Datenträgers | mittel | Offen (P4) |
| R7 | Eltern schreiben Gesundheitsdaten in Nachrichten oder hängen Arztzeugnisse an | mittel | hoch | Hinweis, dass es keine Diagnose braucht; verschlüsselt; Frist; Anhänge abschaltbar; Grund einer Absenz nie in Meldungen | mittel | Im Test |
| R8 | Fotos verraten Ort oder zeigen andere Kinder | mittel | hoch | Ort, Gerät und angehängte Videos werden entfernt; empfangen können nur Beteiligte. Was auf dem Bild ist, muss die Schule regeln. In PDF bleiben Angaben zum Verfasser | mittel | Offen (P8) |
| R9 | Schadsoftware in einem PDF | mittel | niedrig | nur PDF, JPG und PNG, Art nach Inhalt bestimmt, höchstens 10 MB. Prüfung auf Viren auf dem eigenen Server, ohne Weitergabe an Dritte; ohne Prüfung wird nichts gespeichert (#35). Neue Schadsoftware erkennt sie nicht sicher | niedrig | Im Test |
| R10 | Entscheide auf falscher Grundlage, z. B. falsche Note oder falsches Kind | mittel | mittel | Veröffentlichen als eigener Schritt, Verlauf der Änderungen, Berichtigung durch die Lehrperson | niedrig | Im Test |
| R11 | Unterschrift wird bestritten oder von der falschen Person geleistet | mittel | niedrig | Prüfsumme des Dokuments, Konto und Zeitpunkt im Nachweis; für Formvorschriften nicht geeignet, bis EduKSX-Sign angebunden ist | mittel | Offen (P9) |
| R12 | Daten gehen verloren | mittel | mittel | tägliche verschlüsselte Sicherung mit Dateien, Probelauf, Skript für einen neuen Rechner. Die Kopie ausserhalb und der Schlüssel liegen bei der Schule | niedrig | Offen (P10) |
| R13 | Eine Sicherung gerät in fremde Hände | hoch | niedrig | nur mit dem privaten Schlüssel lesbar, der nicht auf den Server gehört | niedrig | Offen (P10) |
| R14 | Gelöschtes oder Entzogenes lebt nach dem Zurückspielen wieder auf | hoch | mittel | Löschregister, Fristen laufen nach, gesperrte Konten und entfernte Beziehungen bleiben es. Beim Umzug auf einen neuen Rechner fehlt der Stand seit der Sicherung; das Skript verlangt dort eine Prüfung von Hand | niedrig | Im Test |
| R15 | Daten bleiben zu lange | mittel | hoch | Fristen eingebaut, aber ab Werk ausgeschaltet, weil die Aufbewahrungs- und Anbietepflicht geklärt sein muss | mittel | Offen (P11) |
| R16 | Eltern verstehen eine Mitteilung falsch, weil die Übersetzung ungenau ist | niedrig | mittel | Deutsch gilt; übersetzt ist nur die Bedienung, nie ein Text der Schule. Übersetzungen sind noch nicht durch Fachleute geprüft | niedrig | Offen (P12) |

## 4. Besondere Risikofaktoren

Merkmale nach § 24 IDV und dem Merkblatt «Vorabkontrolle» (V 3.1, Oktober 2025).

| Merkmal | Trifft zu? | Begründung | Status |
| --- | --- | --- | --- |
| Vielzahl besonderer Personendaten | ja | Absenzen, Journal und Nachrichten aller Lernenden einer Schule | Im Test |
| Abrufverfahren | zu prüfen | andere Module können Daten über die Schnittstelle liefern und lesen; ob das ein Abrufverfahren ist, hängt von den Beteiligten ab | Offen |
| Grosse Anzahl Betroffener | je nach Schule | alle Lernenden und ihre Eltern | Offen |
| Neue Technologien | nein | Web-App, Push ohne Inhalt und Passkeys sind verbreitet | Im Test |
| Drei oder mehr öffentliche Organe | nein | eine Installation je Schule | Im Test |
| Automatisierte Einzelentscheide, Profiling, Überwachung | nein | kein Durchschnitt, kein Vergleich, keine Auswertung. Lesestand: siehe P13 | Im Test |
| Zusammenführen aus verschiedenen Abläufen | ja | Absenzen, Noten, Journal und Nachrichten an einem Ort | Im Test |

**Folgerung:** Vorabkontrolle voraussichtlich nötig. Die Datenschutzbeauftragte entscheidet und berät im Zweifel.

## 5. Nachweise

| Nachweis | Wo | Status |
| --- | --- | --- |
| Tests zu Zugriff, Auflagen, Löschen und Sicherung | `tests/Feature/`, laufen bei jeder Änderung | Im Test |
| Datenschutzprüfungen P1 bis P3 am Code | [DATENSCHUTZ-AUFLAGEN.md](DATENSCHUTZ-AUFLAGEN.md) | Im Test |
| Abschliessende Prüfung und Penetrationstest | vor dem Echtbetrieb | Offen |
| Ablauf bei einer Datenschutzverletzung | Betriebskonzept der Schule | Offen |

## 6. Ergebnis

| Punkt | Ergebnis | Status |
| --- | --- | --- |
| Folgenabschätzung nötig | ja (§ 10 IDG) | Im Test |
| Vorabkontrolle nötig | voraussichtlich ja | Offen (Bestätigung) |
| Restrisiko | mit erfundenen Daten keines; mit echten Daten erst nach P1 bis P11 tragbar | Offen (Urteil der Schule) |
| Einreichung | durch die Schule, in der Konzeptphase: ISDS-Konzept, dieses Dokument auf dem Formular, Rechtsgrundlagenanalyse; bei Auslagerung zusätzlich Vertragsentwurf und Geheimhaltung | Offen |
| Freigabe | Name, Funktion, Datum | Offen |

## 7. Offene Punkte

| Nr. | Punkt | Wer | Status |
| --- | --- | --- | --- |
| P1 | Rechtsgrundlagenanalyse, besonders für Journal, Nachrichten und den Zugang online | Schule | Offen |
| P2 | Wer meldet Änderungen beim Sorge- und Auskunftsrecht, und wie schnell werden sie eingetragen? | Schule | Offen |
| P3 | Genügt für Lernende ein Passwort? Das Alter für ein Konto bestimmt die Schule (F6, entschieden 28.12.2026) | Schule, Fachperson | Offen |
| P4 | Hosting, E-Mail-Versand, Vertrag, verschlüsselte Datenträger (F16) | Schule | Offen |
| P5 | Push über Dienste im Ausland, auch ohne Inhalt. Das Projekt will ihn, je Person einzuschalten (F4, 28.12.2026); zu beurteilen bleibt die Bekanntgabe ins Ausland | Fachperson | Offen |
| P6 | Gleichwertiger Weg für Eltern ohne Portal | Schule | Offen |
| P7 | Datenschutzerklärung und Impressum mit den Angaben der Schule | Schule | Offen |
| P8 | Regeln für Fotos und Anhänge; die Prüfung auf Viren ist gebaut (F13, #35) | Schule, Projekt | Offen |
| P9 | Für welche Formulare genügt die einfache Unterschrift? Die Schule entscheidet je Dokument (F9, 28.12.2026) | Schule | Offen |
| P10 | Wo liegen Kopien und Schlüssel der Sicherung? Beschlossen ist ein Speicher in der Schweiz (F23, 28.12.2026, #39); offen sind Anbieter, Vertrag, Aufbewahrung des Schlüssels und ein Probelauf mindestens einmal im Jahr | Schule | Offen |
| P11 | Aufbewahrungsfristen und Anbietepflicht, danach Löschen einschalten. Vorgaben 12 und 24 Monate bestätigt (F12, 28.12.2026) | Schule, Archiv | Offen |
| P12 | Übersetzungen gegenlesen, durch Personen der Schule (F27, 28.12.2026, #29) | Schule | Offen |
| P13 | Lehrpersonen sehen, wie viele Eltern eine Mitteilung gelesen haben: im Umfang richtig? | Fachperson | Offen |
| P14 | Volljährige Kinder dürfen den Eltern den Zugang freiwillig lassen (F5, 28.12.2026, #32): gebaut je Elternteil, mit Passwort, im Protokoll und jederzeit widerrufbar; Form und Freiwilligkeit prüfen | Projekt, Fachperson | Offen |
| P15 | Umfragen und Termine (#34) und Import aus CSV (#37) sind gebaut (Prüfung P6). Zu klären: Wer darf antworten (F29), woher stammt die Datei, wer prüft Auskunfts- und Sorgerecht vor dem Import und löscht sie danach auf dem eigenen Rechner? | Schule, Fachperson | Offen |

## 8. Nachführen und Quellen

Nachgeführt wird bei jeder neuen Art von Daten, jedem neuen Empfänger und vor dem Echtbetrieb. Das totalrevidierte IDG hat der
Kantonsrat am 23. März 2026 beschlossen; es ist noch nicht in Kraft. Danach sind Begriffe und Verweise zu prüfen (Status: Offen).

- § 10 IDG (LS 170.4), § 24 IDV (LS 170.41)
- Datenschutzbeauftragte des Kantons Zürich: [Merkblatt Datenschutz-Folgenabschätzung](https://docs.datenschutz.ch/u/d/publikationen/formulare-merkblaetter/merkblatt_dsfa.pdf),
  [Merkblatt Vorabkontrolle](https://docs.datenschutz.ch/u/d/publikationen/formulare-merkblaetter/merkblatt_vorabkontrolle.pdf)
- Stand der Totalrevision: [datenrecht.ch](https://datenrecht.ch/en/kt-zh-totalrevision-des-idg-verabschiedet/)
