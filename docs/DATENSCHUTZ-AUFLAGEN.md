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
| P2 | 2026-12-24 | Nachprüfung der Behebung am Code (Commit f380e45) | unbedenklich mit Auflagen | N1–N6 |
| P3 | 2026-12-24 | Umsetzung #19–#23 (Sicherung, Rechte, Gesuche, Anhänge, Sprachen), vor dem Pull Request | unbedenklich mit Auflagen | S1–S10 |
| P4 | 2026-12-28 | «Wer Ihre Angaben sieht» (#27), Dauer der Anmeldung, Unterlagen für die Vorabkontrolle (#3), vor dem Pull Request | unbedenklich mit Auflagen | V1–V4 |
| P5 | 2026-12-31 | Freigabe durch Volljährige (#32), Virenprüfung (#35), Elternkonten ohne Kind (#38), vor dem Pull Request | unbedenklich mit Auflagen | W1–W12 |
| P6 | 2026-12-31 | Umfragen und Termine (#34), Import aus CSV (#37), Sprachen (#33), vor dem Pull Request | unbedenklich mit Auflagen | X1–X6 |

Urteile: «unbedenklich», «unbedenklich mit Auflagen» oder «nicht freigeben». Ein Urteil über einen Plan gilt nicht für
die Umsetzung.

**Nicht geprüft:** Rechtsgrundlagen, Datenschutz-Folgenabschätzung, Hosting, Proxy, Backups, CI, Abhängigkeiten und `eduksx/core`. Die Behebung von N1–N6, S1–S10, V1–V4, W1–W12 und X1–X6 ist noch nicht nachgeprüft.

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
| H1 | P1 | Hinweis | Fristen liefen ab Ereignis statt ab Ende des Schuljahrs; Konten von Eltern ohne Kind bleiben | Fristen angepasst; Konten ohne Kind werden nach 3 Monaten gesperrt (F21, #38) | Im Test |
| H2 | P1 | Hinweis | «Alle Sorgeberechtigten» zählt gesperrte Konten nicht mit | Lehrperson sieht einen Hinweis | Im Test |
| H3 | P1 | Hinweis | Cookie ohne «Secure» hinter HTTPS möglich | bei `https` in `APP_URL` immer «Secure» | Im Test |
| H4 | P1 | Hinweis | Aufrufe von Listen stehen nicht im Protokoll | bestätigt: nur einzelne Kinder und Dokumente (F22, 28.12.2026); die Nachprüfung beurteilt es | Im Test |
| H5 | P1 | Hinweis | Titel, Aufgabentexte und PDF liegen unverschlüsselt in Datenbank und Ablage | Datenträger und Sicherungen verschlüsseln (Betrieb) | Offen |
| N1 | P2 | vor dem Echtbetrieb | Verlauf im Browser blieb nach abgelaufener Sitzung lesbar | Schlüssel verfällt auch auf der Seite «Anmelden» | Im Test |
| N2 | P2 | vor dem Echtbetrieb | Auskunft durch die Administration liess beendete Beziehungen weg | nennt alles Gespeicherte, ohne Inhalte | Im Test |
| N3 | P2 | vor dem Echtbetrieb | Antworten an eine Lehrperson, welche die Klasse abgegeben hat, blieben ungelesen | Antworten ist dann gesperrt, mit Hinweis | Im Test |
| N4 | P2 | Hinweis | Links in Mails konnten `http` statt `https` tragen | Schema kommt aus `APP_URL` | Im Test |
| N5 | P2 | Hinweis | Frist für Dokumente mit offenen Anfragen war nicht benannt | «offene nach dem Versand» | Im Test |
| N6 | P2 | Hinweis | Liste der Dokumente zählte Lernende anderer Klassen | gezählt wird nur, wer noch in der eigenen Klasse ist | Im Test |
| S1 | P3 | vor dem Echtbetrieb | Nach einem Wechsel des Schlüssels waren neue Sicherungen nicht lesbar | Dateien tragen die Kennung des Schlüssels und werden neu versiegelt | Im Test |
| S2 | P3 | vor dem Echtbetrieb | Kopieren löschte fremde Dateien im Zielordner | gelöscht wird nur, was dem eigenen Namensmuster folgt | Im Test |
| S3 | P3 | vor dem Echtbetrieb | Scheiterte das Zurückspielen, war der Stand davor nicht brauchbar | Dateiliste entsteht auch dann; unvollständige Sicherungen werden verworfen | Im Test |
| S4 | P3 | vor dem Echtbetrieb | Entzogene Zugänge lebten beim Zurückspielen wieder auf | Sperren, Beziehungen, Rollen und Zuteilungen werden danach erneut eingeschränkt; Klassenwechsel meldet das Skript | Im Test |
| S5 | P3 | vor dem Echtbetrieb | Löschfristen hingen vom Schalter in der Sicherung ab | heutiger Schalter und heutige Fristen gelten | Im Test |
| S6 | P3 | vor dem Echtbetrieb | Eine nicht geschriebene Datei blieb unbemerkt | Ablage bricht mit Fehler ab | Im Test |
| S7 | P3 | vor dem Echtbetrieb | Nachträge an eine Klasse erreichten Personen ohne Bezug zur Klasse | Teilnahme endet, Erhaltenes bleibt | Im Test |
| S8 | P3 | Hinweis | Bilder behielten Texte (PNG) und angehängte Videos (JPG) | beides wird entfernt; Angaben zum Verfasser in PDF bleiben | Im Test |
| S9 | P3 | Hinweis | Frist der Kopien ausserhalb gilt nur mit dem Skript im selben Ordner | Betriebskonzept der Schule | Offen |
| S10 | P3 | Hinweis | Sprache einer Person ging auf dem gleichen Gerät auf das nächste Konto über | Wahl nach der Anmeldung bleibt im Konto | Im Test |
| V1 | P4 | vor dem Echtbetrieb | «Wer Ihre Angaben sieht» war unvollständig oder zu weit | Kenntnisnahmen, Sorgerecht, angeschlossene Programme und andere Lehrpersonen ergänzt | Im Test |
| V2 | P4 | vor dem Echtbetrieb | Einsicht in Dokumente stand nicht im Protokoll, obwohl F22 das festhält | `document.viewed`, höchstens einmal je Stunde | Im Test |
| V3 | P4 | vor dem Echtbetrieb | Zuteilung von Lehrpersonen zu Klassen stand nicht im Protokoll | `class.teacher_added` und `class.teacher_removed`, auch über die Schnittstelle | Im Test |
| V4 | P4 | vor dem Echtbetrieb | Unterlagen sagten, alles Gelöschte bleibe nach dem Zurückspielen gelöscht | Text eingeschränkt: Einzelne Einträge sind erneut zu löschen | Im Test |
| W1 | P5 | vor dem Echtbetrieb | Freigabe lebte wieder auf, wenn eine beendete Beziehung verlängert wurde | nach dem Ende ist neu zuzustimmen | Im Test |
| W2 | P5 | vor dem Echtbetrieb | Freigabe galt nach einem Wechsel des Kontos der lernenden Person weiter | verfällt beim Wechsel des Kontos und wenn die Person wieder als minderjährig gilt | Im Test |
| W3 | P5 | vor dem Echtbetrieb | Zurückspielen brachte eine Freigabe zurück, wenn die Beziehung heute fehlt | Freigabe wird dann entfernt | Im Test |
| W4 | P5 | vor dem Echtbetrieb | Eltern Volljähriger ohne Freigabe wären gesperrt worden, eine spätere Freigabe unmöglich | Beziehung zu einem volljährigen Kind an der Schule hält das Konto offen (F28) | Im Test |
| W5 | P5 | vor dem Echtbetrieb | Kürzere Frist rückte die Sperre vor den angekündigten Tag | der angekündigte Tag ist gespeichert, früher wird nie gesperrt | Im Test |
| W6 | P5 | vor dem Echtbetrieb | Verschlüsselte PDF galten als geprüft, auch jene, die sich ohne Passwort öffnen | werden abgewiesen | Im Test |
| W7 | P5 | Hinweis | Früher erhaltene Mitteilungen an die Klasse bleiben Eltern nach Volljährigkeit und Widerruf lesbar | gewollt: Sie nennen kein einzelnes Kind; Nachträge enden | Im Test |
| W8 | P5 | Hinweis | Bild der Unterschrift konnte angehängte Daten enthalten | nur die Abschnitte des Bildes werden gespeichert | Im Test |
| W9 | P5 | Hinweis | Freigabe für ein gesperrtes Konto war möglich | abgewiesen | Im Test |
| W10 | P5 | Hinweis | Text der Freigabe nannte die Grenze des Widerrufs nicht, die Fassung war nicht festgehalten | Satz ergänzt, Fassung steht im Protokoll, Auskunft nennt Freigaben auch nach dem Austritt | Im Test |
| W11 | P5 | Hinweis | Folgenabschätzung und Konzept nannten die Funktionen als nicht gebaut | nachgeführt | Im Test |
| W12 | P5 | Hinweis | ClamAV holt Definitionen aus dem Ausland; der Anbieter erfährt die Adresse des Servers | keine Personendaten; bei Bedarf eigener Spiegel im Netz der Schule | Im Test |
| X1 | P6 | vor dem Echtbetrieb | Ein wiederverwendeter Schlüssel im Import hätte ein Kind still durch ein anderes ersetzt | anderer Name und anderes Datum sind ein Fehler, ein anderer Name ein Hinweis mit Warnung | Im Test |
| X2 | P6 | vor dem Echtbetrieb | Neue Beziehungen und Konten zu bestehenden Kindern fielen in der Vorschau nicht auf | Warnung «mehr Zugang», zuoberst und aufgeklappt; Klassenwechsel stehen als Änderung ohne Warnung da | Im Test |
| X3 | P6 | vor dem Echtbetrieb | Nach Abgabe der Klasse konnte die Lehrperson Umfragen beenden und Termine freigeben | nur noch mit aktiver Zuteilung zur Klasse | Im Test |
| X4 | P6 | Hinweis | Ohne Auskunftsrecht blieb lesbar, welche Termine frei sind | nur noch der eigene Termin | Im Test |
| X5 | P6 | Hinweis | Antworten und Buchen genügt das Auskunftsrecht | als Annahme F29 festgehalten, Entscheid offen | Offen |
| X6 | P6 | Hinweis | Ein Datenbankfehler beim Import hätte Namen ins Protokoll des Servers geschrieben | nur der Fehlercode wird festgehalten | Im Test |

Tests: `tests/Feature/AuflagenTest.php`, je mit der Nummer im Namen; N1–N3 bei B5, B4 und B8. B6 prüft der Job `container`. S1, S3–S5 prüft `SicherungTest`, S7 und S8 `AnhaengeTest`, S10 `SprachenTest`, W1, W2 und W9 `FreigabeTest`, W3 `SicherungTest`, W4 und W5 `OhneKindTest`, W6 `AnhaengeTest`. Ohne eigenen Test: H2, H3, N4–N6, S2, S6.

Schwere: blockierend (vor dem Merge), vor dem Echtbetrieb, Hinweis. Nummern werden nicht neu vergeben.
