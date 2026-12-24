# Rollen und Rechte – portal

> Erzeugt mit `php artisan eduksx:rollen-rechte` aus `config/eduksx.php` (`access`) – nicht von Hand ändern.
> Regeln: EduKSX-Architektur KONZEPT-ROLLEN (RO1–RO3). Geprüft wird immer das Recht, nie der Rollenname.

| Recht | Bezeichnung | Scope | Schutzklasse | `reader` | `editor` | `admin` | `guardian` | `student` | `teacher` | `principal` | Super-Admin |
| --- | --- | --- | --- | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| `absences.report` | Absenzen melden (Sorgerecht oder volljährig) | `portal:absences.write` | normal |  |  |  | ✓ | ✓ |  |  | ✓ |
| `administration.access` | Administration: Konten, Klassen, Lernende, Dienstkonten, Protokoll, Betrieb (ohne Inhalte) | `portal:administration.admin` | privileged |  |  | ✓ |  |  |  |  | ✓ |
| `child_records.view` | Absenzen, Noten, Journal und Aufgaben der eigenen Kinder bzw. die eigenen lesen | `portal:child_records.read` | normal |  |  |  | ✓ | ✓ |  |  | ✓ |
| `class_records.edit` | Absenzen bearbeiten, Noten, Journal, Aufgaben und Dokumente der eigenen Klassen erfassen | `portal:class_records.write` | normal |  |  |  |  |  | ✓ |  | ✓ |
| `documents.sign` | Dokumente unterschreiben (Sorgerecht oder volljährig) | `portal:documents.write` | normal |  |  |  | ✓ | ✓ |  |  | ✓ |
| `leave_requests.decide` | Über Gesuche um Dispensation entscheiden (nur diese, keine anderen Schuldaten) | `portal:leave_requests.write` | normal |  |  |  |  |  |  | ✓ | ✓ |
| `messages.send` | Nachrichten schreiben | `portal:messages.write` | normal |  |  |  | ✓ | ✓ | ✓ |  | ✓ |
| `portal.open` | Portal öffnen, eigenes Konto und Mitteilungen | `portal:portal.read` | normal | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |

Schutzklassen: `normal`; `privileged` verlangt den zweiten Faktor; `system` nur Super-Admin.
Super-Admin: alle Rechte ausser besonders schützenswerten (–); dafür braucht auch er eine Rolle (RO3) oder den
protokollierten Notfallzugriff: je Organisation höchstens 60 Minuten, mit Step-up und Grund, Meldung an die Admins (#66).
