# Fragen an Projektverantwortliche:r

Stand: 2026-12-31. Projektverantwortliche:r hat am 28.12.2026 die Fragen F1 bis F27 beantwortet. «Erledigt» heisst: beantwortet. Was noch zu
bauen ist, steht als Issue im Meilenstein 0.3.0; umgesetzt wird es nach der Freigabe. Neue Fragen kommen mit der nächsten
Nummer dazu.

## Zuerst zu klären

| Nr. | Frage | Antwort | Umsetzung | Status |
| --- | --- | --- | --- | --- |
| F1 | Gehören Lernende und ein schmaler Bereich für Lehrpersonen ins Portal? Das Modulregister nennt beide nicht. | ja, beide | umgesetzt; Änderung im Register gemeldet ([EduKSX-Architektur #480](https://github.com/MarkusKeller8200/EduKSX-Architektur/issues/480)) | 🟢 Erledigt |
| F2 | Welches Modul führt künftig Noten, Prüfungen, Journal und Absenzen? | vorerst das Portal | umgesetzt; Lehrpersonen erfassen im Portal (abschaltbar), Dienste liefern über die Schnittstelle | 🟢 Erledigt |
| F3 | Datenschutz-Folgenabschätzung und Vorabkontrolle: Wer reicht sie ein? | Unterlagen fertig vorbereiten; einreichen muss die Schule | [Unterlagen für die Vorabkontrolle](vorabkontrolle/README.md) ([#3](https://github.com/MarkusKeller8200/EduKSX-Portal/issues/3)); bis dahin nur erfundene Daten | 🟢 Erledigt |
| F4 | Dürfen leere Push-Meldungen über Apple, Google, Mozilla und Microsoft laufen? | ja, ohne Inhalt | umgesetzt; je Person einzuschalten, für die ganze Schule abschaltbar. Die rechtliche Beurteilung bleibt bei der Fachperson (P5) | 🟢 Erledigt |

## Fachlich

| Nr. | Frage | Antwort | Umsetzung | Status |
| --- | --- | --- | --- | --- |
| F5 | Endet der Zugang der Eltern mit der Volljährigkeit am selben Tag? | ja, ausser das volljährige Kind stimmt freiwillig zu | Ende am selben Tag umgesetzt, Zustimmung mit [#32](https://github.com/MarkusKeller8200/EduKSX-Portal/issues/32) | 🟢 Erledigt |
| F6 | Ab welchem Alter erhalten Lernende ein eigenes Konto? | die Schule entscheidet, keine Altersgrenze | umgesetzt; Konto nur mit Einladung | 🟢 Erledigt |
| F7 | Wer entscheidet Gesuche um Dispensation, Lehrperson oder Schulleitung? | ab Werk die Lehrperson, umstellbar auf die Schulleitung | umgesetzt | 🟢 Erledigt |
| F8 | Zwei Jokertage je Schuljahr mit Stichtag 1. August? | ja, Anzahl einstellbar | umgesetzt | 🟢 Erledigt |
| F9 | Für welche Formulare genügt die Unterschrift mit dem Finger? | die Schule entscheidet je Dokument | umgesetzt | 🟢 Erledigt |
| F10 | Wie identifizieren sich Eltern für FES und QES (Sign SG9)? | offen, bis EduKSX-Sign angebunden ist | solche Anfragen sind gesperrt | 🟢 Erledigt |
| F11 | Dürfen Lernende Lehrpersonen anschreiben, und sehen Eltern das? | ja; Eltern sehen es nicht | umgesetzt, für die ganze Schule abschaltbar | 🟢 Erledigt |
| F12 | Aufbewahrungsfristen 12 Monate (Schuldaten, Nachrichten) und 24 Monate (Unterschriften)? | ja; Löschen ab Werk ausgeschaltet | umgesetzt; vor dem Einschalten klärt die Schule Aufbewahrungs- und Anbietepflicht (P11) | 🟢 Erledigt |
| F13 | Braucht der Messenger Anhänge, Übersetzung, Umfragen oder Termine? Braucht es eine Prüfung auf Viren? | Bilder und PDF bleiben; dazu Umfragen und Termine; Prüfung auf Viren auf dem eigenen Server | Umfragen und Termine [#34](https://github.com/MarkusKeller8200/EduKSX-Portal/issues/34), Prüfung auf Viren [#35](https://github.com/MarkusKeller8200/EduKSX-Portal/issues/35). Keine Übersetzung von Nachrichten | 🟢 Erledigt |
| F14 | In welchen Sprachen brauchen Eltern das Portal? | die fünf bestehenden, dazu Türkisch, Serbisch und Spanisch | [#33](https://github.com/MarkusKeller8200/EduKSX-Portal/issues/33); Texte der Schule bleiben deutsch | 🟢 Erledigt |
| F27 | Wer prüft die Übersetzungen? | Personen der Schule, die die Sprache sprechen | Listen zum Gegenlesen je Sprache, [#29](https://github.com/MarkusKeller8200/EduKSX-Portal/issues/29) | 🟢 Erledigt |

## Projekt und Betrieb

| Nr. | Frage | Antwort | Umsetzung | Status |
| --- | --- | --- | --- | --- |
| F15 | Repository öffentlich, Lizenz AGPL-3.0, Inhaber Markus Keller wie bei den anderen Modulen? | ja | umgesetzt | 🟢 Erledigt |
| F16 | Adresse der Instanz und Umgebungen dev, test, prod? | Testumgebung im Internet, nur mit erfundenen Daten | [#36](https://github.com/MarkusKeller8200/EduKSX-Portal/issues/36); Anbieter und Adresse sind noch zu wählen | 🟢 Erledigt |
| F17 | Der erste Stand von `main` kam ohne Pull Request ins leere Repository (Blueprint). Ist das so in Ordnung? | ja | für `main` gelten die Regeln seither | 🟢 Erledigt |
| F18 | Wie lange bleibt man in der App angemeldet? | 8 Stunden ohne Nutzung, höchstens 12 Stunden | umgesetzt | 🟢 Erledigt |
| F19 | Braucht es einen Import von Klassen und Konten aus CSV? | ja, mit Vorschau | [#37](https://github.com/MarkusKeller8200/EduKSX-Portal/issues/37) | 🟢 Erledigt |
| F20 | Soll die Schnittstelle gleichzeitige Änderungen abweisen (`If-Match`)? | nein, der letzte Stand gilt | umgesetzt | 🟢 Erledigt |
| F21 | Was geschieht mit Konten von Eltern, deren Kind ausgetreten ist? | nach 3 Monaten automatisch sperren, danach läuft die Löschfrist | [#38](https://github.com/MarkusKeller8200/EduKSX-Portal/issues/38); umgesetzt mit Ankündigung | 🟢 Erledigt |
| F22 | Sollen auch Aufrufe von Listen ins Protokoll? | nein, nur einzelne Kinder und Dokumente | umgesetzt | 🟢 Erledigt |
| F23 | Wohin und wie oft wird gesichert, und wer bewahrt den Schlüssel auf? | verschlüsselte Kopien in einen Speicher in der Schweiz | [#39](https://github.com/MarkusKeller8200/EduKSX-Portal/issues/39); Anbieter, Vertrag und Aufbewahrung des Schlüssels sind noch zu klären | 🟢 Erledigt |
| F24 | Was soll die Einmalpasswort-Datei enthalten? | wie umgesetzt | Adresse, E-Mail und Einmalpasswort des ersten Kontos, 72 Stunden gültig; im Demobetrieb die Beispielkonten | 🟢 Erledigt |
| F25 | Soll das Portal die Rollen und Rechte aus Core übernehmen? | nein, fünf feste Rollen und der Bezug zum Kind genügen | umgesetzt | 🟢 Erledigt |
| F26 | Was gilt für `Sitemap`, `RightsOverview` und `ModuleSwitcher`, die in EduKSX-UI 0.13.0 fehlten oder eine Modulliste brauchen? | Seitenübersicht und «Meine Rechte» in 0.3.0 auf die Bausteine umstellen; `ModuleSwitcher` erst mit Registry | [#27](https://github.com/MarkusKeller8200/EduKSX-Portal/issues/27) | 🟢 Erledigt |
| F28 | Bleibt ein Elternkonto offen, wenn das einzige Kind an der Schule volljährig ist und den Zugang nicht freigibt? | noch offen | Annahme: ja, bis das Kind austritt. Sonst könnte es den Zugang später nicht mehr freigeben; das Konto sieht in dieser Zeit nichts ([#38](https://github.com/MarkusKeller8200/EduKSX-Portal/issues/38)) | Offen |
| F29 | Dürfen Eltern mit Auskunftsrecht, aber ohne Sorgerecht Umfragen beantworten und Gesprächstermine buchen? | noch offen | Annahme: ja, je Person und Kind eine Antwort. Eine Umfrage ist keine Zustimmung ([#34](https://github.com/MarkusKeller8200/EduKSX-Portal/issues/34)) | Offen |
| F30 | Serbisch in lateinischer oder kyrillischer Schrift? | noch offen | Annahme: lateinisch ([#33](https://github.com/MarkusKeller8200/EduKSX-Portal/issues/33)) | Offen |
