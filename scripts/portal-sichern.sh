#!/usr/bin/env bash
# Sicherungen von EduKSX-Portal: anlegen und auf diesen Rechner kopieren, prüfen, zurückspielen. Jede enthält Datenbank,
# Dokumente und Anhänge und ist verschlüsselt. Täglich um 2.30 Uhr entsteht von selbst eine, aufbewahrt 30 Tage.
#
#   bash portal-sichern.sh                       jetzt sichern und alle Sicherungen nach docker/sicherungen kopieren
#   bash … --nach <ordner>                       dorthin kopieren, z. B. auf ein Netzlaufwerk (auch PORTAL_SICHERUNG_ORDNER)
#   bash … --liste                               vorhandene Sicherungen
#   bash … --pruefen [Kennung]                   Probelauf: lesbar und vollständig? Ändert nichts (ohne Angabe die neuste)
#   bash … --zurueckspielen [Kennung]            heutigen Stand ersetzen, nach Bestätigung; der wird vorher gesichert
#   bash … --neuer-rechner <ordner>              Portal auf einem neuen Rechner aus diesen Kopien aufbauen
#   … --schluessel <datei>                       wiederherstellung.txt, wenn sie nicht mehr in docker/ liegt
#
# Windows: portal-sichern.cmd doppelklicken. Eine Sicherung passt zu genau dem Stand der Datenbank, mit dem sie entstand:
# Nach einer Aktualisierung mit neuen Tabellen lässt sie sich nur mit dem damaligen Stand des Portals zurückspielen.
set -euo pipefail

# shellcheck source=scripts/portal-aktualisieren.sh
source "$(dirname "${BASH_SOURCE[0]}")/portal-aktualisieren.sh"

ABLAGE=/var/lib/portal
KENNUNG='????????-????-????-????-????????????'

# Git Bash würde aus «container:/pfad» einen Windows-Pfad machen; Pfade auf dem Rechner sind darum immer relativ
kopieren() { MSYS_NO_PATHCONV=1 docker cp -q "$1" "$2" > /dev/null; }

# Neuste Sicherung in einem Ordner (Befehl für sh, dort und im Container). Kennungen sind nach Zeit geordnet, die Zeit der Dateien
# geht beim Kopieren verloren. Der Stand, den ein Zurückspielen gerade ersetzt hat, zählt nicht: Den wählt man ausdrücklich.
NEUSTE='for f in *.dateien.json; do id="${f%.dateien.json}"; [ ! -f "$id.manifest.json" ] || grep -Eq "\"trigger\": *\"pre_restore\"" "$id.manifest.json" || echo "$id"; done | sort | tail -n 1'

schluesselzeile() { sed -n "s/^$1: //p" "$schluessel" | tail -n 1 | tr -d '\r'; }

# Der private Schlüssel geht nur über die Standardeingabe in den Container
wiederherstellen() { schluesselzeile Schlüsselpaar | docker exec -i -u www-data "$NAME" php artisan portal:wiederherstellen "$@" 2> >(ohne_protokoll); }

# Das Protokoll des Containers (JSON) gehört nicht in die Anzeige, andere Meldungen schon
ohne_protokoll() { grep -v '^{"message"' >&2 || true; }

laeuft() { [ -n "$(dc ps -q --status running app 2> /dev/null)" ] || abbruch "EduKSX-Portal läuft nicht. Starten mit portal-aktualisieren."; }

schluessel_da() {
    [ -f "$schluessel" ] || abbruch "Der Schlüssel fehlt. Die Datei wiederherstellung.txt mit --schluessel <datei> angeben."
    [ -n "$(schluesselzeile Schlüsselpaar)" ] || abbruch "In $schluessel steht kein Schlüsselpaar."
}

