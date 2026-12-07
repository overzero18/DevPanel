#!/bin/bash
# Aplica un dominio local *.test en la pila del sistema (Apache de apt).
#
# Se instala en /usr/local/sbin/devpanel-apply-domain y se permite a www-data
# por sudoers (ver scripts/devpanel-install-system-stack.sh). Como se ejecuta
# como root, NO acepta ficheros ni texto libre de DevPanel: valida el dominio y
# la ruta y genera el VirtualHost con una plantilla fija.
#
# Uso: devpanel-apply-domain <dominio.test> <ruta-del-proyecto>
set -euo pipefail

DOCROOT_BASE="${DEVPANEL_DOCROOT_BASE:-/var/www/html}"
SITES_DIR="${DEVPANEL_SITES_DIR:-/etc/apache2/sites-available}"
HOSTS_FILE="${DEVPANEL_HOSTS_FILE:-/etc/hosts}"

domain="${1:-}"
path="${2:-}"

if [[ ! "$domain" =~ ^[a-z0-9][a-z0-9.-]{1,120}\.test$ ]] || [[ "$domain" == *..* ]]; then
    echo "Dominio no válido" >&2
    exit 2
fi

real="$(realpath -e -- "$path" 2>/dev/null)" || { echo "La ruta no existe" >&2; exit 3; }

case "$real" in
    "$DOCROOT_BASE"/*) ;;
    *) echo "La ruta debe estar dentro de $DOCROOT_BASE" >&2; exit 3 ;;
esac

if [[ ! -d "$real" ]] || [[ "$real" =~ [^A-Za-z0-9._/@+-] ]]; then
    echo "Ruta con caracteres no permitidos" >&2
    exit 3
fi

grep -qxF "127.0.0.1 $domain" "$HOSTS_FILE" || echo "127.0.0.1 $domain" >> "$HOSTS_FILE"

cat > "$SITES_DIR/devpanel-$domain.conf" <<CONF
<VirtualHost *:*>
    ServerName $domain
    DocumentRoot "$real"

    <Directory "$real">
        AllowOverride All
        Require all granted
        Options -Indexes +FollowSymLinks
    </Directory>

    ErrorLog \${APACHE_LOG_DIR}/devpanel-$domain-error.log
    CustomLog \${APACHE_LOG_DIR}/devpanel-$domain-access.log common
</VirtualHost>
CONF
chmod 644 "$SITES_DIR/devpanel-$domain.conf"

if [[ "${DEVPANEL_SKIP_APACHE:-0}" != "1" ]]; then
    a2ensite -q "devpanel-$domain"
    systemctl reload apache2
fi

echo "Dominio $domain aplicado"
