# Für Entwickler:innen

Andere Programme liefern Klassen, Lernende, Bezugspersonen, Noten, Journal und Aufgaben über die Schnittstelle. Gemeldete Absenzen und den Stand der Unterschriften holen sie dort ab. So bleibt jedes EduKSX-Modul zuständig für seine Daten, und das Portal zeigt sie den Familien.

- [Interaktive Dokumentation](/api/docs)
- [OpenAPI-Datei](/api/openapi.json)

## Zugang

Die Administration legt unter «Dienstkonten» einen Zugang an und erteilt nur die nötigen Rechte. Der Schlüssel erscheint einmal und läuft ab.

```
curl -H "Authorization: Bearer $SCHLUESSEL" "https://portal.example/api/v1/absences"
```

## Schreiben mit eigener Kennung

Das liefernde Programm gibt jedem Datensatz seine eigene Kennung mit. Ein zweiter Aufruf mit derselben Kennung ändert den Datensatz, statt einen neuen anzulegen. Darum lässt sich eine Übertragung gefahrlos wiederholen.

## Quellcode

[github.com/MarkusKeller8200/EduKSX-Portal](https://github.com/MarkusKeller8200/EduKSX-Portal), Lizenz AGPL-3.0-or-later.