# Kopien älter als 30 Tage löschen, dazu Dateien, die keine Sicherung mehr nennt: dieselbe Frist wie im Portal
aufraeumen() {
    local datei name
    find . -maxdepth 1 -type f \( -name "$KENNUNG.eduksx-backup" -o -name "$KENNUNG.manifest.json" -o -name "$KENNUNG.dateien.json" \) -mtime +30 -delete
    [ -d dateien ] || return 0
    cat -- *.dateien.json 2> /dev/null > .genannt || true
    for datei in dateien/*; do
        name="${datei##*/}"
        # Nur eigene Dateien, der Ordner kann auch anderes enthalten
        [[ "$name" =~ ^[0-9a-f]{16}_(dokumente|anhaenge)_[A-Za-z0-9-]+\.[a-z]{3,4}$ ]] || continue
        # «…_anhaenge_<id>.enc» heisst in der Liste «anhaenge\/<id>.enc»
        grep -qF -- "${name##*_}" .genannt || rm -f -- "$datei"
    done
    rm -f .genannt
}

sichern() {
    local ziel="$1"
    laeuft
    [ -n "$(env_wert EDUKSX_BACKUP_PUBLIC_KEY)" ] || abbruch "Der Schlüssel der Sicherung fehlt noch. Einmal portal-aktualisieren starten, das legt ihn an."
    meldung "Sichern"
    artisan portal:sicherung 2> >(ohne_protokoll)
    meldung "Kopieren"
    (
        umask 077
        mkdir -p "$ziel"
        cd "$ziel"
        kopieren "$NAME:$ABLAGE/sicherungen/." .
        mkdir -p loeschregister
        kopieren "$NAME:$ABLAGE/loeschregister/." loeschregister
        aufraeumen
        printf 'Kopien liegen in %s\n' "$PWD"
    )
    if [ -f wiederherstellung.txt ]; then
        printf 'Den Schlüssel docker/wiederherstellung.txt getrennt von den Kopien aufbewahren und hier löschen.\n'
    fi
}

neuer_rechner() {
    local quelle="$1" id port adresse name
    schluessel_da
    [ ! -e .env ] || abbruch "Hier gibt es schon ein Portal (docker/.env). Zum Ersetzen der Daten: --zurueckspielen."
    ! docker volume inspect "${NAME}_portal-datenbank" > /dev/null 2>&1 || abbruch "Hier gibt es schon Daten eines Portals (Volume ${NAME}_portal-datenbank)."
    id="$(cd "$quelle" && sh -c "$NEUSTE")"
    [ -n "$id" ] && [ -d "$quelle/loeschregister" ] || abbruch "In $quelle liegt keine Kopie von portal-sichern."
    port="${PORTAL_PORT:-$(freier_port)}" || abbruch "Kein freier Port zwischen 8080 und 8099. Bitte PORTAL_PORT setzen."
    for name in Anwendung "Öffentlicher Schlüssel" Löschregister; do
        [ -n "$(schluesselzeile "$name")" ] || abbruch "In $schluessel fehlt die Zeile «$name»."
    done
    (
        umask 077
        cat > .env <<ENV
PORTAL_PORT=$port
PORTAL_DB_PASSWORD=$(zufall)
PORTAL_DEMO=false
SESSION_SECURE_COOKIE=false
MAIL_MAILER=log
APP_KEY=$(schluesselzeile Anwendung)
EDUKSX_BACKUP_PUBLIC_KEY=$(schluesselzeile "Öffentlicher Schlüssel")
EDUKSX_ERASURE_KEY=$(schluesselzeile Löschregister)
ENV
    )
    schutz_pruefen
    bauen
    meldung "Kopien übernehmen"
    # Vor dem ersten Start: sonst begänne ein neues Löschregister, und die Sicherung wäre älter als dieses
    PORTAL_IMAGE="$NAME:local" dc create app
    (cd "$quelle" && kopieren . "$NAME:$ABLAGE/sicherungen" && kopieren loeschregister/. "$NAME:$ABLAGE/loeschregister")
    starten "$NAME:local" || abbruch "Der Container startet nicht. Meldungen: docker logs $NAME"
    docker exec "$NAME" sh -c "rm -rf $ABLAGE/sicherungen/loeschregister"
    meldung "Zurückspielen ($id)"
    wiederherstellen "$id" --umzug || abbruch "Zurückspielen fehlgeschlagen. Den Migrationsstand prüfen: Der Klon muss auf dem Stand sein, mit dem die Sicherung entstand."
    adresse="http://localhost:$port"
    meldung "Fertig: Das Portal läuft mit den Daten der Sicherung"
    printf 'Adresse: %s\nAdresse der Schule (PORTAL_URL) und E-Mail-Versand in docker/.env wieder eintragen.\n' "$adresse"
}

