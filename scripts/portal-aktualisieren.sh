#!/usr/bin/env bash
# EduKSX-Portal im eigenen Docker einrichten und aktualisieren: Pull Request mergen, Stand holen, Image bauen,
# Container «eduksx-portal» ersetzen. Die Daten liegen in Docker-Volumes und bleiben bei jedem Lauf erhalten.
#
#   bash portal-aktualisieren.sh                 Stand von main; offene Pull Requests stehen vorher zur Auswahl
#   bash … --merge <PR>                          diesen Pull Request zeigen, nach Bestätigung mergen, dann main bauen
#   bash … --zweig <name>                        einen Zweig ausprobieren, ohne zu mergen
#   bash … --demo                                erfundene Schule mit Beispielkonten in eine leere Datenbank füllen
#   bash … --ordner <pfad>                       Ordner des Repositorys (sonst dieses, oder neu ./EduKSX-Portal)
#   bash … --hier                                den Ordner bauen, wie er ist, ohne Git (Entwicklung, CI)
#
# Windows: portal-aktualisieren.cmd doppelklicken (nutzt Git Bash). Mergen braucht GitHub CLI: https://cli.github.com
# Einstellungen stehen in docker/.env, der erste Zugang in docker/einmalpasswort.txt (beide nie im Repository).
# Vor jedem Ersetzen entsteht eine verschlüsselte Sicherung; prüfen, kopieren und zurückspielen: portal-sichern.sh
# Adresse des ersten Kontos: PORTAL_ADMIN_EMAIL=… vor den Aufruf setzen (sonst admin@portal.local).
set -euo pipefail

REPO="MarkusKeller8200/EduKSX-Portal"
NAME="eduksx-portal"

meldung() { printf '\n==> %s\n' "$*"; }
abbruch() { printf '\nAbbruch: %s\n' "$*" >&2; exit 1; }

dc() { docker compose -p "$NAME" -f compose.yaml "$@"; }

# Antwortet auf dem eigenen Rechner schon etwas an diesem Port?
port_belegt() { (exec 3<> "/dev/tcp/127.0.0.1/$1") 2> /dev/null; }

freier_port() {
    local port
    local vergeben
    # Auch Ports von Containern meiden, die gerade nicht laufen oder neu starten
    vergeben=" $(docker ps -aq | xargs -r docker inspect -f '{{range .HostConfig.PortBindings}}{{range .}}{{.HostPort}} {{end}}{{end}}' 2> /dev/null | tr '\n' ' ') "
    for port in $(seq 8080 8099); do
        [[ "$vergeben" == *" $port "* ]] || port_belegt "$port" || { echo "$port"; return 0; }
    done
    return 1
}

zufall() { LC_ALL=C tr -dc 'A-Za-z0-9' < /dev/urandom | head -c 40 || true; }

env_wert() { sed -n "s/^$1=//p" .env | tail -n 1 | tr -d '\r'; }

gh_bereit() { command -v gh > /dev/null && gh auth status > /dev/null 2>&1; }

# Ohne Angabe: offene Pull Requests zeigen und fragen. Enter heisst: nichts mergen
pr_waehlen() {
    local liste
    [ -t 0 ] && gh_bereit || return 0
    liste="$(gh pr list --repo "$REPO" --state open --json number,title,isDraft \
        --template '{{range .}}  {{.number}}  {{.title}}{{if .isDraft}} (Entwurf){{end}}{{"\n"}}{{end}}' 2> /dev/null || true)"
    [ -n "$liste" ] || return 0
    printf '\nOffene Pull Requests:\n%s\n' "$liste"
    read -r -p "Nummer mergen, oder Enter für den Stand von main: " merge
}

