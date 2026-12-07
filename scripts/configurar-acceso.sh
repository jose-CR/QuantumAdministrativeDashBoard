#!/usr/bin/env bash
#
# Deja el panel accesible solo desde la red del taller y el túnel de Tailscale, y
# publica únicamente /img por HTTPS (Tailscale Funnel).
#
# Se corre UNA vez, con sudo:
#
#     sudo bash scripts/configurar-acceso.sh
#
# Antes hay que tener activado, en el panel de Tailscale (login.tailscale.com/admin →
# DNS → HTTPS Certificates), el interruptor de certificados HTTPS. El script lo comprueba
# y avisa si falta.
#
# Qué hace:
#   1. Respalda los vhosts actuales.
#   2. Escribe el vhost interno: quantum.test + la IP de la red + el nombre de Tailscale,
#      y restringe el acceso a 192.168.0.0/24, Tailscale (100.64.0.0/10) y localhost.
#   3. Saca el vhost de desarrollo del primer lugar (era el que respondía 503).
#   4. Escribe el vhost de imágenes en 127.0.0.1:8081, que solo permite /img.
#   5. Comprueba la configuración y recarga Apache (si falla, restaura los respaldos).
#   6. Publica el panel con `tailscale serve` y solo /img con `tailscale funnel`.
#
set -euo pipefail

RAIZ="/var/www/AdmindashBoardFilament"
SITIOS="/etc/apache2/sites-available"
ACTIVOS="/etc/apache2/sites-enabled"
SELLO="$(date +%Y%m%d-%H%M)"
BACKUP="/root/apache-backup-${SELLO}"

if [[ $EUID -ne 0 ]]; then
    echo "Corrélo con sudo:  sudo bash scripts/configurar-acceso.sh" >&2
    exit 1
fi

# --- datos de Tailscale -------------------------------------------------------------
NOMBRE_TS="$(tailscale status --json | python3 -c 'import sys,json;print((json.load(sys.stdin).get("Self") or {}).get("DNSName","").rstrip("."))')"
CERT_DOMINIOS="$(tailscale status --json | python3 -c 'import sys,json;print(json.load(sys.stdin).get("CertDomains") or "")')"

if [[ -z "$NOMBRE_TS" ]]; then
    echo "Tailscale no está conectado en esta máquina. Corré 'sudo tailscale up' primero." >&2
    exit 1
fi

echo "Equipo en Tailscale: $NOMBRE_TS"

# --- respaldo -----------------------------------------------------------------------
mkdir -p "$BACKUP"
cp -a "$SITIOS/admindashboard.conf" "$BACKUP/" 2>/dev/null || true
cp -a "$ACTIVOS/admindashboard-dev.conf" "$BACKUP/" 2>/dev/null || true
echo "Respaldo en $BACKUP"

# --- vhost interno (panel) ----------------------------------------------------------
cat > "$SITIOS/admindashboard.conf" <<APACHE
<VirtualHost *:80>
    ServerAdmin admin@localhost
    ServerName quantum.test
    ServerAlias 192.168.0.50 $NOMBRE_TS
    DocumentRoot $RAIZ/public

    <Directory $RAIZ/public>
        Options FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    # El panel no se publica: solo red del taller, túnel de Tailscale y la propia máquina.
    <Location />
        Require ip 127.0.0.1 ::1 192.168.0.0/24 100.64.0.0/10
    </Location>

    ErrorLog \${APACHE_LOG_DIR}/admindashboard_error.log
    CustomLog \${APACHE_LOG_DIR}/admindashboard_access.log combined
</VirtualHost>
APACHE

# --- vhost de imágenes (solo /img) --------------------------------------------------
cat > "$SITIOS/imagenes.conf" <<APACHE
Listen 127.0.0.1:8081

<VirtualHost 127.0.0.1:8081>
    ServerName imagenes
    DocumentRoot $RAIZ/public

    <Directory $RAIZ/public>
        Options FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    # Lo único que Tailscale Funnel publica es la ruta de imágenes. Todo lo demás, 403.
    <Location />
        Require all denied
    </Location>
    <Location /img>
        Require all granted
    </Location>

    ErrorLog \${APACHE_LOG_DIR}/imagenes_error.log
    CustomLog \${APACHE_LOG_DIR}/imagenes_access.log combined
</VirtualHost>
APACHE

# --- el vhost de desarrollo deja de ser el primero ----------------------------------
if [[ -e "$ACTIVOS/admindashboard-dev.conf" ]]; then
    ln -sfn "$SITIOS/admindashboard-dev.conf" "$ACTIVOS/z-admindashboard-dev.conf"
    rm -f "$ACTIVOS/admindashboard-dev.conf"
fi

a2enmod -q headers >/dev/null 2>&1 || true
a2ensite -q admindashboard >/dev/null
a2ensite -q imagenes >/dev/null

# --- comprobar antes de recargar ----------------------------------------------------
if ! apache2ctl configtest; then
    echo "La configuración de Apache falló: se restauran los respaldos." >&2
    cp -a "$BACKUP/admindashboard.conf" "$SITIOS/" 2>/dev/null || true
    a2dissite -q imagenes >/dev/null 2>&1 || true
    if [[ -e "$ACTIVOS/z-admindashboard-dev.conf" ]]; then
        rm -f "$ACTIVOS/z-admindashboard-dev.conf"
        ln -sfn "$SITIOS/admindashboard-dev.conf" "$ACTIVOS/admindashboard-dev.conf"
    fi
    apache2ctl configtest || true
    exit 1
fi

systemctl reload apache2
echo "Apache recargado."

# --- comprobaciones de Apache -------------------------------------------------------
echo -n "panel por la red del taller (192.168.0.50): "
curl -s -o /dev/null -w "%{http_code}\n" -m 20 -H "Host: quantum.test" http://192.168.0.50/admin/login
echo -n "vhost de imágenes rechaza /admin:        "
curl -s -o /dev/null -w "%{http_code}\n" -m 20 http://127.0.0.1:8081/admin/login
echo -n "vhost de imágenes acepta /img (404 sin token es correcto): "
curl -s -o /dev/null -w "%{http_code}\n" -m 20 http://127.0.0.1:8081/img/prueba/x.jpg

# --- Tailscale: panel por HTTPS y /img público -------------------------------------
if [[ -z "$CERT_DOMINIOS" ]]; then
    cat >&2 <<AVISO

Falta activar los certificados HTTPS en Tailscale:
  login.tailscale.com/admin → DNS → HTTPS Certificates (poner en On)

Después de activarlo, correr:
  sudo tailscale serve --bg --https=443 http://127.0.0.1:80
  sudo tailscale funnel --bg --https=443 --set-path=/img http://127.0.0.1:8081

AVISO
    exit 0
fi

tailscale serve --bg --https=443 http://127.0.0.1:80
tailscale funnel --bg --https=443 --set-path=/img http://127.0.0.1:8081

echo
echo "Listo:"
echo "  panel (solo taller y túnel):  https://$NOMBRE_TS/admin"
echo "  imágenes públicas:            https://$NOMBRE_TS/img/<token>/<archivo>"
echo
tailscale serve status
tailscale funnel status
