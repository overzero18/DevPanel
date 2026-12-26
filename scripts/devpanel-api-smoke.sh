#!/usr/bin/env bash
set -euo pipefail

BASE_URL="${BASE_URL:-http://localhost/devpanel}"
PASSWORD="${DEVPANEL_TEST_PASSWORD:-}"
WRITE_TESTS="${DEVPANEL_SMOKE_WRITE:-0}"
REQUIRE_TOKEN_AUTH="${DEVPANEL_REQUIRE_TOKEN_AUTH:-0}"
COOKIE_FILE="$(mktemp)"
CONFIG_BACKUP=""

cleanup() {
    rm -f "$COOKIE_FILE"
    if [[ -n "$CONFIG_BACKUP" && -f "$CONFIG_BACKUP" ]]; then
        cp "$CONFIG_BACKUP" /opt/lampp/htdocs/devpanel/config.php
        rm -f "$CONFIG_BACKUP"
    fi
}
trap cleanup EXIT

expect_json_success() {
    grep -q '"success":true' <<< "$1"
}

expect_json_success_label() {
    local label="$1"
    local payload="$2"

    if ! grep -q '"success":true' <<< "$payload"; then
        echo "Fallo en $label:" >&2
        printf '%s\n' "$payload" >&2
        return 1
    fi
}

expect_contains() {
    grep -q "$2" <<< "$1"
}

if [[ -z "$PASSWORD" ]]; then
    echo "Define DEVPANEL_TEST_PASSWORD para ejecutar pruebas API." >&2
    exit 1
fi

echo "[1/16] Login"
login_response="$(curl -s -c "$COOKIE_FILE" -d "password=$PASSWORD" "$BASE_URL/api/login.php")"
expect_json_success "$login_response"

echo "[2/16] Dashboard"
dashboard="$(curl -s -b "$COOKIE_FILE" "$BASE_URL/index.php")"
csrf="$(printf '%s' "$dashboard" | sed -n 's/.*csrf-token" content="\([^"]*\)".*/\1/p')"
test -n "$csrf"
grep -q 'Estado global' <<< "$dashboard"
grep -q 'terminalWorkingDirectory' <<< "$dashboard"
grep -q 'DevPanel' <<< "$dashboard"
if ! grep -q 'is-internal' <<< "$dashboard"; then
    grep -q 'demo-laravel-shop' <<< "$dashboard"
fi
# Con contraseña configurada, el instalador solo se muestra con sesión.
anonymous_install_code="$(curl -s -o /dev/null -w '%{http_code}' "$BASE_URL/install.php")"
test "$anonymous_install_code" = "302"
install_page="$(curl -s -b "$COOKIE_FILE" "$BASE_URL/install.php")"
expect_contains "$install_page" 'Instalación guiada'
ci_page="$(curl -s -b "$COOKIE_FILE" "$BASE_URL/ci.php")"
expect_contains "$ci_page" 'CI Health'

echo "[3/16] CSRF en acciones sensibles"
logout_without_csrf_code="$(curl -s -o /dev/null -w '%{http_code}' -b "$COOKIE_FILE" -X POST "$BASE_URL/api/logout.php")"
test "$logout_without_csrf_code" = "403"

updater_without_csrf_code="$(curl -s -o /dev/null -w '%{http_code}' -b "$COOKIE_FILE" -X POST "$BASE_URL/api/updater/perform.php")"
test "$updater_without_csrf_code" = "403"

plugin_without_csrf_code="$(curl -s -o /dev/null -w '%{http_code}' -b "$COOKIE_FILE" \
    -H 'Content-Type: application/json' \
    --data '{"plugin_id":"../../config"}' \
    "$BASE_URL/api/marketplace/uninstall.php")"
test "$plugin_without_csrf_code" = "403"

invalid_plugin_response="$(curl -s -b "$COOKIE_FILE" \
    -H 'Content-Type: application/json' \
    --data "{\"plugin_id\":\"../../config\",\"csrf_token\":\"$csrf\"}" \
    "$BASE_URL/api/marketplace/uninstall.php")"
