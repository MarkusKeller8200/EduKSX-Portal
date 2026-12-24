#!/bin/sh
# Startskript des Containers. Läuft bei jedem Start, auch nach jeder Aktualisierung.
set -e
einrichten=ja
if [ "${1:-}" = "--ohne-einrichten" ]; then
    einrichten=nein
    shift
fi
cd /var/www/html

# storage/ ist ein Volume: Ordner sicherstellen
mkdir -p storage/app/private storage/app/public storage/framework/cache/data \
    storage/framework/sessions storage/framework/views storage/logs /var/lib/portal/sicherungen

# Geheimnisse aus Dateien: NAME_FILE=/pfad setzt NAME auf den Inhalt der Datei. Der Wert erscheint nie in der Ausgabe.
# Nur Namen der Anwendung: SSL_CERT_FILE oder COMPOSE_FILE meinen etwas anderes.
for name in $(env | sed -n -E 's/^((APP|DB|MAIL|PORTAL|EDUKSX)_[A-Z0-9_]*)_FILE=.*/\1/p'); do
    file="$(printenv "${name}_FILE")"
    if [ -r "$file" ]; then
        value="$(cat "$file")"
        export "$name=$value"
    else
        echo "[portal] ${name}_FILE: Datei nicht lesbar, ${name} bleibt ungesetzt." >&2
    fi
done

# APP_KEY aus der Umgebung oder einmalig erzeugen und im Volume speichern
if [ -z "${APP_KEY:-}" ]; then
    if [ ! -s storage/app/.app_key ]; then
        (umask 077 && php -r 'echo "base64:".base64_encode(random_bytes(32));' > storage/app/.app_key)
        echo "[portal] Neuer APP_KEY erzeugt (storage/app/.app_key)."
    fi
    APP_KEY="$(cat storage/app/.app_key)"
    export APP_KEY
fi

# Hinter HTTPS trägt das Cookie der Sitzung immer «Secure»
case "${APP_URL:-}" in
    https://*) export SESSION_SECURE_COOKIE=true ;;
esac

# Warten, bis PostgreSQL Verbindungen annimmt (höchstens 2 Minuten)
i=0
until php -r '
    $dsn = sprintf("pgsql:host=%s;port=%s;dbname=%s", getenv("DB_HOST") ?: "127.0.0.1", getenv("DB_PORT") ?: "5432", getenv("DB_DATABASE") ?: "portal");
    try { new PDO($dsn, getenv("DB_USERNAME") ?: "", getenv("DB_PASSWORD") ?: "", [PDO::ATTR_TIMEOUT => 3]); } catch (Throwable $e) { exit(1); }
' 2> /dev/null; do
    i=$((i + 1))
    [ "$i" -lt 60 ] || { echo "[portal] PostgreSQL nicht erreichbar (${DB_HOST:-127.0.0.1}:${DB_PORT:-5432})." >&2; exit 1; }
    sleep 2
done

# optimize schreibt in den Container und läuft darum in jedem; Migrationen führt nur die Anwendung aus
php artisan optimize --no-ansi
if [ "$einrichten" = ja ]; then
    php artisan migrate --force --no-ansi
    # ohne Demobetrieb dürfen Beispielkonten mit bekanntem Passwort nicht offen bleiben
    php artisan portal:demo --sperren --no-ansi
    # Löschregister: hält fest, was nach einer Rückspielung wieder verschwinden muss; behält einen bestehenden Stichtag
    if [ -n "${EDUKSX_ERASURE_KEY:-}" ]; then
        php artisan eduksx:loeschregister --einrichten --no-ansi
    fi
fi

chown -R www-data:www-data storage bootstrap/cache /var/lib/portal

# Das erste Konto legt scripts/portal-aktualisieren.sh an (portal:einmalpasswort). Von Hand:
#   docker exec -it -u www-data eduksx-portal php artisan portal:konto adresse@schule.example "Vorname Name" --rolle=admin
exec "$@"