# Mergen nur nach ausdrücklicher Bestätigung und nur mit den Regeln von GitHub (Pflichtprüfung, Freigabe)
pr_mergen() {
    local nr="$1" antwort stand kopf
    [[ "$nr" =~ ^[0-9]+$ ]] || abbruch "«$nr» ist keine Nummer eines Pull Requests."
    gh_bereit || abbruch "Zum Mergen braucht es GitHub CLI, angemeldet mit «gh auth login» (https://cli.github.com). Oder auf https://github.com/$REPO/pull/$nr mergen und danach dieses Skript ohne --merge starten."
    stand="$(gh pr view "$nr" --repo "$REPO" --json state --jq .state)" || abbruch "Pull Request $nr gibt es nicht."
    if [ "$stand" = "MERGED" ]; then
        meldung "Pull Request $nr ist schon gemergt"
        return
    fi
    [ "$stand" = "OPEN" ] || abbruch "Pull Request $nr ist geschlossen."
    meldung "Pull Request $nr"
    gh pr view "$nr" --repo "$REPO" --json title,author,baseRefName,headRefName,isDraft,additions,deletions,url --template \
        '{{.title}}
  von {{.author.login}}, {{.headRefName}} nach {{.baseRefName}}, +{{.additions}} -{{.deletions}}{{if .isDraft}}, Entwurf{{end}}
  {{.url}}
'
    gh pr checks "$nr" --repo "$REPO" || echo "  Achtung: Nicht alle Prüfungen sind grün."
    kopf="$(gh pr view "$nr" --repo "$REPO" --json headRefOid --jq .headRefOid)"
    [ -t 0 ] || abbruch "Das Mergen braucht eine Bestätigung im Terminal."
    read -r -p "Diesen Pull Request jetzt nach main mergen? (ja/nein) " antwort
    [ "$antwort" = "ja" ] || abbruch "Nicht gemergt."
    if [ "$(gh pr view "$nr" --repo "$REPO" --json isDraft --jq .isDraft)" = "true" ]; then
        gh pr ready "$nr" --repo "$REPO"
    fi
    # nur genau den gezeigten Stand mergen
    gh pr merge "$nr" --repo "$REPO" --squash --match-head-commit "$kopf" \
        || abbruch "GitHub hat das Mergen abgelehnt. Grund und nächster Schritt stehen auf https://github.com/$REPO/pull/$nr"
}

# Repository klonen oder auf den neusten Stand des Zweigs bringen, ohne eigene Änderungen zu überschreiben
repo_holen() {
    if [ ! -e "$ordner" ]; then
        meldung "Repository klonen nach $ordner"
        git clone --branch "$zweig" "https://github.com/$REPO.git" "$ordner"
        cd "$ordner"
        return
    fi
    cd "$ordner"
    [ -e .git ] && [ -f docker/compose.yaml ] || abbruch "$ordner ist kein Klon von EduKSX-Portal. Mit --ordner einen anderen Ort angeben."
    [ -z "$(git status --porcelain --untracked-files=no)" ] \
        || abbruch "In $ordner gibt es nicht eingecheckte Änderungen. Zuerst einchecken oder verwerfen («git status»)."
    meldung "Stand holen ($zweig)"
    git fetch origin "+refs/heads/$zweig:refs/remotes/origin/$zweig" || abbruch "Zweig $zweig lässt sich nicht holen."
    if git show-ref --verify --quiet "refs/heads/$zweig"; then
        git checkout --quiet "$zweig"
        git merge --ff-only "origin/$zweig" \
            || abbruch "Der lokale Zweig $zweig weicht von GitHub ab. Bitte von Hand zusammenführen."
    else
        git checkout --quiet -b "$zweig" --track "origin/$zweig"
    fi
}

# Einstellungen für den ersten Start. Die Verbindung ist http auf dem eigenen Rechner, darum das Cookie ohne «Secure»
env_anlegen() {
    local port
    if [ ! -e .env ]; then
        # Ohne .env, aber mit Daten: ein neues Passwort passte nicht zur bestehenden Datenbank
        if docker volume inspect "${NAME}_portal-datenbank" > /dev/null 2>&1; then
            abbruch "docker/.env fehlt, die Datenbank gibt es aber schon. Bitte die alte Datei zurückholen. Sie enthält das Passwort der Datenbank."
        fi
        port="${PORTAL_PORT:-$(freier_port)}" || abbruch "Kein freier Port zwischen 8080 und 8099. Bitte PORTAL_PORT setzen."
        meldung "docker/.env für den ersten Start anlegen"
        (
            umask 077
            cat > .env <<ENV
PORTAL_PORT=$port
PORTAL_DB_PASSWORD=$(zufall)
PORTAL_DEMO=$demo
SESSION_SECURE_COOKIE=false
MAIL_MAILER=log
ENV
        )
    fi
    if [ "$demo" = true ] && [ "$(env_wert PORTAL_DEMO)" != true ]; then
        abbruch "Diese Instanz läuft ohne Demobetrieb. Beispielkonten gehören nicht zu echten Daten. Zum Ausprobieren in docker/.env PORTAL_DEMO=true setzen."
    fi
}