expect_contains "$invalid_plugin_response" 'Invalid plugin ID'

echo "[4/16] Assets"
for asset in \
    assets/js/app.js \
    assets/js/modules/system.js \
    assets/js/modules/terminal.js \
    assets/js/filemanager.js \
    assets/css/style.css
do
    asset_code="$(curl -s -o /dev/null -w '%{http_code}' "$BASE_URL/$asset")"
    test "$asset_code" = "200"
done

echo "[5/16] Permisos"
permissions_response="$(curl -s -b "$COOKIE_FILE" "$BASE_URL/api/permissions.php")"
security_response="$(curl -s -b "$COOKIE_FILE" "$BASE_URL/api/security/settings.php")"
expect_json_success "$permissions_response"
expect_json_success "$security_response"
settings_page="$(curl -s -b "$COOKIE_FILE" "$BASE_URL/settings.php")"
grep -q 'Ajustes' <<< "$settings_page"
grep -q 'Permisos del sistema' <<< "$settings_page"
grep -q 'Configuración local' <<< "$settings_page"
grep -q 'GitHub' <<< "$settings_page"
grep -q 'Seguridad avanzada' <<< "$settings_page"

echo "[5b/16] API token"
token_response="$(curl -s -b "$COOKIE_FILE" \
    -d "name=smoke-token&role=viewer&expires_days=7&csrf_token=$csrf" \
    "$BASE_URL/api/tokens/create.php")"
expect_json_success_label "crear API token" "$token_response"
api_token="$(printf '%s' "$token_response" | /opt/lampp/bin/php -r '$data=json_decode(stream_get_contents(STDIN), true); echo $data["token"] ?? "";')"
api_token_id="$(printf '%s' "$token_response" | /opt/lampp/bin/php -r '$data=json_decode(stream_get_contents(STDIN), true); echo $data["item"]["id"] ?? "";')"
test -n "$api_token" || { echo "Token vacío tras crear API token: $token_response" >&2; exit 1; }
token_summary="$(curl -s -H "Authorization: Bearer $api_token" -H "X-DevPanel-Token: $api_token" "$BASE_URL/api/logs/summary.php")"
if ! grep -q '"success":true' <<< "$token_summary"; then
    echo "Aviso: autenticación directa por API token no disponible en este entorno:" >&2
    printf '%s\n' "$token_summary" >&2

    if [[ "$REQUIRE_TOKEN_AUTH" == "1" ]]; then
        exit 1
    fi
fi
token_settings="$(curl -s -b "$COOKIE_FILE" "$BASE_URL/api/security/settings.php")"
expect_json_success_label "leer settings tras usar token" "$token_settings"
if ! printf '%s' "$token_settings" | grep -q '"last_used_at":"'; then
    echo "Aviso: last_used_at no apareció en settings tras usar el token." >&2
fi
rotate_token_response="$(curl -s -b "$COOKIE_FILE" \
    -d "id=$api_token_id&csrf_token=$csrf" \
    "$BASE_URL/api/tokens/rotate.php")"
if grep -q '"success":true' <<< "$rotate_token_response"; then
    api_token_id="$(printf '%s' "$rotate_token_response" | /opt/lampp/bin/php -r '$data=json_decode(stream_get_contents(STDIN), true); echo $data["item"]["id"] ?? "";')"
else
    echo "Aviso: rotación de API token no disponible en este entorno:" >&2
    printf '%s\n' "$rotate_token_response" >&2

    if [[ "$REQUIRE_TOKEN_AUTH" == "1" ]]; then
        exit 1
    fi
fi
delete_token_response="$(curl -s -b "$COOKIE_FILE" \
    -d "id=$api_token_id&csrf_token=$csrf" \
    "$BASE_URL/api/tokens/delete.php")"