sichern_main() {
    local aufgabe=sichern id="" ziel="${PORTAL_SICHERUNG_ORDNER:-}" quelle="" antwort start="$PWD" schluessel="wiederherstellung.txt"
    while [ $# -gt 0 ]; do
        case "$1" in
            --nach) ziel="${2:?--nach braucht einen Ordner}"; shift 2 ;;
            --schluessel) schluessel="$(cd "$(dirname "${2:?--schluessel braucht eine Datei}")" && pwd)/$(basename "$2")"; shift 2 ;;
            --liste) aufgabe=liste; shift ;;
            --pruefen | --zurueckspielen)
                aufgabe="${1#--}"; shift
                case "${1:-}" in '' | --*) ;; *) id="$1"; shift ;; esac
                ;;
            --neuer-rechner) aufgabe=neuer-rechner; quelle="$(cd "${2:?--neuer-rechner braucht den Ordner mit den Kopien}" && pwd)" || abbruch "Den Ordner $2 gibt es nicht."; shift 2 ;;
            -h | --help | --hilfe) echo "Aufruf: portal-sichern.sh [--nach <ordner>] [--liste | --pruefen [Kennung] | --zurueckspielen [Kennung] | --neuer-rechner <ordner>] [--schluessel <datei>]"; return 0 ;;
            *) abbruch "Unbekannte Angabe: $1 (--hilfe zeigt alle)" ;;
        esac
    done
    [[ "$id" =~ ^[A-Za-z0-9-]*$ ]] || abbruch "«$id» ist keine Kennung einer Sicherung."
    # Angaben gelten ab dem Ort des Aufrufs, nicht ab docker/
    case "$ziel" in '' | /* | ?:*) ;; *) ziel="$start/$ziel" ;; esac
    docker info > /dev/null 2>&1 || abbruch "Docker läuft nicht. Bitte Docker starten."
    cd "$(dirname "${BASH_SOURCE[0]}")/../docker"

    case "$aufgabe" in
        sichern) sichern "${ziel:-sicherungen}" ;;
        neuer-rechner) neuer_rechner "$quelle" ;;
        liste) laeuft; artisan eduksx:sicherungen ;;
        *)
            laeuft
            schluessel_da
            id="${id:-$(docker exec "$NAME" sh -c "cd $ABLAGE/sicherungen && $NEUSTE" | tr -d '\r')}"
            [ -n "$id" ] || abbruch "Es gibt noch keine Sicherung."
            if [ "$aufgabe" = pruefen ]; then
                wiederherstellen "$id" --probelauf
                return
            fi
            wiederherstellen "$id" --probelauf || abbruch "Diese Sicherung lässt sich nicht zurückspielen, nichts ist geändert."
            printf '\nAlles, was seit dieser Sicherung (%s) dazukam, verschwindet. Der heutige Stand wird vorher gesichert.\nSeither gesperrte Konten und entzogene Beziehungen bleiben es.\n' "$id"
            read -r -p "Jetzt zurückspielen? (ja/nein) " antwort || antwort=nein
            [ "$antwort" = ja ] || abbruch "Nicht zurückgespielt."
            wiederherstellen "$id"
            echo "Alle Personen melden sich neu an."
            ;;
    esac
}

if [ "${BASH_SOURCE[0]:-$0}" = "$0" ]; then sichern_main "$@"; exit; fi