# Vor dem Bauen prüfen, was sonst erst beim Ersetzen scheitert
schutz_pruefen() {
    local container besitzer port
    dc config --quiet || abbruch "docker/.env oder docker/compose.yaml ist ungültig."
    for container in "$NAME" "$NAME-zeitplan" "$NAME-viren" "$NAME-db"; do
        docker container inspect "$container" > /dev/null 2>&1 || continue
        besitzer="$(docker container inspect -f '{{index .Config.Labels "com.docker.compose.project"}}' "$container")"
        [ "$besitzer" = "$NAME" ] \
            || abbruch "Ein anderer Container heisst schon «$container». Bitte zuerst prüfen und umbenennen («docker rename $container $container-alt»)."
    done
    port="$(env_wert PORTAL_PORT)"
    port="${port:-8080}"
    if [ "$(dc port app 80 2> /dev/null | sed 's/.*://')" != "$port" ] && port_belegt "$port"; then
        abbruch "Port $port ist schon belegt. In docker/.env einen anderen eintragen, z. B. PORTAL_PORT=$(freier_port)."
    fi
}

# Laufendes Image als «vorher» merken, damit ein misslungener Stand zurück kann
vorher_merken() {
    local container
    veraltet="$(docker image inspect -f '{{.Id}}' "$NAME:vorher" 2> /dev/null || true)"
    container="$(dc ps -aq app | head -n 1)"
    [ -n "$container" ] || return 0
    if docker tag "$(docker container inspect -f '{{.Image}}' "$container")" "$NAME:vorher" 2> /dev/null; then
        vorher="$NAME:vorher"
    fi
}

bauen() {
    meldung "Image bauen (beim ersten Mal einige Minuten)"
    docker build --pull -t "$NAME:local" \
        --build-arg PORTAL_BUILD="$(git rev-parse HEAD 2> /dev/null || true)" \
        --build-arg PORTAL_BUILD_DATE="$(date -u +%Y-%m-%dT%H:%M:%SZ)" \
        ..
}

# Schlüssel der Sicherung einmal erzeugen. Auf dem Server steht nur der öffentliche; zurückspielen lässt sich eine
# Sicherung nur mit docker/wiederherstellung.txt
schluessel_ergaenzen() {
    local datei="wiederherstellung.txt" oeffentlich paar register
    [ -z "$(env_wert EDUKSX_BACKUP_PUBLIC_KEY)" ] || return 0
    [ ! -e "$datei" ] || abbruch "docker/$datei gibt es, der Schlüssel fehlt aber in docker/.env. Bitte die alte .env zurückholen oder $datei sicher ablegen und hier entfernen."
    # shellcheck disable=SC2016 # Variablen von PHP
    read -r oeffentlich paar register < <(docker run --rm --network none --entrypoint php "$NAME:local" -r \
        '$p = sodium_crypto_box_keypair(); echo base64_encode(sodium_crypto_box_publickey($p)), " ", base64_encode($p), " ", base64_encode(random_bytes(32)), "\n";') \
        || abbruch "Die Schlüssel der Sicherung liessen sich nicht erzeugen."
    [ -n "$register" ] || abbruch "Die Schlüssel der Sicherung liessen sich nicht erzeugen."
    (umask 077 && cat > "$datei" <<TEXT
EduKSX-Portal, Schlüssel zum Zurückspielen einer Sicherung

Diese Datei getrennt vom Rechner aufbewahren (Passwort-Manager, Tresor) und danach hier löschen. Wer sie und eine
Sicherung hat, kann alle Daten lesen. Ohne sie ist jede Sicherung wertlos.

Schlüsselpaar: $paar
Öffentlicher Schlüssel: $oeffentlich
Löschregister: $register
TEXT
    )
    # Eine letzte Zeile ohne Umbruch nicht verlängern
    [ -z "$(tail -c 1 .env)" ] || echo >> .env
    printf 'EDUKSX_BACKUP_PUBLIC_KEY=%s\nEDUKSX_ERASURE_KEY=%s\n' "$oeffentlich" "$register" >> .env
}

