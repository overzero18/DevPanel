#!/bin/bash
# Prepara DevPanel para la pila del sistema (Apache, PHP y MariaDB de apt).
# Ejecutar como root:  sudo ./scripts/devpanel-install-system-stack.sh
#
# Hace tres cosas, todas idempotentes:
#   1. Instala /usr/local/sbin/devpanel-apply-domain (ayudante validado).
#   2. Instala /etc/sudoers.d/devpanel con permisos mínimos para el usuario web.
#   3. Crea /var/lib/devpanel/backups (privado, solo del usuario web).
#
# Después pon  'STACK' => 'system'  en config.php.
set -euo pipefail

if [[ "$EUID" -ne 0 ]]; then
    echo "Ejecuta este script como root (sudo)." >&2
    exit 1
fi

WEB_USER="${DEVPANEL_WEB_USER:-www-data}"
HERE="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

install -m 755 -o root -g root "$HERE/devpanel-apply-domain.sh" /usr/local/sbin/devpanel-apply-domain

TMP="$(mktemp)"
trap 'rm -f "$TMP"' EXIT
cat > "$TMP" <<SUDOERS
# DevPanel: control de servicios y dominios locales. Nada más.
$WEB_USER ALL=(root) NOPASSWD: /usr/bin/systemctl start apache2, /usr/bin/systemctl stop apache2, /usr/bin/systemctl restart apache2
$WEB_USER ALL=(root) NOPASSWD: /usr/bin/systemctl start mariadb, /usr/bin/systemctl stop mariadb, /usr/bin/systemctl restart mariadb
$WEB_USER ALL=(root) NOPASSWD: /usr/local/sbin/devpanel-apply-domain *
SUDOERS

visudo -cf "$TMP" >/dev/null
install -m 440 -o root -g root "$TMP" /etc/sudoers.d/devpanel

install -d -m 700 -o "$WEB_USER" -g "$WEB_USER" /var/lib/devpanel /var/lib/devpanel/backups

echo "Listo. Pon 'STACK' => 'system' en config.php."
