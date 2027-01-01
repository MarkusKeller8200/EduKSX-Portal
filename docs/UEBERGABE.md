# Übergabe an einen neuen Chat – EduKSX-Portal

Stand: **2026-12-31** – Version 0.2.0 abgeschlossen, offene Arbeit im Meilenstein 0.3.0.
[PROJEKTSTAND.md](PROJEKTSTAND.md) (aktuell), [PROJEKTSTAND-ARCHIV.md](PROJEKTSTAND-ARCHIV.md) (Verlauf), Konzepte in
`docs/KONZEPT-*.md`. Bei jeder Übergabe nachführen, spätestens wenn in einem Chat oder Thread alles erledigt ist –
danach wird er geschlossen.

## Start nächster Chat (Übergabe 2026-12-31)

**Zuerst lesen:** CLAUDE.md → AGENTS.md → dieser Abschnitt → PROJEKTSTAND.md → [KONZEPT-PORTAL.md](KONZEPT-PORTAL.md).

**Stand Code und CI**

- 0.2.0 enthält #5–#14, #19–#23, EduKSX-UI 0.18.0 (#26) und Blueprint 0.17.0. Tag und Release legt `release.yml` nach dem Merge von «Version 0.2.0» an.
- Das nächste Release nur auf ausdrückliche Freigabe.
- Prüfen: `composer ci:check` (131 Tests, rund 20 Sekunden).
- Dependabot prüft seit #43 auch Composer, npm und Docker (vorher nur Actions). `eduksx/core` kommt als eigener Pull Request ohne
  Wartezeit; vor dem Merge Brüche und Migrationen in den Versionshinweisen prüfen. Status: Im Test.
- `eduksx/core` 0.19.0 ist übernommen, samt den Migrationen des Core. Status: Im Test.

**Offene Issues und ihr Status**

| Issue | Meilenstein | Status | Inhalt / Testliste |
| --- | --- | --- | --- |
| #27 | 0.3.0 | `_3 Beta-Test` | Seitenübersicht und «Meine Rechte» aus EduKSX-UI, freigegeben am 28.12.2026 |
| #3 | 0.3.0 | `_2 in Arbeit` | [Unterlagen für die Vorabkontrolle](vorabkontrolle/README.md) liegen als Entwurf vor; prüfen, ergänzen und einreichen muss die Schule |
| #17 | 0.3.0 | offen | Fremdkomponenten prüfen |
| #29 | 0.3.0 | `triage` | Übersetzungen durch Personen der Schule gegenlesen (F27) |
| #32, #35, #38 | 0.3.0 | `_2 in Arbeit` | Freigabe durch Volljährige, Virenprüfung, Elternkonten ohne Kind: umgesetzt, nach dem Merge `_3 Beta-Test` |
| #33, #34, #37 | 0.3.0 | `_2 in Arbeit` | Sprachen, Umfragen und Termine, CSV-Import: umgesetzt (Pull Request 42), nach dem Merge `_3 Beta-Test` |
| #36, #39 | 0.3.0 | `triage` | Testumgebung und Speicher in der Schweiz: Anbieter und Vertrag fehlen |
| #2 | 0.3.0 | offen | Kanal für Meilenstein-Befehle, keine Aufgabe |

Dazu Pull Request 31 (Actions); Pull Request 41 (`vite-plus`) ist mit 42 erledigt.

Schliessen erst nach «getestet ok» bzw. abgehakter Testliste, ohne Status-Label und mit Versions-Meilenstein.

**Aufgaben für die nächste Version:** siehe oben. Neue Fragen in [FRAGEN.md](FRAGEN.md) sammeln, F28 bis F30 sind offen, die nächste ist F31.

**Hinweise für die Arbeit**

- Demodaten neu: `php artisan migrate:fresh --force && php artisan portal:demo` (mit `PORTAL_DEMO=true`, löscht alles).
- Nur erfundene Daten, Adressen nur mit `.example`.
- Die Vertiefung zum Datenschutz steht in [DATENSCHUTZ-AUFLAGEN.md](DATENSCHUTZ-AUFLAGEN.md); vor dem Echtbetrieb nachprüfen.
- Sicherung: Migrationen ändern den Stand, zu dem eine Sicherung passt; vor jeder Aktualisierung entsteht darum eine.
- Neuer Text in der Oberfläche der Eltern: mit `t()` und in allen sieben Sprachen, sonst scheitert `SprachenTest`.
- Bausteine aus `@eduksx/ui` übersetzt `spracheLaden()` mit den Texten aus `lang/`; auf Englisch kommt der Katalog des Pakets dazu.
- Eine neue Spalte im CSV-Import gehört in `Stammdatenimport::COLUMNS` und in `public/vorlagen/lernende-import.csv`.
- Termine gehen als Ortszeit der Schule ohne Zeitzone an den Browser, damit sie auch im Ausland stimmen.
- Virenprüfung in der Entwicklung: `docker run -p 127.0.0.1:3310:3310 clamav/clamav:1.5` und `PORTAL_VIREN_HOST=127.0.0.1`, sonst weist das Portal Dateien ab.
- Ändert sich der Text der Freigabe (`freigaben.tsx`) inhaltlich, die Fassung in `FreigabenController::TEXT` nachführen.
- `composer.lock` mit Composer 2.11 nachführen, ältere Versionen entfernen Angaben.
- `package-lock.json` mit npm 11 (Node 26) nachführen, ältere Versionen entfernen die Angaben `libc`.
- Der Text in `app.blade.php` ist eine Kopie von `colorSchemeInitScript()`; bei jedem Update von `@eduksx/ui` vergleichen.
- Der Kontrast des Logos (4.46) kommt aus `@eduksx/ui`; Logos sind von der Regel ausgenommen.