# Den Schlüssel der verschlüsselten Felder erzeugt erst der erste Start
wiederherstellung_ergaenzen() {
    local datei="wiederherstellung.txt" schluessel
    [ -f "$datei" ] || return 0
    if ! grep -q '^Anwendung: ' "$datei"; then
        schluessel="$(env_wert APP_KEY)"
        [ -n "$schluessel" ] || schluessel="$(docker exec "$NAME" sh -c 'cat storage/app/.app_key')"
        printf 'Anwendung: %s\n' "$schluessel" >> "$datei"
    fi
    printf 'Schlüssel zum Zurückspielen: %s/%s (sicher ablegen, danach hier löschen)\n' "$PWD" "$datei"
}

# Stand vor dem Ersetzen sichern; ältere Versionen kennen den Befehl noch nicht
vorher_sichern() {
    [ -n "$(dc ps -q --status running app 2> /dev/null)" ] || return 0
    meldung "Sicherung vor dem Ersetzen"
    artisan portal:sicherung --ausloeser=pre_update 2> >(grep -v '^{"message"' >&2 || true) || echo "  Achtung: Ohne Sicherung. Der bisherige Stand kann noch keine anlegen, oder es ist etwas schiefgelaufen (Meldung oben)."
}

starten() { PORTAL_IMAGE="$1" dc up -d --remove-orphans --wait --wait-timeout 240; }

# Zugang für die erste Anmeldung in docker/einmalpasswort.txt; ist er benutzt, verschwindet die Datei wieder
einmalpasswort_datei() {
    local datei="einmalpasswort.txt" adresse="$1" email="${PORTAL_ADMIN_EMAIL:-admin@portal.local}" antwort neu=""
    if [ "$(env_wert PORTAL_DEMO)" = true ]; then
        antwort="$(artisan portal:demo --zugaenge | tr -d '\r')"
        (umask 077 && printf 'EduKSX-Portal, Demobetrieb mit erfundenen Daten\n\nAdresse: %s/anmelden\n%s\n' "$adresse" "$antwort" > "$datei")
    else
        [ -f "$datei" ] || neu="--neu"
        antwort="$(artisan portal:einmalpasswort --email="$email" ${neu:+"$neu"} | tr -d '\r')" || abbruch "Das Einmalpasswort liess sich nicht anlegen: $antwort"
        case "$antwort" in
            keines*) rm -f "$datei"; return 0 ;;
            offen*) ;;
            neu*)
                (umask 077 && {
                    printf 'EduKSX-Portal, erste Anmeldung der Administration\n\nAdresse: %s/anmelden\n' "$adresse"
                    sed -n '2s/^/E-Mail: /p; 3s/^/Einmalpasswort: /p; 4s/^/Gültig bis: /p' <<< "$antwort"
                    printf '\nNach der Anmeldung ein eigenes Passwort setzen. Danach gilt dieses nicht mehr, und die Datei kann weg.\n'
                } > "$datei")
                ;;
            *) abbruch "Unerwartete Antwort beim Einmalpasswort: $antwort" ;;
        esac
    fi
    printf 'Zugang: %s/%s\n' "$PWD" "$datei"
}

artisan() { docker exec -u www-data "$NAME" php artisan "$@"; }