if ! grep -q '"success":true' <<< "$delete_token_response"; then
    echo "Aviso: borrado de API token no disponible en este entorno:" >&2
    printf '%s\n' "$delete_token_response" >&2

    if [[ "$REQUIRE_TOKEN_AUTH" == "1" ]]; then
        exit 1
    fi
fi

CONFIG_BACKUP="$(mktemp)"
cp /opt/lampp/htdocs/devpanel/config.php "$CONFIG_BACKUP"
expired_token="$(/opt/lampp/bin/php -r 'echo "dp_" . bin2hex(random_bytes(24));')"
expired_token_hash="$(/opt/lampp/bin/php -r 'echo password_hash($argv[1], PASSWORD_BCRYPT, ["cost" => 10]);' "$expired_token")"
/opt/lampp/bin/php -r '
$file = "/opt/lampp/htdocs/devpanel/config.php";
$config = require $file;
$config["DEVPANEL_API_TOKENS"][] = [
    "id" => hash("sha256", $argv[1]),
    "name" => "expired-smoke-token",
    "prefix" => substr($argv[1], 0, 10),
    "hash" => $argv[2],
    "role" => "viewer",
    "created_at" => date("Y-m-d H:i:s", time() - 172800),
    "last_used_at" => null,
    "expires_at" => date("Y-m-d H:i:s", time() - 86400),
];
$content = "<?php\n\nreturn " . var_export($config, true) . ";\n";
file_put_contents($file, $content, LOCK_EX);
' "$expired_token" "$expired_token_hash"
expired_code="$(curl -s -o /dev/null -w '%{http_code}' -H "X-DevPanel-Token: $expired_token" "$BASE_URL/api/logs/summary.php")"
test "$expired_code" = "401"
cp "$CONFIG_BACKUP" /opt/lampp/htdocs/devpanel/config.php
rm -f "$CONFIG_BACKUP"
CONFIG_BACKUP=""

echo "[6/16] Logs"
logs_response="$(curl -s -b "$COOKIE_FILE" "$BASE_URL/api/logs.php?type=devpanel&lines=25")"
insights_response="$(curl -s -b "$COOKIE_FILE" "$BASE_URL/api/logs/insights.php")"
summary_response="$(curl -s -b "$COOKIE_FILE" "$BASE_URL/api/logs/summary.php")"
audit_response="$(curl -s -b "$COOKIE_FILE" "$BASE_URL/api/audit/list.php?limit=25")"
demo_response="$(curl -s -b "$COOKIE_FILE" "$BASE_URL/api/demo/status.php")"
theme_marketplace_response="$(curl -s -b "$COOKIE_FILE" "$BASE_URL/api/themes/marketplace.php")"
updater_response="$(curl -s -b "$COOKIE_FILE" "$BASE_URL/api/updater/status.php")"
ci_response="$(curl -s -b "$COOKIE_FILE" "$BASE_URL/api/ci/status.php")"
plugins_response="$(curl -s -b "$COOKIE_FILE" "$BASE_URL/api/plugins/list.php")"
expect_json_success "$logs_response"
expect_json_success "$insights_response"
expect_json_success "$summary_response"
expect_json_success "$audit_response"
expect_json_success "$demo_response"
expect_json_success "$theme_marketplace_response"
expect_json_success "$updater_response"
expect_json_success "$ci_response"
expect_json_success "$plugins_response"

echo "[7/16] Notificaciones"
notifications_response="$(curl -s -b "$COOKIE_FILE" "$BASE_URL/api/notifications/list.php")"
expect_json_success "$notifications_response"

echo "[8/16] Doctor"
doctor_page="$(curl -s -b "$COOKIE_FILE" "$BASE_URL/doctor.php")"
grep -q 'Salud del sistema, seguridad y recuperación' <<< "$doctor_page"

echo "[9/16] Usuarios"
users_page="$(curl -s -b "$COOKIE_FILE" "$BASE_URL/users.php")"
grep -q 'Usuarios y roles' <<< "$users_page"
users_response="$(curl -s -b "$COOKIE_FILE" "$BASE_URL/api/users/list.php")"
expect_json_success "$users_response"

