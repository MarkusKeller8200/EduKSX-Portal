# Register der Datenschutz-Auflagen – EduKSX-Portal

Hier stehen die Auflagen aus den Datenschutzprüfungen (anwendbares Recht: IDG (Kanton Zürich)). Das Register gilt ab
Personendaten. Berührt eine Arbeit Personendaten, Anmeldung, Rechte, Protokolle, Exporte, Schnittstellen oder externe Dienste, prüft sie der
Subagent `privacy-reviewer`: zuerst den Plan, dann die Umsetzung. Eine solche Arbeit gilt erst als fertig, wenn ihre
Auflagen hier erfüllt sind. Das Register ist keine Rechtsauskunft und keine Aussage, dass das Projekt
datenschutzkonform ist. Es enthält keine Personendaten.

**Status je Auflage:** Offen, In Arbeit, Im Test, 🟢 Erledigt. Eine Auflage setzt erst die Nachprüfung bzw.
Projektverantwortliche:r auf «Erledigt». Offene Auflagen werden nachgeführt, nie stillschweigend gestrichen.

**Beta-Regel (ab «besonders schützenswert»):** Ein Pull Request darf als Beta gemergt werden, wenn nur Auflagen der Schwere «vor dem Echtbetrieb» offen sind; blockierende Auflagen sind vorher erfüllt. Vor dem Echtbetrieb werden alle Einwände, besonders die des Datenschutzes, in einer abschliessenden Prüfung erneut aufgenommen.

## Prüfungen

Geprüft hat jeweils der `privacy-reviewer` in eigenem Kontext, nicht die Stelle, die geplant oder umgesetzt hat.

| Prüfung | Datum | Gegenstand (Plan, Issue, PR) | Urteil | Auflagen |
| ------- | ----- | ---------------------------- | ------ | -------- |
| P1 | 2026-12-24 | Umsetzung 0.2.0 (#5–#14), Zweig vor dem Pull Request | unbedenklich mit Auflagen | B1–B9, H1–H5 |

Urteile: «unbedenklich», «unbedenklich mit Auflagen» oder «nicht freigeben». Ein Urteil über einen Plan gilt nicht für
die Umsetzung.

**Nicht geprüft:** Rechtsgrundlagen, Datenschutz-Folgenabschätzung, Hosting, Proxy, Backups, CI, Abhängigkeiten und `eduksx/core`. Die Behebung der Auflagen ist mit Tests belegt, aber noch nicht vom `privacy-reviewer` nachgeprüft.

## Auflagen

| Nr. | Prüfung | Schwere | Kurztext | Fundstelle bzw. Umsetzung | Status |
| --- | ------- | ------- | -------- | ------------------------- | ------ |
| B1 | P1 | vor dem Echtbetrieb | Link zum Setzen des Passworts liess sich auf einen fremden Host lenken | `X-Forwarded-Host` zählt nicht, Links zeigen im Betrieb immer auf `APP_URL` | Im Test |
| B2 | P1 | vor dem Echtbetrieb | Wer unterschreibt, konnte vorher den eigenen Namen ändern | Name nur durch die Administration; Nachweis zeigt die Adresse des Kontos | Im Test |
| B3 | P1 | vor dem Echtbetrieb | «Meine Daten» zeigte Kinder auch nach dem Ende der Beziehung und verlangte keine Bestätigung | gefiltert nach aktuellem Bezug, nur mit frischer Bestätigung | Im Test |
| B4 | P1 | vor dem Echtbetrieb | Auskunft durch die Administration enthielt Inhalte | nur noch Anzahl je Bereich | Im Test |
| B5 | P1 | vor dem Echtbetrieb | Seiten blieben im Verlauf des Browsers lesbar | Verlauf verschlüsselt (nur mit HTTPS oder localhost), Schlüssel verfällt beim Abmelden | Im Test |
| B6 | P1 | vor dem Echtbetrieb | Zugriffsprotokoll enthielt IP-Adresse, Suchbegriffe und Links mit Token | eigenes Format ohne diese Angaben, Grösse begrenzt | Im Test |
| B7 | P1 | vor dem Echtbetrieb | Ohne Datum der Volljährigkeit behielten Eltern den Zugang | Datum ist Pflicht, auch in der Schnittstelle | Im Test |
| B8 | P1 | vor dem Echtbetrieb | Lehrpersonen sahen Unterhaltungen und Unterschriften nach Abgabe der Klasse | Zugang endet mit der Klasse | Im Test |
| B9 | P1 | vor dem Echtbetrieb | Demobetrieb lockerte den zweiten Faktor für alle Konten, Beispielkonten blieben offen | gilt nur für Beispielkonten; ohne Demobetrieb sperrt der Start sie | Im Test |
| H1 | P1 | Hinweis | Fristen liefen ab Ereignis statt ab Ende des Schuljahrs; Konten von Eltern ohne Kind bleiben | Fristen angepasst; Konten ohne Kind: Frage F21 | In Arbeit |
| H2 | P1 | Hinweis | «Alle Sorgeberechtigten» zählt gesperrte Konten nicht mit | Lehrperson sieht einen Hinweis | Im Test |
| H3 | P1 | Hinweis | Cookie ohne «Secure» hinter HTTPS möglich | bei `https` in `APP_URL` immer «Secure» | Im Test |
| H4 | P1 | Hinweis | Aufrufe von Listen stehen nicht im Protokoll | Frage F22 | Offen |
| H5 | P1 | Hinweis | Titel, Aufgabentexte und PDF liegen unverschlüsselt in Datenbank und Ablage | Datenträger und Sicherungen verschlüsseln (Betrieb) | Offen |

Tests: `tests/Feature/AuflagenTest.php`, je mit der Nummer im Namen.

Schwere: blockierend (vor dem Merge), vor dem Echtbetrieb, Hinweis. Nummern werden nicht neu vergeben.