main() {
    local zweig="" ordner="" merge="" demo=false hier=false quelle="${BASH_SOURCE[0]:-}" vorher="" veraltet="" stand adresse
    while [ $# -gt 0 ]; do
        case "$1" in
            --merge) merge="${2:?--merge braucht die Nummer eines Pull Requests}"; shift 2 ;;
            --zweig) zweig="${2:?--zweig braucht einen Namen}"; shift 2 ;;
            --ordner) ordner="${2:?--ordner braucht einen Pfad}"; shift 2 ;;
            --demo) demo=true; shift ;;
            --hier) hier=true; shift ;;
            -h | --help | --hilfe) echo "Aufruf: portal-aktualisieren.sh [--merge <PR> | --zweig <name>] [--demo] [--ordner <pfad>] [--hier]"; return 0 ;;
            *) abbruch "Unbekannte Angabe: $1 (erlaubt: --merge, --zweig, --demo, --ordner, --hier)" ;;
        esac
    done
    [ -z "$merge" ] || [ -z "$zweig" ] || abbruch "--merge baut danach main und geht nicht zusammen mit --zweig."

    command -v git > /dev/null || abbruch "Git fehlt."
    command -v docker > /dev/null || abbruch "Docker fehlt."
    docker info > /dev/null 2>&1 || abbruch "Docker läuft nicht. Bitte Docker starten."
    docker compose version > /dev/null 2>&1 || abbruch "Docker Compose fehlt."

    if [ -z "$ordner" ]; then
        ordner="$PWD/EduKSX-Portal"
        if [ -n "$quelle" ] && [ -f "$(dirname "$quelle")/../docker/compose.yaml" ]; then
            ordner="$(cd "$(dirname "$quelle")/.." && pwd)"
        fi
    fi

    if [ "$hier" = true ]; then
        cd "$ordner"
    else
        [ -n "$merge$zweig" ] || pr_waehlen
        [ -z "$merge" ] || pr_mergen "$merge"
        zweig="${zweig:-main}"
        repo_holen
        [ -f docker/compose.yaml ] || abbruch "Der Zweig $zweig enthält noch kein Docker. Zuerst den Pull Request mergen (--merge) oder seinen Zweig angeben (--zweig)."
    fi
    stand="$(git rev-parse --short HEAD 2> /dev/null || echo unbekannt)"

    cd docker
    env_anlegen
    schutz_pruefen
    vorher_merken

    bauen
    schluessel_ergaenzen
    vorher_sichern

    meldung "Container ersetzen"
    if ! starten "$NAME:local"; then
        dc logs --tail=60 app >&2 || true
        [ -n "$vorher" ] || abbruch "Der Container startet nicht. Meldungen stehen oben."
        meldung "Zurück auf das vorherige Image"
        starten "$vorher" || abbruch "Auch das vorherige Image startet nicht. Meldungen: docker logs $NAME"
        abbruch "Der neue Stand startet nicht, der vorherige läuft wieder (die Datenbank wird nicht zurückgesetzt). Meldungen stehen oben."
    fi

    # Image vom vorletzten Mal entfernen, aber nur, wenn es keinen Namen mehr trägt
    if [ -n "$veraltet" ] && [ "$(docker image inspect -f '{{len .RepoTags}}' "$veraltet" 2> /dev/null)" = "0" ]; then
        docker image rm "$veraltet" > /dev/null 2>&1 || true
    fi

    # Auch in einer laufenden Demo: Eine neue Version kann weitere Beispielkonten kennen
    if [ "$demo" = true ] || [ "$(env_wert PORTAL_DEMO)" = true ]; then
        meldung "Demodaten"
        artisan portal:demo
    fi

    meldung "Fertig: Stand $stand läuft"
    dc ps --format 'table {{.Name}}\t{{.Status}}'
    adresse="http://localhost:$(dc port app 80 | sed 's/.*://')"
    printf '\nAdresse: %s\n' "$adresse"
    einmalpasswort_datei "$adresse"
    wiederherstellung_ergaenzen
}

# portal-sichern.sh liest nur die Funktionen. In einer Zeile mit exit: Das Skript aktualisiert beim Holen auch sich selbst und darf danach nicht weiterlesen
if [ "${BASH_SOURCE[0]:-$0}" = "$0" ]; then main "$@"; exit; fi