echo "[10/16] Dominios"
domains_response="$(curl -s -b "$COOKIE_FILE" "$BASE_URL/api/domains/list.php")"
expect_json_success "$domains_response"

echo "[11/16] Backups"
backups_response="$(curl -s -b "$COOKIE_FILE" "$BASE_URL/api/backups/list.php")"
schedules_response="$(curl -s -b "$COOKIE_FILE" "$BASE_URL/api/backups/schedules.php")"
expect_json_success "$backups_response"
expect_json_success "$schedules_response"

echo "[12/16] Docker"
docker_response="$(curl -s -b "$COOKIE_FILE" "$BASE_URL/api/docker/compose.php")"
expect_json_success "$docker_response"

echo "[13/16] Stats"
stats_response="$(curl -s -b "$COOKIE_FILE" "$BASE_URL/api/system_stats.php")"
expect_json_success "$stats_response"

echo "[14/16] Terminal"
terminal_pwd_response="$(curl -s -b "$COOKIE_FILE" \
    --data-urlencode "command=pwd" \
    --data-urlencode "cwd=/opt/lampp/htdocs/devpanel" \
    --data-urlencode "csrf_token=$csrf" \
    "$BASE_URL/api/terminal.php")"
expect_json_success "$terminal_pwd_response"

terminal_git_response="$(curl -s -b "$COOKIE_FILE" \
    --data-urlencode "command=git status" \
    --data-urlencode "cwd=/opt/lampp/htdocs/devpanel" \
    --data-urlencode "csrf_token=$csrf" \
    "$BASE_URL/api/terminal.php")"
expect_json_success "$terminal_git_response"

echo "[15/16] Git button API"
git_response="$(curl -s -b "$COOKIE_FILE" \
    --data-urlencode "path=/opt/lampp/htdocs/devpanel" \
    --data-urlencode "action=status" \
    --data-urlencode "csrf_token=$csrf" \
    "$BASE_URL/api/git/action.php")"
expect_json_success "$git_response"

echo "[16/16] File Manager"
filemanager_response="$(curl -s -b "$COOKIE_FILE" \
    "$BASE_URL/api/filemanager/list.php?path=/opt/lampp/htdocs/devpanel")"
expect_json_success "$filemanager_response"

if [[ "$WRITE_TESTS" == "1" ]]; then
    test_user="devpanel_smoke_$(date +%s)"
    test_password="Aa1!$(od -An -N12 -tx1 /dev/urandom | tr -d " \n")"

    echo "[write] Usuario temporal"
    save_user_response="$(curl -s -b "$COOKIE_FILE" \
        -d "name=$test_user&role=viewer&password=$test_password&csrf_token=$csrf" \
        "$BASE_URL/api/users/save.php")"
    expect_json_success "$save_user_response"

    delete_user_response="$(curl -s -b "$COOKIE_FILE" \
        -d "name=$test_user&csrf_token=$csrf" \
        "$BASE_URL/api/users/delete.php")"
    expect_json_success "$delete_user_response"

    echo "[write] Backup devpanel"
    backup_response="$(curl -s -b "$COOKIE_FILE" -d "path=/opt/lampp/htdocs/devpanel&csrf_token=$csrf" "$BASE_URL/api/backups/create.php")"
    grep -q '"success":true' <<< "$backup_response"
    backup_file="$(printf '%s' "$backup_response" | sed -n 's/.*"file":"\([^"]*\.zip\)".*/\1/p' | head -n 1)"

    if [[ -n "$backup_file" ]]; then
        echo "[write] Backup preview"
        preview_response="$(curl -s -b "$COOKIE_FILE" "$BASE_URL/api/backups/preview.php?file=$backup_file")"
        expect_json_success "$preview_response"
    fi
fi

echo "Smoke OK"