**Arbeitsregeln** (siehe AGENTS.md)

- Jedes Thema aus dem Chat → Issue mit Testliste; Status `_1 bereit` → `_2 in Arbeit` → `_3 Beta-Test`.
- Verbesserungen aus dem Test nur als Issue anlegen; umsetzen erst nach Freigabe.
- Releases nur nach ausdrücklicher Freigabe; `VERSION`, Tags und Releases nicht anfassen.
- Löschen nur nach Rückfrage.

## Sitzungen

Neueste oben. Je Sitzung: Datum und Zeit, Thema, umgesetzte Issues, Entscheide (mit Datum), Offenes. Ältere Sitzungen
gelegentlich gekürzt nach `PROJEKTSTAND-ARCHIV.md` verschieben.

### Sitzung 2026-12-31 – Datenschutz zuerst

- Entscheid 2026-12-31: Pull Request 40 mergen; #32 bis #35, #37 und #38 umsetzen, zuerst #32, #35 und #38. #36 und #39 warten.
- Umgesetzt: #32, #35, #38 (Datenschutzprüfung P5), dann #33, #34, #37 (P6), je mit Behebung; Lücken in Fremdpaketen geschlossen.
- Offen: Nachprüfung zu P5 und P6; Fragen F28 bis F30; Listen zum Gegenlesen (#29) liegen für sieben Sprachen bereit.

### Sitzung 2026-12-28 – Fragen beantwortet

- Projektverantwortliche:r hat F1 bis F27 auf Karten beantwortet. Nachgeführt in FRAGEN, Konzept, Folgenabschätzung und Auflagen.
- Neu: #32 bis #39 (`triage`), Änderung am Modulregister als EduKSX-Architektur #480, Unterlagen für die Vorabkontrolle (#3).
- Umgesetzt: #27. Dabei behoben: Im Container endete die Anmeldung nach 2 Stunden ohne Nutzung, weil `SESSION_LIFETIME` fehlte.

### Sitzung 2026-12-28 – Version 0.2.0 abschliessen

- #5–#14 und #19–#23 im Auftrag abgehakt und geschlossen, #1 der Version 0.2.0 zugeordnet, Offenes nach 0.3.0 verschoben.
- Entscheid 2026-12-28: EduKSX-UI 0.18.0 und Blueprint 0.17.0 gehören zu 0.2.0; Release nach dem Test von #26.
- Offen: die Issues im Meilenstein 0.3.0.

### Sitzung 2026-12-28 – EduKSX-UI 0.18.0 und Blueprint 0.17.0

- UI von 0.13.0 auf 0.18.0 mit allen Punkten «Übernahme nötig», die das Portal betreffen (#26); Schrift Space Grotesk dazu.
- Blueprint über den Workflow «Blueprint aktualisieren» (Pull Request 25), ohne Konflikte.
- Entscheid 2026-12-28: beide vor dem Release 0.2.0 mergen. Offen: neue Oberfläche testen (#26), #27 freigeben.

### Sitzung 2026-12-24 (Abend) – Rest des Konzepts

- Konzept mit `main` abgeglichen; #19–#23 umgesetzt, Datenschutzprüfung P3 mit Behebung, Entwurf der Folgenabschätzung (#3).
- Entscheid 2026-12-24: offene Fragen mit der empfohlenen Variante umsetzen und in [FRAGEN.md](FRAGEN.md) festhalten.
- Offen: wartet auf Ident, Connect, Registry und Sign; Antworten zu den Fragen.

### Sitzung 2026-12-24 – Konzept und Umsetzung 0.2.0

- Blueprint 0.17.0-beta.1 angewendet, Konzept geschrieben, #5–#14 umgesetzt, Datenschutzprüfung P1 und Behebung.
- Offen: Antworten zu [FRAGEN.md](FRAGEN.md).

## Entscheide

Beschlüsse mit Datum, damit sie nicht erneut diskutiert werden («Entscheid JJJJ-MM-TT: …»). Dauerhafte Regeln
gehören zusätzlich in AGENTS.md.

- Entscheid 2026-12-24: Umsetzung nach dem Konzept selbständig, Fragen werden gesammelt und später beantwortet.
