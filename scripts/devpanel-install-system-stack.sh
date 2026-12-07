#!/bin/bash
# Prepara DevPanel para la pila del sistema (Apache, PHP y MariaDB de apt).
# Ejecutar como root:  sudo ./scripts/devpanel-install-system-stack.sh
#
# Hace dos cosas, ambas idempotentes:
#   1. Instala /usr/local/sbin/devpanel-apply-domain (ayudante validado que
#      ejecutas tú con sudo; el panel no lo llama).
#   2. Crea /var/lib/devpanel/backups (privado, solo del usuario web).
#
# No instala reglas de sudoers: el servicio de Apache de Ubuntu esconde sudo a
# PHP a propósito y DevPanel respeta ese endurecimiento.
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

install -d -m 700 -o "$WEB_USER" -g "$WEB_USER" /var/lib/devpanel /var/lib/devpanel/backups

echo "Listo. Pon 'STACK' => 'system' en config.php."
echo "Aplicar un dominio local:  sudo devpanel-apply-domain <dominio.test> <ruta>"
