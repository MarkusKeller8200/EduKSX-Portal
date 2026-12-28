# Übergabe an einen neuen Chat – EduKSX-Portal

Stand: **2026-12-28** – Version 0.2.0 abgeschlossen, offene Arbeit im Meilenstein 0.3.0.
[PROJEKTSTAND.md](PROJEKTSTAND.md) (aktuell), [PROJEKTSTAND-ARCHIV.md](PROJEKTSTAND-ARCHIV.md) (Verlauf), Konzepte in
`docs/KONZEPT-*.md`. Bei jeder Übergabe nachführen, spätestens wenn in einem Chat oder Thread alles erledigt ist –
danach wird er geschlossen.

## Start nächster Chat (Übergabe 2026-12-28)

**Zuerst lesen:** CLAUDE.md → AGENTS.md → dieser Abschnitt → PROJEKTSTAND.md → [KONZEPT-PORTAL.md](KONZEPT-PORTAL.md).

**Stand Code und CI**

- 0.2.0 enthält #5–#14 und #19–#23. Tag und Release legt `release.yml` nach dem Merge von «Version 0.2.0» an.
- Das nächste Release nur auf ausdrückliche Freigabe.
- Prüfen: `composer ci:check` (110 Tests, rund 20 Sekunden).

**Offene Issues und ihr Status**

| Issue | Meilenstein | Status | Inhalt / Testliste |
| --- | --- | --- | --- |
| #26 | 0.3.0 | `_2 in Arbeit` | EduKSX-UI 0.18.0, Pull Request 28 |
| #27 | 0.3.0 | `triage` | Seitenübersicht und «Meine Rechte» auf die Bausteine von EduKSX-UI |
| #3 | 0.3.0 | `triage` | Entwurf der Folgenabschätzung liegt vor; prüfen und einreichen muss die Schule |
| #17 | 0.3.0 | offen | Fremdkomponenten prüfen |
| #29 | 0.3.0 | `triage` | Übersetzungen durch Fachleute prüfen (F27) |
| #2 | 0.3.0 | offen | Kanal für Meilenstein-Befehle, keine Aufgabe |

Dazu die Pull Requests 18 (Actions), 25 (Blueprint 0.17.0) und 28 (EduKSX-UI 0.18.0).

Schliessen erst nach «getestet ok» bzw. abgehakter Testliste, ohne Status-Label und mit Versions-Meilenstein.

**Aufgaben für die nächste Version:** siehe oben; weitere ergeben sich aus den Antworten in [FRAGEN.md](FRAGEN.md).

**Hinweise für die Arbeit**

- Demodaten neu: `php artisan migrate:fresh --force && php artisan portal:demo` (mit `PORTAL_DEMO=true`, löscht alles).
- Nur erfundene Daten, Adressen nur mit `.example`.
- Die Vertiefung zum Datenschutz steht in [DATENSCHUTZ-AUFLAGEN.md](DATENSCHUTZ-AUFLAGEN.md); vor dem Echtbetrieb nachprüfen.
- Sicherung: Migrationen ändern den Stand, zu dem eine Sicherung passt; vor jeder Aktualisierung entsteht darum eine.
- Neuer Text in der Oberfläche der Eltern: mit `t()` und in allen vier Sprachen, sonst scheitert `SprachenTest`.
- Der Kontrast des Logos (4.46) kommt aus `@eduksx/ui`; Logos sind von der Regel ausgenommen.

**Arbeitsregeln** (siehe AGENTS.md)

- Jedes Thema aus dem Chat → Issue mit Testliste; Status `_1 bereit` → `_2 in Arbeit` → `_3 Beta-Test`.
- Verbesserungen aus dem Test nur als Issue anlegen; umsetzen erst nach Freigabe.
- Releases nur nach ausdrücklicher Freigabe; `VERSION`, Tags und Releases nicht anfassen.
- Löschen nur nach Rückfrage.

## Sitzungen

Neueste oben. Je Sitzung: Datum und Zeit, Thema, umgesetzte Issues, Entscheide (mit Datum), Offenes. Ältere Sitzungen
gelegentlich gekürzt nach `PROJEKTSTAND-ARCHIV.md` verschieben.

### Sitzung 2026-12-28 – Version 0.2.0 abschliessen

- #5–#14 und #19–#23 im Auftrag abgehakt und geschlossen, #1 der Version 0.2.0 zugeordnet, Offenes nach 0.3.0 verschoben.
- Entscheid 2026-12-28: 0.2.0 wartet nicht auf EduKSX-UI 0.18.0 und Blueprint 0.17.0.
- Offen: die Issues im Meilenstein 0.3.0.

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
