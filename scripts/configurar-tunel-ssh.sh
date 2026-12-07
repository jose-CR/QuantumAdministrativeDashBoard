#!/usr/bin/env bash
#
# Publica SOLO /img por HTTPS con un túnel SSH (serveo.net). Sin cuenta, sin instalar
# nada y sin abrir puertos: funciona detrás de CGNAT.
#
#     sudo bash scripts/configurar-tunel-ssh.sh [subdominio]
#
# Sin argumento el servicio asigna una URL al azar (estable mientras la IP no cambie).
# Con argumento intenta un nombre fijo (ej. `quantum` → https://quantum.serveo.net), pero
# serveo solo lo respeta si registraste tu clave SSH desde console.serveo.net; si no,
# cae a la URL al azar y el script lo dice.
#
# Qué hace:
#   1. Crea el vhost 127.0.0.1:8081 con PUBLIC_IMAGES_ONLY=1 (el panel da 404 ahí y solo
#      pasa /img).
#   2. Deja un servicio systemd con keep-alive, que se reconecta solo si se corta.
#   3. Muestra la URL pública que asignó el servicio y verifica panel 404 / /img llega.
#
set -euo pipefail

SUBDOMINIO="${1:-}"
USUARIO="${SUDO_USER:-quantumdev}"
RAIZ="/var/www/AdmindashBoardFilament"
SITIOS="/etc/apache2/sites-available"
SERVICIO="tunel-imagenes"
DESTINO="80:localhost:8081"
if [[ -n "$SUBDOMINIO" ]]; then DESTINO="${SUBDOMINIO}:80:localhost:8081"; fi
HOST_TUNEL="serveo.net"

if [[ $EUID -ne 0 ]]; then
    echo "Corrélo con sudo:  sudo bash scripts/configurar-tunel-ssh.sh [subdominio]" >&2
    exit 1
fi

# --- 1. vhost de solo imágenes ------------------------------------------------------
cat > "$SITIOS/imagenes.conf" <<APACHE
Listen 127.0.0.1:8081

<VirtualHost 127.0.0.1:8081>
    ServerName imagenes
    DocumentRoot $RAIZ/public

    # La marca que hace que Laravel responda 404 a todo lo que no sea /img
    # (middleware App\\Http\\Middleware\\OnlyPublicImages).
    SetEnv PUBLIC_IMAGES_ONLY 1

    <Directory $RAIZ/public>
        Options FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog \${APACHE_LOG_DIR}/imagenes_error.log
    CustomLog \${APACHE_LOG_DIR}/imagenes_access.log combined
</VirtualHost>
APACHE

a2ensite -q imagenes >/dev/null
if ! apache2ctl configtest; then
    echo "Apache no valida con el vhost de imágenes; se retira." >&2
    a2dissite -q imagenes >/dev/null 2>&1 || true
    rm -f "$SITIOS/imagenes.conf"
    apache2ctl configtest || true
    exit 1
fi
systemctl reload apache2
echo "vhost de imágenes listo en 127.0.0.1:8081 (solo /img)."

echo -n "prueba local del vhost (404 esperado): "
curl -s -o /dev/null -w "%{http_code}\n" -m 10 http://127.0.0.1:8081/img/prueba/x.jpg

# --- 2. servicio del túnel ----------------------------------------------------------
cat > "/etc/systemd/system/${SERVICIO}.service" <<SERVICIO_UNIT
[Unit]
Description=Tunel SSH para publicar solo /img del panel Quantum
After=network-online.target apache2.service
Wants=network-online.target

[Service]
Type=simple
# Con el usuario del taller, no root: serveo pide clave SSH y root no tiene.
User=$USUARIO
# Keep-alive: sin esto el servicio cierra el túnel por inactividad (tunnel activity timeout).
ExecStart=/usr/bin/ssh \\
    -o ServerAliveInterval=20 -o ServerAliveCountMax=3 \\
    -o ExitOnForwardFailure=yes -o StrictHostKeyChecking=accept-new -o BatchMode=yes \\
    -R $DESTINO $HOST_TUNEL
Restart=always
RestartSec=10

[Install]
WantedBy=multi-user.target
SERVICIO_UNIT

systemctl daemon-reload
systemctl enable "$SERVICIO" >/dev/null 2>&1
systemctl restart "$SERVICIO"

# --- 3. URL y verificación ----------------------------------------------------------
# serveo tarda unos segundos en asignar; se espera hasta 40 s leyendo el registro.
URL=""
for _ in $(seq 1 20); do
    sleep 2
    URL="$(journalctl -u "$SERVICIO" --since "2 min ago" --no-pager 2>/dev/null \
        | grep -oE 'https://[a-z0-9.-]+\.(serveousercontent\.com|lhr\.life)' | tail -1 || true)"
    [[ -n "$URL" ]] && break
done

if [[ -z "$URL" ]]; then
    echo "No pude leer la URL del registro. Mirá la salida con:" >&2
    echo "  journalctl -u $SERVICIO -n 30 --no-pager" >&2
    exit 1
fi

echo "URL pública: $URL"

echo -n "panel por el túnel (debe ser 404):            "
curl -s -o /dev/null -w "%{http_code}\n" -m 25 "$URL/admin/login"
echo -n "/img por el túnel (404 sin token es correcto): "
curl -s -o /dev/null -w "%{http_code}\n" -m 25 "$URL/img/prueba/x.jpg"
