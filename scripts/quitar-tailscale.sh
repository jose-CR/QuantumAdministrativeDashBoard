#!/usr/bin/env bash
#
# Deshace Tailscale y deja el panel servido solo en la red del taller.
#
#     sudo bash scripts/quitar-tailscale.sh
#
# Qué hace:
#   1. Apaga y desinstala Tailscale (y borra su estado).
#   2. Reescribe el vhost del panel sin el nombre de Tailscale: solo quantum.test,
#      192.168.0.50 y acceso limitado a 192.168.0.0/24 + localhost.
#   3. Retira el vhost de imágenes de los intentos anteriores de Funnel.
#   4. Valida y recarga Apache (restaura el respaldo si algo falla).
#
set -euo pipefail

RAIZ="/var/www/AdmindashBoardFilament"
SITIOS="/etc/apache2/sites-available"
ACTIVOS="/etc/apache2/sites-enabled"
SELLO="$(date +%Y%m%d-%H%M)"
BACKUP="/root/apache-backup-${SELLO}"

if [[ $EUID -ne 0 ]]; then
    echo "Corrélo con sudo:  sudo bash scripts/quitar-tailscale.sh" >&2
    exit 1
fi

# --- 1. Tailscale -------------------------------------------------------------------
if command -v tailscale >/dev/null 2>&1; then
    tailscale serve reset >/dev/null 2>&1 || true
    tailscale funnel reset >/dev/null 2>&1 || true
    tailscale down >/dev/null 2>&1 || true
    tailscale logout >/dev/null 2>&1 || true

    systemctl disable --now tailscaled >/dev/null 2>&1 || true
    apt-get -y purge tailscale >/dev/null 2>&1 || true
    rm -rf /var/lib/tailscale /var/cache/tailscale 2>/dev/null || true
    echo "Tailscale desinstalado."
else
    echo "Tailscale ya no estaba instalado."
fi

# --- 2. vhost del panel, solo red del taller ----------------------------------------
mkdir -p "$BACKUP"
cp -a "$SITIOS/admindashboard.conf" "$BACKUP/" 2>/dev/null || true

cat > "$SITIOS/admindashboard.conf" <<APACHE
<VirtualHost *:80>
    ServerAdmin admin@localhost
    ServerName quantum.test
    ServerAlias 192.168.0.50
    DocumentRoot $RAIZ/public

    <Directory $RAIZ/public>
        Options FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    # Solo la red del taller y la propia máquina. Nada de internet.
    <Location />
        Require ip 127.0.0.1 ::1 192.168.0.0/24
    </Location>

    ErrorLog \${APACHE_LOG_DIR}/admindashboard_error.log
    CustomLog \${APACHE_LOG_DIR}/admindashboard_access.log combined
</VirtualHost>
APACHE

# --- 3. retirar el vhost de imágenes de los intentos con Funnel ---------------------
a2dissite -q imagenes >/dev/null 2>&1 || true
rm -f "$SITIOS/imagenes.conf"

# --- 4. validar y recargar ----------------------------------------------------------
if ! apache2ctl configtest; then
    echo "Apache no valida: se restaura el respaldo." >&2
    cp -a "$BACKUP/admindashboard.conf" "$SITIOS/" 2>/dev/null || true
    apache2ctl configtest || true
    exit 1
fi

systemctl reload apache2
echo "Apache recargado sin el vhost de imágenes ni el nombre de Tailscale."

echo -n "panel en la red del taller: "
curl -s -o /dev/null -w "%{http_code}\n" -m 20 -H "Host: quantum.test" http://192.168.0.50/admin/login
echo -n "responde al nombre de Tailscale (debe ser 503 o 200 con el vhost dev): "
curl -s -o /dev/null -w "%{http_code}\n" -m 20 -H "Host: quantum.tail859b37.ts.net" http://127.0.0.1/admin/login
