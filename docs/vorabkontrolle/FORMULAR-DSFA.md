# Formular «Datenschutz-Folgenabschätzung» – Texte zum Übertragen

Stand: 2026-12-28 · Erstellt von: Claude (Entwurf, #3) · Geprüft durch Fachperson: **OFFEN** ·
Freigabe durch die verantwortliche Stelle: **OFFEN**

Vorhaben: **Einsatz von EduKSX-Portal für Eltern sowie Schülerinnen und Schüler.** Teil der
[Unterlagen für die Vorabkontrolle](README.md).

Je Feld des Formulars steht hier ein Vorschlag. Die Schule überträgt ihn, prüft, ergänzt und unterschreibt. Felder in [eckigen Klammern]
füllt sie aus. Kreuze und Bewertungen sind Vorschläge des Projekts, keine Rechtsberatung. Herleitung:
[Folgenabschätzung](../DATENSCHUTZ-FOLGENABSCHAETZUNG.md), Risiken R1 bis R16.

Status an jedem Punkt: Offen · In Arbeit · Im Test · 🟢 Erledigt. «Im Test» heisst: Vorschlag liegt zur Prüfung vor.

## 1. Angaben zum verantwortlichen Organ

| Feld | Inhalt | Status |
| --- | --- | --- |
| Verantwortliches Organ | [Name der Schule bzw. Schulgemeinde] | Offen |
| Kontaktperson | [Name, Funktion] | Offen |
| Telefon, E-Mail | [Telefonnummer, E-Mail-Adresse] | Offen |

## 2. Beschreibung der beabsichtigten Bearbeitung

### 2.1 Welche (besonderen) Personendaten sollen bearbeitet werden?

Status: Im Test

- **Konten:** Name, E-Mail-Adresse, Rolle, Sprache, letzte Anmeldung
- **Lernende:** Name, Klasse, Datum der Volljährigkeit
- **Beziehungen:** wer zu welchem Kind Auskunfts- und Sorgerecht hat, von wann bis wann
- **Absenzen:** Datum, Halbtag, Art, Grund und Bemerkung; Gesuche um Dispensation mit Entscheid
- **Leistung und Verhalten:** Noten, Prüfungsresultate, Journaleinträge, Aufgaben
- **Nachrichten:** Texte, Bilder und PDF zwischen Lehrpersonen und Eltern bzw. Lernenden
- **Umfragen und Termine:** gewählte Antwort oder gebuchter Termin je Person und Kind
- **Dokumente:** Schreiben der Schule mit Unterschrift, Zeitpunkt und Prüfsumme
- **Technik:** Adresse des Geräts beim Push-Dienst, Sicherheitsprotokoll, Verlauf der Änderungen, Sicherungen

**Besondere Personendaten:** ja. Gründe von Absenzen und Nachrichten können Angaben zur Gesundheit enthalten, Beziehungen lassen auf
Familienverhältnisse schliessen. Noten und Journal behandelt das Projekt ebenso.

**Nicht erhoben:** Geburtsdatum, AHV-Nummer, Wohnadresse, Telefonnummer, Diagnose.

**Betroffene:** Lernende, Eltern und weitere Erziehungsberechtigte, Lehrpersonen, Schulleitung, Administration.

### 2.2 Wie sollen Personendaten bearbeitet werden?

Status: Im Test

- **Konto:** Die Schule lädt ein, niemand registriert sich selbst. Zweiter Faktor oder Passkey ist Pflicht, für Lernende freiwillig.
  Die Anmeldung endet nach 8 Stunden ohne Nutzung, spätestens nach 12 Stunden.
- **Lesen:** Eltern sehen nur eigene Kinder, solange das Auskunftsrecht eingetragen und das Kind minderjährig ist. Lernende sehen nur
  sich selbst. Lehrpersonen sehen nur die eigenen Klassen. Die Administration sieht keine Inhalte.
- **Melden und unterschreiben:** Eltern mit Sorgerecht melden Absenzen und unterschreiben mit dem Finger oder mit getipptem Namen. Mit der
  Volljährigkeit gehen diese Rechte an das Kind.
- **Schreiben:** Eltern und Lernende schreiben mit Lehrpersonen, nie untereinander. Eltern sehen die Nachrichten ihrer Kinder nicht.
- **Umfragen und Termine:** Die Antworten sieht nur die Lehrperson, die gefragt hat, nie andere Eltern.
- **Import:** Die Administration kann Klassen, Lernende, Eltern und Beziehungen aus einer CSV-Datei übernehmen, nach einer Vorschau. Die Datei
  wird nicht aufbewahrt.
- **Benachrichtigen:** Auf dem Gerät erscheint nur «Neue Mitteilung der Schule», in E-Mails ein neutraler Text.
- **Löschen:** nach festen Fristen: 12 Monate für Schuldaten und Nachrichten, 24 Monate für Unterschriften, 30 Tage für Sicherungen.
  Eingeschaltet wird das Löschen erst, wenn die Schule Aufbewahrungs- und Anbietepflicht geklärt hat.

| Empfangende | Was | Status |
| --- | --- | --- |
| Eltern, Lernende, Lehrpersonen | wie oben | Im Test |
| Schulleitung | nur Gesuche um Dispensation, wenn die Schule es so einstellt | Im Test |
| Andere Module der Schule | nur mit Dienstkonto und einzeln erteiltem Recht; Nachrichten nie | Im Test |
| Betrieb | [eigener Betrieb oder Name des Anbieters]; kann technisch lesen, weil er den Schlüssel hat | Offen (Vertrag) |
| E-Mail-Versand | E-Mail-Adresse und neutraler Text; [Anbieter] | Offen |
| Ausland: Push-Dienste von Apple, Google, Mozilla, Microsoft | dass ein Gerät eine Meldung erhält, ohne Name und Inhalt; nur wenn die Person es einschaltet, für die ganze Schule abschaltbar | Offen (Frage F2, Beilage A) |

Keine KI-Dienste, keine Statistikdienste.

### 2.3 Zu welchem Zweck?

Status: Im Test

Eltern und Lernende erhalten von der Schule Informationen zum Schulalltag und erledigen dort, was die Schule von ihnen braucht: Absenzen
melden, Kenntnis nehmen, unterschreiben, Nachrichten schreiben. Die Daten werden nicht anders ausgewertet: kein Durchschnitt, kein
Vergleich, kein Profil, keine Kontrolle der Lehrpersonen.

### 2.4 In welchem Umfang?

Status: Offen

- Lernende: [Anzahl] · Eltern: [Anzahl] · Lehrpersonen, Schulleitung, Administration: [Anzahl]
- Klassen: [Anzahl] · Beginn: [Datum] · Dauer: [unbefristet oder Pilot bis …]

Je Schule gibt es eine eigene Installation mit eigener Datenbank.

## 3. Risikoanalyse

### 3.1 Risiken für die Grundrechte

Das Formular sieht sechs Zeilen vor. Die 16 Risiken der Beilage sind dafür zusammengezogen.

| Nr. | Risiko | Betroffene | Beilage | Status |
| --- | --- | --- | --- | --- |
| A | Eine nicht berechtigte Person sieht Angaben zu einem Kind, weil Auskunfts- oder Sorgerecht falsch oder verspätet eingetragen ist oder jemand mehr sieht als nötig | Lernende, Eltern | R1, R5 | Im Test |
| B | Fremde übernehmen ein Konto oder lesen auf einem geteilten oder verlorenen Gerät mit | alle | R2, R3, R4 | Im Test |
| C | Der Betrieb oder jemand mit Zugang zum Server oder zu einer Sicherung liest mit | alle | R6, R13 | Im Test |
| D | Zu viele oder heikle Inhalte: Gesundheitsangaben und Bilder anderer Kinder in Nachrichten, Schadsoftware in Anhängen | Lernende, Eltern | R7, R8, R9 | Im Test |
| E | Nachteile durch falsche, bestrittene oder missverstandene Angaben: falsche Note, bestrittene Unterschrift, ungenaue Übersetzung | Lernende, Eltern | R10, R11, R16 | Im Test |
| F | Daten gehen verloren, leben nach dem Zurückspielen wieder auf oder bleiben zu lange | alle | R12, R14, R15 | Im Test |

### 3.2 Besondere Risikofaktoren

| Risikofaktor | Kreuz (Vorschlag) | Begründung | Status |
| --- | --- | --- | --- |
| Automatisierte Einzelentscheidungen | nein | Über Absenzen und Gesuche entscheiden Menschen | Im Test |
| Systematische Überwachung | nein, Frage F3 | Der Lesestand steht als Zahl da. Gibt es nur eine empfangende Person, ist damit klar, ob sie gelesen hat. Kein Verhalten wird ausgewertet | Offen |
| Besondere Personendaten | ja | Absenzen, Journal, Nachrichten | Im Test |
| Grosser Umfang | ja | alle Lernenden und Eltern der Schule; [Anzahl] | Offen |
| Zusammenführen aus unterschiedlichen Prozessen | ja | Absenzen, Noten, Journal und Nachrichten an einem Ort | Im Test |
| Neue Technologien oder biometrische Verfahren | nein | Web-App, Passkeys, Push ohne Inhalt. Fingerabdruck oder Gesicht prüft nur das eigene Gerät; das Portal erhält davon nichts. Die Unterschrift ist ein Bild, Druck und Tempo werden nicht gemessen | Im Test |
| Zusammenarbeit mehrerer öffentlicher Organe | nein | eine Installation je Schule | Im Test |
| Scoring/Profiling | nein | kein Durchschnitt, kein Vergleich | Im Test |
| Online-Zugriffe/Abrufverfahren | zu prüfen, Frage F1 | Eltern rufen Angaben zu ihren Kindern ab; andere Module nur, wenn die Schule Dienstkonten einrichtet | Offen |
| Andere Risikofaktoren | ja | Betroffen sind Kinder | Im Test |

## 4. Bewertung der Risiken

Je Gruppe gilt die höchste Stufe ihrer Einzelrisiken, ohne Massnahmen. Das Restrisiko gilt erst, wenn alle Massnahmen aus Ziffer 5
umgesetzt und geprüft sind.

| Nr. | Schwere | Wahrscheinlichkeit | Angestrebtes Restrisiko | Status |
| --- | --- | --- | --- | --- |
| A | hoch | mittel | mittel, weil das Portal ein falsch eingetragenes Recht nicht erkennt | Im Test |
| B | hoch | mittel | gering bis mittel (mittel bei Lernenden ohne zweiten Faktor) | Im Test |
| C | hoch | mittel | mittel | Im Test |
| D | mittel | hoch | mittel | Im Test |
| E | mittel | mittel | gering bis mittel | Im Test |
| F | hoch | hoch, solange das Löschen ausgeschaltet ist | gering bis mittel | Im Test |

## 5. Massnahmen

### 5.1 Bereits getroffen

«Getroffen» heisst: gebaut, mit Tests belegt und in der Testphase mit erfundenen Daten. Einzelheiten: [ISDS-Konzept](ISDS-KONZEPT.md), 5.2.

| Nr. | Massnahme | Wirkt auf | Status |
| --- | --- | --- | --- |
| G1 | Prüfung jeder Abfrage auf dem Server; Auskunfts- und Sorgerecht getrennt und befristet; Ende mit der Volljährigkeit; Lehrpersonen nur solange zugeteilt; Administration ohne Inhalte | A | Im Test |
| G2 | Einladung, zweiter Faktor oder Passkey, Schutz vor Fehlversuchen, Ende der Anmeldung nach 8 bzw. 12 Stunden; keine Inhalte in Meldungen und im Speicher der App | B | Im Test |
| G3 | Freitexte, Nachrichten, Anhänge und Unterschriften verschlüsselt; Sicherungen nur mit dem privaten Schlüssel lesbar | C | Im Test |
| G4 | Kein Grund bei Jokertagen, Hinweis gegen Diagnosen; Ort und Gerät werden aus Bildern entfernt; Anhänge abschaltbar | D | Im Test |
| G5 | Veröffentlichen als eigener Schritt, Verlauf der Änderungen, Nachweis mit Prüfsumme; Deutsch gilt | E | Im Test |
| G6 | Tägliche Sicherung mit Probelauf; gelöschte Konten und Lernende bleiben nach dem Zurückspielen gelöscht, einzelne Einträge sind erneut zu löschen; Fristen eingebaut | F | Im Test |
| G7 | Sicherheitsprotokoll für Einsicht von Lehrpersonen in einzelne Kinder und Dokumente, Änderungen von Konten, Beziehungen und Zuteilungen und für Exporte, ohne Inhalte | A, C | Im Test |

### 5.2 Geplant

Alle sind Voraussetzung für den Einsatz mit echten Daten, ausser wo anders vermerkt.

| Nr. | Massnahme | Wer | Geplant per | Status |
| --- | --- | --- | --- | --- |
| N1 | Ablauf: Wer meldet Änderungen beim Sorge- und Auskunftsrecht, und wie schnell werden sie eingetragen? | Schule | [Datum] | Offen |
| N2 | Betrieb in der Schweiz, Vertrag, verschlüsselte Datenträger, Kopien der Sicherung in der Schweiz (#39) | Schule, Betrieb | [Datum] | Offen |
| N3 | Prüfung der Anhänge auf Viren auf dem eigenen Server (#35): gebaut, in der Testumgebung prüfen | Projekt | [Datum] | Im Test |
| N4 | Regeln für Fotos und Nachrichten; gleichwertiger Weg ohne Portal | Schule | [Datum] | Offen |
| N5 | Fristen mit Archiv klären und Löschen einschalten; Elternkonten ohne Kind sperrt das Portal nach 3 Monaten (#38) | Schule, Projekt | [Datum] | Offen |
| N6 | Übersetzungen gegenlesen (#29); bis dahin nur Deutsch anbieten oder Restrisiko tragen | Schule | [Datum] | Offen |
| N7 | Datenschutzerklärung und Impressum mit den Angaben der Schule | Schule | [Datum] | Offen |
| N8 | Abschliessende Datenschutzprüfung und Penetrationstest | Projekt, Betrieb | [Datum] | Offen |

## 6. Notwendigkeit der Vorabkontrolle

Status: Offen (Entscheid der Datenschutzbeauftragten)

Besondere Personendaten von Kindern in grossem Umfang und das Zusammenführen aus mehreren Abläufen treffen zu. Das Projekt geht davon aus,
dass das Vorhaben zur Vorabkontrolle vorzulegen ist (§ 10 IDG, § 24 IDV).

## 7. Weiteres Vorgehen

| Auswahl im Formular | Kreuz (Vorschlag) | Status |
| --- | --- | --- |
| Das Projekt wird der Datenschutzbeauftragten zur Vorabkontrolle eingereicht | ja | Offen (Entscheid der Schule) |
| Eine Vorabkontrolle ist nicht erforderlich | nein | Offen (Entscheid der Schule) |

## 8. Unterschriften

| Name | Funktion | Ort und Datum | Unterschrift | Status |
| --- | --- | --- | --- | --- |
| [Name] | [Funktion] | [Ort, Datum] | [Unterschrift] | Offen |

## Beilage A: Fragen an die Datenschutzbeauftragte

Die Schule stellt diese Fragen mit der Einreichung. Die Haltung des Projekts ist eine Arbeitsannahme.

| Nr. | Frage | Haltung des Projekts | Status |
| --- | --- | --- | --- |
| F1 | Ist der Zugang der Eltern und Lernenden oder die Schnittstelle zu anderen Modulen derselben Schule ein Abrufverfahren? | eher nein | Offen |
| F2 | Sind leere Push-Meldungen über Dienste im Ausland zulässig, wenn die Person sie selbst einschaltet? | ja; sonst lässt sich Push ganz ausschalten | Offen |
| F3 | Ist der Lesestand verhältnismässig? Er zeigt eine Zahl ohne Namen; bei einer einzigen empfangenden Person sagt er, ob sie gelesen hat | ja | Offen |
| F4 | Genügt für Lernende ein Passwort ohne zweiten Faktor? | ja, weil sie nur eigene Angaben sehen; ein Passkey bleibt möglich | Offen |
| F5 | Darf ein volljähriges Kind den Eltern den Zugang freiwillig lassen, und in welcher Form? | ja, im Portal und jederzeit widerrufbar (gebaut, #32) | Offen |

## Verlauf

- 2026-12-28: angelegt als Entwurf (#3).
