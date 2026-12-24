# Konzept: EduKSX-Portal für Eltern und Lernende

Stand: 2026-12-24 (Meilenstein 0.2.0) · Status: **IN ARBEIT**

Auftrag von Projektverantwortliche:r am 24.12.2026: Portal für Eltern sowie Schülerinnen und Schüler (SuS) als
Schnittstelle zum EduKSX-Universum, installierbar als Web-App (PWA), mit Benachrichtigungen und Messenger. Umsetzung
selbständig; offene Fragen werden gesammelt und später beantwortet ([§12](#12-offene-fragen)).

**Verbindlichkeit** – jede Aussage trägt eine Stufe:

| Stufe | Bedeutung |
| --- | --- |
| **BESCHLOSSEN** | Vorgabe von Projektverantwortliche:r oder beschlossener Entscheid in EduKSX-Architektur |
| **EMPFOHLEN** | selbst entschieden und so umgesetzt, noch nicht bestätigt |
| **OFFEN** | Antwort von Projektverantwortliche:r nötig; umgesetzt ist die vorsichtigere Variante |
| **ZU PRÜFEN** | Recht, Machbarkeit oder Kosten klären |

## 1. Ziel

Eine Familie hat **eine** Adresse für alles, was die Schule ihr mitteilt oder von ihr braucht. Eltern sehen je Kind
Absenzen, Noten, Prüfungsresultate, Journaleinträge und Aufgaben, unterschreiben Dokumente und schreiben den
Lehrpersonen. Lernende sehen dasselbe für sich, soweit es für sie bestimmt ist.

**Nichtziele** (BESCHLOSSEN im Modulregister, soweit dort genannt):

- keine interne Arbeit der Schule; Mitarbeitende arbeiten im `intranet` und in den Fachmodulen
- keine führenden Stammdaten; Personen und Beziehungen gehören zu `connect`, Klassen zu `registry`
- keine Bearbeitung von Formularen (`flow`); das Portal zeigt nur den Stand
- keine eigene Signatur-Infrastruktur (`sign`)
- kein Chat unter Eltern oder unter Lernenden, keine Gruppen mit sichtbaren Teilnehmenden

## 2. Was andere Apps zeigen

Gelesen wurden öffentliche Beschreibungen und Bewertungen in den App-Stores, keine Testzugänge. Preise und interne
Abläufe sind nicht geprüft.

| App | Übernommen | Bewusst anders |
| --- | --- | --- |
| [Escola](https://www.stadt-zuerich.ch/schulen/de/schauenberg/ueberuns/Escola.html) ([FAQ für Eltern](https://schuepfen.ch/de/bildung/downloads/Neu_Konzepte-und-Informationen/21_Escola-FAQs-fuer-Eltern.pdf), [Lernwelt](https://www.escola.ch/assets/Escola-Lernwelt.pdf)) | Absenz melden, Bestätigung durch die Klassenlehrperson, beide Elternteile mit eigenem Zugang, Noten und Aufgaben an einem Ort, Lesebestätigung | Ein Zugang und eine Oberfläche statt App plus Lernwelt |
| [PUPIL Connect](https://apps.apple.com/ch/app/pupil-connect/id1669668638) | Einweg-Mitteilungen und offene Unterhaltungen getrennt, Zeiten der Erreichbarkeit | Bewertungen nennen getrennte Anmeldungen für Absenzen und hängende Zähler: Hier zählt der Server, und es gibt nur eine Anmeldung |
| [Klapp](https://apps.apple.com/ch/app/klapp-schulkommunikation/id1247557480) | Mitteilung an eine Klasse mit Lesestand, E-Mail für Eltern ohne App | Bewertungen nennen fehlende Push-Meldungen: Jede Meldung steht zusätzlich im Portal unter «Mitteilungen» |
| [Schoolinked](https://apps.apple.com/ch/app/schoolinked/id6450957172) ([Anbieter](https://www.polyright.com/en/schoolinked)) | Rückmeldung bei jedem Schritt einer Absenz, Dokumente direkt ansehen | – |

Daraus folgen vier Leitlinien (EMPFOHLEN): Startseite mit «Zu erledigen», jedes Kind mit einem Tippen, jede Meldung führt
zum Inhalt, und jeder Weg geht auch ohne Handy-App.

## 3. Platz im EduKSX-Universum

| Modul | Aufgabe gegenüber dem Portal | Stand der Anbindung | Status |
| --- | --- | --- | --- |
| **Core** (`eduksx/core`) | Anmeldung, Passkeys, zweiter Faktor, Dienstkonten, Einstellungen, Sicherheitsprotokoll, Fehlerformat, Steckbrief | verwendet | Im Test |
| **UI** (`@eduksx/ui`) | Kopf- und Fusszeile, Farben, Bausteine, Barrierefreiheit | verwendet | Im Test |
| **Ident** | Anmeldung über OIDC, Rollen `guardian` und `student` | Lernende und Erziehungsberechtigte lassen sich in Ident noch nicht einladen (EL7); bis dahin lokale Konten | Offen |
| **Connect** | führt Personen, Sorgerecht, Auskunftsrecht, Sperrvermerke | Portal nimmt Kinder und Beziehungen über die Schnittstelle an, bis `connect` liefert | Offen |
| **Registry** | führt Klassen und Übertritte | die Schnittstelle von Registry deckt heute nur den Übertritt ab; Klassen kommen über die Schnittstelle des Portals | Offen |
| **Connectors** | einziger Weg zu Fremdsystemen, z. B. Escola | liefert über die Schnittstelle des Portals | Offen |
| **Sign** | fortgeschrittene und qualifizierte Signatur | Sign besteht erst als Konzept; das Portal hat den Anschluss vorbereitet und lehnt solche Anfragen ab, bis er eingerichtet ist | Offen |
| **Flow** | Formulare und Anträge | zeigt später den Stand im Portal | Offen |
| Fachmodule für Noten, Journal, Absenzen | führen die Daten | **Noch kein Modul im Register führt diese Daten.** Bis dahin erfassen Lehrpersonen sie im Portal (abschaltbar) oder ein Dienst liefert sie | Offen |

**Abweichungen, die über EduKSX-Architektur zu bestätigen sind (OFFEN):**

1. Das Register nennt Eltern, Ärztinnen und Externe, aber keine Lernenden. Der Auftrag verlangt sie.
2. Das Register schliesst Mitarbeitende aus. Ein Messenger braucht aber eine Gegenseite: Lehrpersonen haben im Portal
   einen schmalen Arbeitsbereich (Nachrichten, Absenzen, Erfassung), solange kein Fachmodul ihn anbietet.

## 4. Wer was darf

| Rolle | Sieht | Darf |
| --- | --- | --- |
| Eltern (`guardian`) | eigene Kinder mit Auskunftsrecht | mit Sorgerecht zusätzlich Absenzen melden und unterschreiben; Lehrpersonen der Klasse schreiben |
| Lernende (`student`) | nur die eigenen Daten; Journal nur, wenn freigegeben | Aufgaben abhaken, Lehrpersonen schreiben; ab Volljährigkeit Absenzen melden und unterschreiben |
| Lehrperson (`teacher`) | Lernende der eigenen Klassen | Absenzen entscheiden, erfassen, Unterschriften einholen, Eltern und Lernenden der eigenen Klassen schreiben |
| Administration (`admin`) | Konten, Klassen, Beziehungen, Protokoll | verwalten; **sieht keine Noten, Journale oder Nachrichten** |

| Nr. | Regel | Stufe |
| --- | --- | --- |
| PO1 | Lernende sehen nur eigene Daten, Eltern nur ihre Kinder (Architektur RO4). Geprüft wird jede Abfrage auf dem Server, eine fremde Kennung ergibt «nicht gefunden». | BESCHLOSSEN |
| PO2 | Auskunfts- und Sorgerecht stehen getrennt an der Beziehung. Fehlt das Auskunftsrecht, ist das Kind für diese Person unsichtbar. | EMPFOHLEN |
| PO3 | Mit der Volljährigkeit endet der Zugang der Eltern am selben Tag. | EMPFOHLEN, ZU PRÜFEN |
| PO4 | Zweiter Faktor oder Passkey ist Pflicht für Eltern, Lehrpersonen und Administration (Architektur PP1), für Lernende freiwillig (§3e). | EMPFOHLEN |
| PO5 | Konten entstehen nur durch Einladung, nie durch Selbstregistrierung. | EMPFOHLEN |

## 5. Bereiche

### 5.1 Absenzen

Eltern melden mit Kind, Datum, Halbtag, Grund und Bemerkung. Die Lehrperson bestätigt oder lehnt ab, die Eltern erhalten
eine Meldung. Vier Arten: Krankheit, Arzttermin, Jokertag, Gesuch um Dispensation.

Im Kanton Zürich stehen je Schuljahr zwei Jokertage ohne Begründung zu, ein halber zählt als ganzer; eine Information
genügt. Andere vorhersehbare Absenzen brauchen ein Gesuch
([Kanton Zürich](https://zh.ch/de/bildung/schulen/volksschule/rechte-und-pflichten-der-eltern/volksschule-absenzen-jokertage-und-dispensation.html)).
Das Portal zählt die Jokertage und fragt dort keinen Grund ab. Anzahl einstellbar; Sperrtage der Gemeinde lehnt die
Lehrperson ab. Zuständig für Gesuche ist die Schulleitung: Das Portal zeigt den Entscheid, wer ihn fällt, regelt die
Schule (**OFFEN**).

Grund und Bemerkung können Gesundheitsdaten sein: verschlüsselt gespeichert, nie in einer Benachrichtigung.

### 5.2 Noten und Prüfungsresultate

Ein Resultat hat Fach, Titel, Datum, Note (1 bis 6) und wahlweise Punkte und Kommentar. Sichtbar wird es erst mit
«Veröffentlichen». Eltern bestätigen die Kenntnisnahme mit einem Tippen; das ersetzt keine Zeugnisunterschrift.
**Kein berechneter Durchschnitt und kein Klassenvergleich** (EMPFOHLEN): Zeugnisnoten sind ein Gesamturteil, und kleine
Gruppen wären erkennbar.

### 5.3 Journal

Beobachtung, Lob, Vereinbarung, Vorfall oder Information zu einem Kind. Je Eintrag entscheidet die Lehrperson, ob auch
das Kind ihn sieht. Interne Notizen gehören nicht ins Portal; die Eingabemaske sagt das.

### 5.4 Aufgaben

Für eine Klasse oder ein Kind, mit Fach und Termin. Lernende haken ab, Eltern sehen den Stand.

### 5.5 Dokumente unterschreiben

| Stufe | Weg | Einsatz | Status |
| --- | --- | --- | --- |
| Einfach (EES) | mit Finger, Stift oder Maus zeichnen, **oder** Namen eintippen | Kenntnisnahme, Einwilligung Ausflug, Prüfung gesehen | Im Test |
| Fortgeschritten, qualifiziert (FES, QES) | EduKSX-Sign | wo Schriftform verlangt ist | Offen (Sign SG9) |

- Unterschrieben wird genau die angezeigte Datei: Ihre Prüfsumme (SHA-256) steht in der Unterschrift und wird beim
  Unterschreiben neu gerechnet. Ein geändertes Dokument lässt sich nicht unterschreiben.
- Je Anfrage gilt «eine Person genügt» oder «alle Sorgeberechtigten».
- Ablehnen ist gleichwertig und braucht keinen Grund.
- Der Nachweis nennt Dokument, Prüfsumme, Person, Zeit und Weg und lässt sich drucken.
- Der getippte Name ist nötig, weil Zeichnen mit Tastatur oder Bildschirmleser nicht geht (WCAG 2.1 AA).
- Ob eine einfache Signatur für ein bestimmtes Formular reicht, entscheidet die Schule (**ZU PRÜFEN** je Formular).

### 5.6 Messenger

- **Mitteilung:** Lehrperson an alle Eltern oder Lernenden einer Klasse, ohne Antwort, mit Lesestand als Zahl.
- **Unterhaltung:** zwischen Lehrperson und den Sorgeberechtigten eines Kindes oder einer lernenden Person. Beide Seiten
  können beginnen.
- Niemand sieht Adressen oder Telefonnummern. Eltern sehen keine anderen Eltern.
- Texte sind in der Datenbank verschlüsselt. Es ist **keine** Ende-zu-Ende-Verschlüsselung: Der Betrieb könnte mit dem
  Schlüssel lesen. Das steht auch in der Hilfe.
- Für dringende Fälle bleibt das Telefon; die Eingabe sagt das.
- Version 0.2.0 ohne Dateianhänge, Übersetzung und Sprachnachrichten (**OFFEN**, was davon folgt).

### 5.7 Installieren und Benachrichtigen

- Web-App-Manifest und Service Worker; Installation unter Android, Windows, macOS und iOS ohne App-Store.
- Auf dem iPhone gehen Push-Meldungen nur, wenn das Portal auf dem Home-Bildschirm liegt. Die Seite erklärt das dort.
- **Push ohne Inhalt** (EMPFOHLEN): Das Portal sendet eine leere Meldung. Auf dem Sperrbildschirm steht nur «Neue
  Mitteilung der Schule». Die Push-Dienste von Apple, Google, Mozilla und Microsoft erfahren so weder Namen noch Thema,
  aber dass ein Gerät eine Meldung erhält (Bekanntgabe ins Ausland, **ZU PRÜFEN** in der Vorabkontrolle).
- Ruhezeit je Person; Meldungen in dieser Zeit folgen danach.
- Ohne Push: E-Mail mit dem gleichen neutralen Text. Alles steht unter «Mitteilungen».
- Der Service Worker speichert nur Programmdateien und eine Offline-Seite, **nie** persönliche Daten.

## 6. Schnittstelle

`/api/v1` nach API-Standard: OpenAPI 3.1, Fehler als `problem+json`, Dienstkonten mit Rechten je Ressource, Lieferung mit
`PUT` und der Kennung des liefernden Systems, damit eine Wiederholung nichts verdoppelt.

| Ressource | Richtung | Recht |
| --- | --- | --- |
| `school-classes`, `students`, `guardianships` | hinein | `portal:master_data.write` |
| `assessments`, `journal-entries`, `assignments` | hinein | `portal:school_records.write` |
| `absences` | hinein und hinaus, Entscheid setzen | `portal:absences.read`, `portal:absences.write` |
| `signature-requests` | Stand lesen | `portal:signature_requests.read` |

Nachrichten sind **nicht** über die Schnittstelle lesbar. Der Steckbrief steht unter `/.well-known/eduksx-module.json`.

## 7. Technik

Laravel 13, PHP 8.5, Inertia 3, React 19, Tailwind 4, `eduksx/core`, `@eduksx/ui`, PostgreSQL 18 (Architektur ST6, ST7).
Ein Image, drei Container: Anwendung, Zeitplan, Datenbank. Aufbau und Anmeldung folgen EduKSX-Codex.

Neue Abhängigkeiten sind keine nötig: Push nach RFC 8030 und 8292 (VAPID) braucht ohne Inhalt nur eine ES256-Signatur aus
OpenSSL. Versand nur an bekannte Push-Dienste, damit niemand den Server an fremde Adressen schickt.

### 7.1 Erste Anmeldung mit Einmalpasswort

Das Skript legt beim ersten Start das Konto der Administration an und schreibt Adresse, E-Mail und ein zufälliges
Einmalpasswort nach `docker/einmalpasswort.txt` auf dem eigenen Rechner. Das Einmalpasswort meldet nicht an: Es führt nur zum
Setzen des eigenen Passworts, gilt 72 Stunden und danach nicht mehr. Ist es benutzt, entfernt der nächste Lauf die Datei; ist
sie verloren, legt er ein neues an. Die Datei gehört nie ins Repository oder ins Image. Im Demobetrieb stehen darin die
Beispielkonten. (EMPFOHLEN, F24)

### 7.2 Core und UI

| Baustein | Einsatz im Portal | Status |
| --- | --- | --- |
| `eduksx/core` | Sicherheitsprotokoll, zweiter Faktor, Passkeys, Schutz vor Fehlversuchen, Schnittstellen-Token, Datenklassen, Konformitätstests, CI und Release | Im Test |
| Rollen und Rechte aus Core | nicht eingesetzt: Rechte hängen am Bezug zum Kind und stehen in `app/Zugriff/Zugriff.php` (F25) | Offen |
| `@eduksx/ui` | Seitenrahmen, Navigation, Kopf- und Fusszeile, Karten, Tabellen, Formulare, Hinweise, Rückfragen | Im Test |
| Eigene Teile | Kindkarte, Notenkachel, Nachrichtenblasen, Unterschriftfeld, Reiter als Links: dafür gibt es keinen Baustein | Im Test |
| `Sitemap`, `RightsOverview` | verlangt die UI-Richtlinie, in der veröffentlichten Version 0.13.0 fehlen sie (F26) | Offen |
| `ModuleSwitcher` | erst mit Anbindung an Registry oder Connect, vorher gibt es keine Modulliste (F26) | Offen |

## 8. Datenschutz

Rechtsrahmen IDG und IDV Kanton Zürich; verantwortlich ist die Schule. Noten, Journal und Absenzen Minderjähriger gelten
hier als besondere Personendaten.

| Daten | Frist (Vorgabe, einstellbar) | Stufe |
| --- | --- | --- |
| Absenzen, Resultate, Journal, Aufgaben im Portal | 12 Monate nach Ende des Schuljahrs | EMPFOHLEN, ZU PRÜFEN |
| Nachrichten | 12 Monate nach der letzten Nachricht | EMPFOHLEN, ZU PRÜFEN |
| Unterschriften und Dokumente | 24 Monate nach Abschluss | EMPFOHLEN, ZU PRÜFEN |
| Mitteilungen | 90 Tage | EMPFOHLEN |
| Push-Adressen | mit Abmelden des Geräts, bei Fehler «nicht mehr gültig» sofort | EMPFOHLEN |
| Sicherheitsprotokoll | nach Core | BESCHLOSSEN |

Gelöscht wird erst, wenn die Administration es einschaltet; vorher zeigt die Seite, was der nächste Lauf löschen würde.
Vor dem Einschalten muss die Aufbewahrungs- und Anbietepflicht geklärt sein.

- Freitexte (Bemerkung, Kommentar, Journal, Nachrichten) und das Bild der Unterschrift sind verschlüsselt.
- Einsicht von Lehrpersonen in ein Kind und Exporte stehen im Sicherheitsprotokoll, ohne Inhalt.
- «Meine Daten» gibt jeder Person ihre Daten als Datei.
- **Vor dem Einsatz mit echten Daten:** Datenschutz-Folgenabschätzung und Vorabkontrolle (Issue «Datenschutz: DSFA»).

## 9. Barrierefreiheit und Sprache

WCAG 2.1 AA, Bedienung ab 320 px Breite, alles mit Tastatur, hell und dunkel. Sprache Deutsch (Schweiz) in kurzen Sätzen.
Weitere Sprachen für Eltern sind ein klarer Bedarf und als Frage gesammelt (**OFFEN**).

## 10. Entscheide

| Nr. | Frage | Entscheid | Stufe | Status |
| --- | --- | --- | --- | --- |
| E1 | Eigene App im Store oder PWA | PWA | BESCHLOSSEN 24.12.2026 | Im Test |
| E2 | Unterschrift | Finger oder EduKSX-Sign | BESCHLOSSEN 24.12.2026 | Im Test |
| E3 | Name im Docker | `eduksx-portal` | BESCHLOSSEN 24.12.2026 | Im Test |
| E4 | Datenbank | nur PostgreSQL 18 | BESCHLOSSEN (ST6, ST7) | Im Test |
| E5 | Push mit oder ohne Inhalt | ohne | EMPFOHLEN | Im Test |
| E6 | Erfassung durch Lehrpersonen im Portal | ja, abschaltbar, bis ein Fachmodul führt | EMPFOHLEN | Im Test |
| E7 | Durchschnitt und Klassenvergleich | nein | EMPFOHLEN | Im Test |
| E8 | Administration sieht Inhalte | nein | EMPFOHLEN | Im Test |
| E9 | Eine Schule je Installation | ja, wie Betriebsart «eigener Host je Instanz» | EMPFOHLEN | Im Test |

## 11. Issues

Die Funktionen stehen als Issues im Meilenstein «0.2.0 – Portal für Eltern und Lernende», je mit Testliste. Reihenfolge und
Stand: [PROJEKTSTAND.md](PROJEKTSTAND.md).

## 12. Offene Fragen

Gesammelt in [FRAGEN.md](FRAGEN.md), je mit der umgesetzten Annahme.

## 13. Verlauf

- 2026-12-24: Konzept angelegt nach Recherche in EduKSX-Architektur, Registry, Ident, UI, Core, Sign, Connectors und den
  öffentlichen Beschreibungen der vier Apps.
- 2026-12-24: 0.2.0 umgesetzt, Datenschutzprüfung P1 mit 9 Auflagen, behoben und im Test ([Register](DATENSCHUTZ-AUFLAGEN.md)).
- 2026-12-24: Oberfläche auf die Bausteine von `@eduksx/ui` umgestellt, Einmalpasswort-Datei ergänzt (§7.1, §7.2).
