# ISDS-Konzept – EduKSX-Portal

Informationssicherheits- und Datenschutzkonzept als Unterlage für die Vorabkontrolle.

Stand: 2026-12-28 · Erstellt von: Claude (Entwurf, #3) · Geprüft durch Fachperson: **OFFEN** ·
Freigabe durch die verantwortliche Stelle: **OFFEN**

Teil der [Unterlagen für die Vorabkontrolle](README.md). Der Aufbau folgt den Inhalten, die das Merkblatt «Vorabkontrolle» (V 3.1, Oktober
2025) nennt. Arbeitshilfe, keine Rechtsberatung.

**Zwei Fassungen:** Dies ist die öffentliche Fassung des Projekts, ohne Adressen, Netzpläne, Schlüssel oder Befunde. Die Schule ergänzt mit
dem Betrieb die Punkte **[Betrieb]** und **[Schule]** in ihrer nicht öffentlichen Fassung und reicht diese ein.

Status an jedem Punkt: Offen · In Arbeit · Im Test · 🟢 Erledigt. «Im Test» heisst: gebaut und in der Testphase, oder als Entwurf vorgelegt.

## 1. Gegenstand und Abgrenzung

| Gehört dazu | Gehört nicht dazu | Status |
| --- | --- | --- |
| EduKSX-Portal mit Datenbank, Zeitplan, Dateiablage und Sicherung | Arbeitsplätze, Netz und Geräte der Schule: ISMS der Schule, **[Schule]** | Im Test |
| Bausteine aus `eduksx/core`: zweiter Faktor, Passkeys, Sicherheitsprotokoll, Sicherung | Zentrale Anmeldung über EduKSX-Ident: [eigenes Paket](https://github.com/MarkusKeller8200/EduKSX-Core/blob/main/docs/vorabkontrolle/README.md) | Im Test |
| Schnittstelle des Portals für andere Module der Schule | Diese Module selbst | Im Test |
| Versand von E-Mails und leeren Push-Meldungen | Geräte der Eltern und Lernenden | Im Test |

## 2. Systeme und Datenflüsse

| Teil | Aufgabe | Personendaten | Status |
| --- | --- | --- | --- |
| Anwendung | Oberfläche und Schnittstelle | ja | Im Test |
| Zeitplan | Meldungen verschicken, Fristen anwenden, täglich sichern | ja | Im Test |
| Datenbank (PostgreSQL) | Daten einer einzigen Schule | ja | Im Test |
| Dateiablage | Dokumente, Anhänge, Sicherungen | ja | Im Test |
| Vorgeschalteter Webserver mit HTTPS | verschlüsselte Verbindung nach aussen | nur im Durchgang | Offen (**[Betrieb]**) |

| Von | Nach | Inhalt | Schutz | Status |
| --- | --- | --- | --- | --- |
| Eltern, Lernende, Schule | Portal | Anmeldung, Angaben, Dateien | HTTPS, zweiter Faktor oder Passkey (Lernende freiwillig) | Im Test; HTTPS Offen (**[Betrieb]**) |
| Module der Schule | Portal | Klassen, Beziehungen, Schuldaten, Entscheide | Dienstkonto mit einzeln erteilten Rechten, HTTPS | Im Test |
| Virenprüfung | `database.clamav.net` (Ausland) | Abruf neuer Virendefinitionen | keine Dateien, keine Personendaten; der Anbieter sieht die Adresse des Servers | Im Test |
| Portal | Push-Dienst des Browsers (Ausland) | leere Meldung an die Adresse des Geräts | kein Name, kein Inhalt; nur bekannte Dienste | Im Test |
| Portal | E-Mail-Versand | E-Mail-Adresse, neutraler Text, Link | **[Betrieb]**: Anbieter, Vertrag, Verschlüsselung | Offen |
| Portal | Kopie der Sicherung | alles, verschlüsselt | nur mit dem privaten Schlüssel lesbar; Speicher in der Schweiz (#39) | Offen |

| Umgebung | Daten | Ort | Status |
| --- | --- | --- | --- |
| Lokaler Test | nur erfunden | eigener Rechner | Im Test |
| Test im Internet (#36) | nur erfunden | noch zu wählen | Offen |
| Betrieb | echt | Schweiz; **[Betrieb]**: Anbieter, Standort, Unterauftragnehmer, Systemübersicht mit Netz und Verwaltungszugängen | Offen |

## 3. Technologie

PHP mit Laravel, React, PostgreSQL, in Containern. Fremdkomponenten mit Lizenz stehen in `docs/third-party.json`. Kein KI-Dienst, keine
Statistik, keine Schriften von fremden Servern. Neue Technologien im Sinn von § 24 IDV setzt das Portal nach Einschätzung des Projekts nicht
ein. Passkeys prüfen Fingerabdruck oder Gesicht nur auf dem Gerät der Person. Status: Im Test.

## 4. Schutzbedarf

Stufen des Kantons nach
[KONZEPT-DATENSCHUTZ-ZH](https://github.com/MarkusKeller8200/EduKSX-Architektur/blob/main/docs/KONZEPT-DATENSCHUTZ-ZH.md), Abschnitt 2.

| Datenbestand | Stufe (Vorschlag) | Status |
| --- | --- | --- |
| Konten, Klassen, Zuteilungen | intern | Im Test |
| Beziehungen, Absenzen, Noten, Journal, Nachrichten, Dokumente | vertraulich | Im Test |
| Sicherheitsprotokoll | intern | Im Test |
| Schlüssel, Sicherungen | vertraulich | Im Test |

| Schutzziel | Bedarf (Vorschlag) | Begründung | Status |
| --- | --- | --- | --- |
| Vertraulichkeit | hoch | besondere Personendaten von Kindern | Im Test |
| Integrität | hoch | falsche Rechte öffnen den Zugriff, Unterschriften müssen halten | Im Test |
| Verfügbarkeit | mittel | dringende Fälle laufen über das Telefon. **[Schule]** bestätigt | Offen |
| Nachvollziehbarkeit | hoch | Einsicht und Änderungen müssen belegbar sein | Im Test |

**[Schule]**: Sicherheitsstufe nach der Verordnung über die Informationsverwaltung und -sicherheit (IVSV, LS 170.8) festlegen. Status: Offen.

## 5. Risiken und Massnahmen

### 5.1 Risikoanalyse

16 Risiken in der [Folgenabschätzung](../DATENSCHUTZ-FOLGENABSCHAETZUNG.md), Abschnitt 3, für das Formular zu den Gruppen A bis F
zusammengezogen ([FORMULAR-DSFA.md](FORMULAR-DSFA.md), Ziffern 3 und 4). Status: Im Test.

**[Betrieb]**: Risikoanalyse der Infrastruktur. Status: Offen.

### 5.2 Massnahmen

| Nr. | Bereich | Massnahme | Zuständig | Risiko | Status |
| --- | --- | --- | --- | --- | --- |
| M1 | Anmeldung | nur mit Einladung; zweiter Faktor oder Passkey, für Lernende freiwillig; Schutz vor Fehlversuchen | Anwendung | B | Im Test |
| M2 | Sitzung | Ende nach 8 Stunden ohne Nutzung, spätestens nach 12 Stunden; Bestätigung vor heiklen Schritten | Anwendung | B | Im Test |
| M3 | Zugriff | jede Abfrage auf dem Server geprüft; fremde Kennung ergibt «nicht gefunden» | Anwendung | A | Im Test |
| M4 | Beziehungen | Auskunfts- und Sorgerecht getrennt und befristet; Ende mit der Volljährigkeit, danach nur mit widerrufbarer Zustimmung des Kindes (#32) | Anwendung, Schule | A | Im Test |
| M5 | Trennung der Aufgaben | Administration verwaltet und sieht keine Inhalte; Schulleitung sieht nur Gesuche | Anwendung | A, C | Im Test |
| M6 | Verschlüsselung in der Anwendung | Freitexte, Nachrichten, Anhänge und Bild der Unterschrift. Nicht verschlüsselt: Noten, Titel, Aufgabentexte, PDF der Schule | Anwendung | C | Im Test |
| M7 | Verschlüsselung der Datenträger | gleicht aus, was M6 nicht abdeckt | Betrieb | C | Offen |
| M8 | Dateien | nur PDF, JPG und PNG nach Inhalt geprüft, Grösse begrenzt; Ort und Gerät entfernt; Virenprüfung auf dem eigenen Server, ohne sie wird nichts gespeichert (#35) | Anwendung | D | Im Test |
| M9 | Meldungen | ohne Inhalt; keine persönlichen Daten im Speicher der App | Anwendung | B, D | Im Test |
| M10 | Protokoll | Einsicht von Lehrpersonen in einzelne Kinder und Dokumente, Änderungen von Konten, Beziehungen und Zuteilung zu Klassen, Exporte; ohne Inhalte. Listen stehen nicht im Protokoll (Entscheid F22) | Anwendung | A, C | Im Test |
| M11 | Technische Protokolle | ohne IP-Adresse, Suchbegriffe und Links mit Geheimnissen | Anwendung, Betrieb | C | Im Test; Webserver Offen |
| M12 | Sicherung | täglich, verschlüsselt, 30 Tage; Probelauf mit dem Skript; privater Schlüssel getrennt vom Server | Anwendung, Betrieb | C, F | Im Test; Ablage des Schlüssels Offen |
| M13 | Wiederherstellung | Nach dem Zurückspielen bleiben gelöschte Konten und Lernende gelöscht, Fristen laufen nach, Sperren und Entzüge gelten weiter. Von Hand gelöschte Einträge, z. B. im Journal, kommen zurück und sind erneut zu löschen; beim Umzug von Hand prüfen | Anwendung, Betrieb | F | Im Test |
| M14 | Löschen | Fristen eingebaut, ab Werk aus; Vorschau vor dem Einschalten | Schule | F | Offen (Anbietepflicht) |
| M15 | Unterschrift | Prüfsumme, Konto und Zeitpunkt im Nachweis; für Formvorschriften gesperrt, bis EduKSX-Sign angebunden ist | Anwendung, Schule | E | Im Test |
| M16 | Entwicklung | Tests zu Zugriff, Löschen und Sicherung bei jeder Änderung; unabhängige Datenschutzprüfung; nur erfundene Testdaten | Projekt | A bis F | Im Test |
| M17 | Härtung und Netz | Server, Aktualisierungen, HTTPS, Verwaltungszugänge | Betrieb | B, C | Offen |
| M18 | Verträge | Auftragsbearbeitung, Geheimhaltung, Unterauftragnehmer | Schule, Betrieb | C | Offen |
| M19 | Organisation | Änderungen beim Sorgerecht sofort eintragen, Austritte sperren, Regeln für Fotos, Weg ohne Portal, Information der Eltern | Schule | A, D | Offen |

### 5.3 Rechte der Betroffenen

| Recht | Umsetzung | Zuständig | Status |
| --- | --- | --- | --- |
| Auskunft | «Meine Daten» lädt die eigenen Angaben als Datei; «Meine Rechte» zeigt, wer sie sieht | Anwendung | Im Test |
| Berichtigung | Lehrperson bei Inhalten, Administration bei Name und Beziehung | Schule | Im Test |
| Löschung | nach Frist; früher auf Entscheid der Schule | Schule | Offen |
| Information | Datenschutzerklärung im Portal als Entwurf | Schule | Offen |

## 6. Rollen

| Rolle | Sieht | Status |
| --- | --- | --- |
| Eltern | eigene Kinder mit Auskunftsrecht | Im Test |
| Lernende | eigene Angaben; Journal nur, wenn freigegeben | Im Test |
| Lehrperson | Lernende der eigenen Klassen | Im Test |
| Schulleitung | nur Gesuche um Dispensation | Im Test |
| Administration | Konten, Klassen, Beziehungen, Protokoll; keine Inhalte | Im Test |

Massgebend sind [ROLLEN-RECHTE.md](../ROLLEN-RECHTE.md) und [KONZEPT-PORTAL.md](../KONZEPT-PORTAL.md), Abschnitt 4. **[Schule]**: Wer welche
Rolle hat und wer das Protokoll kontrolliert. Status: Offen.

## 7. Prüfung und Abnahme

| Prüfung | Wann | Zuständig | Status |
| --- | --- | --- | --- |
| Automatische Tests | bei jeder Änderung | Projekt | Im Test |
| Datenschutzprüfung am Code ([Auflagen](../DATENSCHUTZ-AUFLAGEN.md)), Nachprüfung aller Auflagen | vor echten Daten | Projekt | In Arbeit |
| Penetrationstest | vor echten Daten | Projekt, Betrieb | Offen |
| Vorabkontrolle | vor echten Daten | Schule | Offen |
| Wiederherstellung aus einer Kopie | vor echten Daten, danach mindestens jährlich | Betrieb | Offen |
| Kontrolle von Beziehungen, Konten und Protokoll | zu Beginn jedes Schuljahrs (Vorschlag) | Schule | Offen |
| Abnahme und Übernahme des Restrisikos | vor echten Daten | Schule | Offen |

## 8. Notfall

| Fall | Verhalten | Status |
| --- | --- | --- |
| Portal fällt aus | Telefon und Papier; Absenzen telefonisch | Offen (**[Schule]**) |
| Daten verloren oder verfälscht | Zurückspielen mit `portal-sichern`; verloren geht höchstens ein Tag, wenn die letzte Sicherung brauchbar ist | Im Test |
| Schlüssel der Sicherung verloren | keine Sicherung mehr lesbar; darum zweite Ablage. **[Betrieb]** | Offen |
| Konto oder Gerät in fremden Händen | Administration sperrt das Konto, die Person setzt Passwort und zweiten Faktor neu | Im Test |
| Datenschutzverletzung | eindämmen, Betroffene über das Protokoll bestimmen, der Datenschutzbeauftragten melden, Betroffene informieren. **[Schule]**: Zuständige und Fristen | Offen |

## 9. Ende des Betriebs

| Nr. | Schritt | Zuständig | Status |
| --- | --- | --- | --- |
| L1 | Eltern und Lernende informieren, «Meine Daten» anbieten | Schule | Offen |
| L2 | Unterlagen dem Archiv anbieten | Schule | Offen |
| L3 | Datenbank, Dateien, Schlüssel und Sicherungen löschen, auch Kopien ausserhalb | Betrieb | Offen |
| L4 | Löschung schriftlich bestätigen | Betrieb | Offen |

## 10. Offene Punkte

Alle Zeilen mit **[Betrieb]** und **[Schule]**, dazu P1 bis P15 der [Folgenabschätzung](../DATENSCHUTZ-FOLGENABSCHAETZUNG.md), Abschnitt 7.
Status: Offen.

## 11. Verlauf

- 2026-12-28: angelegt als Entwurf (#3).
