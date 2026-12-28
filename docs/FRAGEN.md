# Gesammelte Fragen an Projektverantwortliche:r

Stand: 2026-12-24. Umgesetzt ist jeweils die Annahme; eine andere Antwort wird als Issue nachgezogen.

## Zuerst zu klären

| Nr. | Frage | Umgesetzte Annahme | Status |
| --- | --- | --- | --- |
| F1 | Gehören Lernende und ein schmaler Bereich für Lehrpersonen ins Portal? Das Modulregister nennt beide nicht. | ja, beide; Änderung im Register über EduKSX-Architektur nötig | Offen |
| F2 | Welches Modul führt künftig Noten, Prüfungen, Journal und Absenzen? | keines; Lehrpersonen erfassen im Portal (abschaltbar), Dienste liefern über die Schnittstelle | Offen |
| F3 | Datenschutz-Folgenabschätzung und Vorabkontrolle: Wer reicht sie ein? | Entwurf der [Folgenabschätzung](DATENSCHUTZ-FOLGENABSCHAETZUNG.md) liegt vor, einreichen muss die Schule; bis dahin nur erfundene Daten | Offen |
| F4 | Dürfen leere Push-Meldungen über Apple, Google, Mozilla und Microsoft laufen? | ja, je Person einzuschalten, ohne Inhalt; für die ganze Schule abschaltbar | Offen |

## Fachlich

| Nr. | Frage | Umgesetzte Annahme | Status |
| --- | --- | --- | --- |
| F5 | Endet der Zugang der Eltern mit der Volljährigkeit am selben Tag? | ja, das Kind erhält die Rechte selbst | Offen |
| F6 | Ab welchem Alter erhalten Lernende ein eigenes Konto? | keine Altersgrenze, die Schule lädt ein | Offen |
| F7 | Wer entscheidet Gesuche um Dispensation, Lehrperson oder Schulleitung? | einstellbar; ab Werk die Lehrperson, mit einem Schalter die Schulleitung | Offen |
| F8 | Zwei Jokertage je Schuljahr mit Stichtag 1. August? | ja, Anzahl einstellbar | Offen |
| F9 | Für welche Formulare genügt die Unterschrift mit dem Finger? | die Schule entscheidet je Dokument | Offen |
| F10 | Wie identifizieren sich Eltern für FES und QES (Sign SG9)? | solche Anfragen sind gesperrt, bis Sign angebunden ist | Offen |
| F11 | Dürfen Lernende Lehrpersonen anschreiben, und sehen Eltern das? | ja; Eltern sehen es nicht | Offen |
| F12 | Aufbewahrungsfristen 12 Monate (Schuldaten, Nachrichten) und 24 Monate (Unterschriften)? | ja, Löschen ab Werk ausgeschaltet | Offen |
| F13 | Braucht der Messenger Anhänge, Übersetzung, Umfragen oder Termine? Braucht es eine Prüfung auf Viren? | Bilder und PDF ja, abschaltbar, ohne Prüfung auf Viren; das andere nicht | Offen |
| F14 | In welchen Sprachen brauchen Eltern das Portal? | Deutsch, Englisch, Albanisch, Portugiesisch, Italienisch; Texte der Schule bleiben deutsch | Offen |
| F27 | Wer prüft die Übersetzungen? | noch niemand; Deutsch gilt | Offen |

## Projekt und Betrieb

| Nr. | Frage | Umgesetzte Annahme | Status |
| --- | --- | --- | --- |
| F15 | Repository öffentlich, Lizenz AGPL-3.0, Inhaber Markus Keller wie bei den anderen Modulen? | ja | Offen |
| F16 | Adresse der Instanz und Umgebungen dev, test, prod? | noch keine; nur lokales Docker | Offen |
| F17 | Der erste Stand von `main` kam ohne Pull Request ins leere Repository (Blueprint). Ist das so in Ordnung? | ja, ab jetzt gelten die Regeln für `main` | Offen |
| F18 | Wie lange bleibt man in der App angemeldet? | 8 Stunden ohne Nutzung, höchstens 12 Stunden; das heisst täglich neu anmelden, mit Passkey ein Fingerdruck | Offen |
| F19 | Braucht es einen Import von Klassen und Konten aus CSV? | nicht in 0.2.0; von Hand oder über die Schnittstelle | Offen |
| F20 | Soll die Schnittstelle gleichzeitige Änderungen abweisen (`If-Match`)? | nein, der letzte Stand gilt | Offen |
| F21 | Was geschieht mit Konten von Eltern, deren Kind ausgetreten ist? | bleiben ohne Zugriff auf Inhalte, bis die Administration sie sperrt | Offen |
| F22 | Sollen auch Aufrufe von Listen ins Protokoll? | nein, nur einzelne Kinder und Dokumente | Offen |
| F23 | Wohin und wie oft wird gesichert, und wer bewahrt den Schlüssel auf? | täglich im Docker-Volume, 30 Tage; Kopie auf einen eigenen Ordner mit `portal-sichern`; der Schlüssel liegt bei der Person, die installiert | Offen |
| F24 | Was soll die Einmalpasswort-Datei enthalten? | Adresse, E-Mail und Einmalpasswort des ersten Kontos der Administration, 72 Stunden gültig, nur zum Setzen des eigenen Passworts; im Demobetrieb die Beispielkonten | Offen |
| F25 | Soll das Portal die Rollen und Rechte aus Core übernehmen? | nein, fünf feste Rollen und der Bezug zum Kind genügen | Offen |
| F26 | Was gilt für `Sitemap`, `RightsOverview` und `ModuleSwitcher`, die in EduKSX-UI 0.13.0 fehlten oder eine Modulliste brauchen? | Seitenübersicht und «Meine Rechte» als eigene Teile umgesetzt; seit EduKSX-UI 0.18.0 sind die Bausteine da, Umstellung als #27 vorgeschlagen. `ModuleSwitcher` erst mit Registry | Offen |
