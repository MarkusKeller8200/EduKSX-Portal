# Übergabe an einen neuen Chat – EduKSX-Portal

Stand: **2026-12-28** – 0.2.0 mit #19–#23 auf `main`, EduKSX-UI 0.18.0 und Blueprint 0.17.0 als Pull Requests, noch kein Release.
[PROJEKTSTAND.md](PROJEKTSTAND.md) (aktuell), [PROJEKTSTAND-ARCHIV.md](PROJEKTSTAND-ARCHIV.md) (Verlauf), Konzepte in
`docs/KONZEPT-*.md`. Bei jeder Übergabe nachführen, spätestens wenn in einem Chat oder Thread alles erledigt ist –
danach wird er geschlossen.

## Start nächster Chat (Übergabe 2026-12-28)

**Zuerst lesen:** CLAUDE.md → AGENTS.md → dieser Abschnitt → PROJEKTSTAND.md → [KONZEPT-PORTAL.md](KONZEPT-PORTAL.md).

**Stand Code und CI**

- 0.2.0 (#5–#14) ist mit Pull Request 16 auf `main`. #19–#23 und der Entwurf zu #3 mit Pull Request 24.
- Blueprint 0.17.0 liegt als Pull Request 25 vor, EduKSX-UI 0.18.0 (#26) auf `claude/project-thread-4bspuc`.
- Kein Release; das nächste nur auf ausdrückliche Freigabe.
- Prüfen: `composer ci:check` (110 Tests, rund 20 Sekunden).

**Offene Issues und ihr Status**

| Issue | Meilenstein | Status | Inhalt / Testliste |
| --- | --- | --- | --- |
| #5–#14 | 0.2.0 | `_3 Beta-Test` | je eine Testliste im Issue |
| #19–#23 | 0.2.0 | `_3 Beta-Test` | Sicherung, Meine Rechte, Schulleitung, Anhänge, Sprachen |
| #26 | 0.2.0 | `_2 in Arbeit`, nach dem Merge `_3 Beta-Test` | EduKSX-UI 0.18.0 |
| #27 | Verbesserungen | `triage` | Seitenübersicht und «Meine Rechte» auf Bausteine umstellen |
| #3 | 0.2.0 | In Arbeit | Entwurf der Folgenabschätzung liegt vor; prüfen und einreichen muss die Schule |

Schliessen erst nach «getestet ok» bzw. abgehakter Testliste, ohne Status-Label und mit Versions-Meilenstein.

**Aufgaben für die nächste Version:** keine eigenen; sie ergeben sich aus den Antworten in [FRAGEN.md](FRAGEN.md).

**Hinweise für die Arbeit**

- Demodaten neu: `php artisan migrate:fresh --force && php artisan portal:demo` (mit `PORTAL_DEMO=true`, löscht alles).
- Nur erfundene Daten, Adressen nur mit `.example`.
- Die Vertiefung zum Datenschutz steht in [DATENSCHUTZ-AUFLAGEN.md](DATENSCHUTZ-AUFLAGEN.md); vor dem Echtbetrieb nachprüfen.
- Sicherung: Migrationen ändern den Stand, zu dem eine Sicherung passt; vor jeder Aktualisierung entsteht darum eine.
- Neuer Text in der Oberfläche der Eltern: mit `t()` und in allen vier Sprachen, sonst scheitert `SprachenTest`.
- Bausteine aus `@eduksx/ui` übersetzt `spracheLaden()` mit den Texten aus `lang/`; auf Englisch kommt der Katalog des Pakets dazu.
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

### Sitzung 2026-12-28 – EduKSX-UI 0.18.0 und Blueprint 0.17.0

- UI von 0.13.0 auf 0.18.0 mit allen Punkten «Übernahme nötig», die das Portal betreffen (#26); Schrift Space Grotesk dazu.
- Blueprint über den Workflow «Blueprint aktualisieren» (Pull Request 25), ohne Konflikte.
- Offen: beide Pull Requests mergen, #27 freigeben.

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
