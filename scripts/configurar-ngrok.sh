#!/usr/bin/env bash
#
# Publica SOLO las imágenes por HTTPS con ngrok (funciona detrás de CGNAT).
#
#     sudo bash scripts/configurar-ngrok.sh <tu-dominio>.ngrok-free.app
#
# Antes, una vez:
#   - cuenta gratis en ngrok.com
#   - sudo ngrok config add-authtoken <tu-token>   (el token está en tu panel de ngrok)
#
# Qué hace:
#   1. Instala el binario de ngrok si falta.
#   2. Comprueba que haya token (en la configuración de root).
#   3. Crea un vhost local en 127.0.0.1:8081 con PUBLIC_IMAGES_ONLY=1: el panel
#      responde 404 ahí y solo pasa /img.
#   4. Deja un servicio systemd que levanta el túnel al arrancar.
#   5. Verifica: el panel por el túnel da 404 y /img llega a la aplicación.
#
set -euo pipefail

DOMINIO="${1:-}"
RAIZ="/var/www/AdmindashBoardFilament"
SITIOS="/etc/apache2/sites-available"
ACTIVOS="/etc/apache2/sites-enabled"
CONF="/root/.config/ngrok/ngrok.yml"

if [[ $EUID -ne 0 ]]; then
    echo "Corrélo con sudo:  sudo bash scripts/configurar-ngrok.sh <dominio>.ngrok-free.app" >&2
    exit 1
fi

if [[ -z "$DOMINIO" ]]; then
    echo "Falta el dominio. Ejemplo:" >&2
    echo "  sudo bash scripts/configurar-ngrok.sh quantum-algo.ngrok-free.app" >&2
    exit 1
fi

# --- 1. binario ---------------------------------------------------------------------
if ! command -v ngrok >/dev/null 2>&1; then
    echo "Instalando ngrok..."
    curl -sSL https://bin.equinox.io/c/bNyj1mQVY4c/ngrok-v3-stable-linux-amd64.tgz \
        | tar -xz -C /usr/local/bin
fi
ngrok version

# --- 2. token (va en la configuración de root, que es la que usa el servicio) --------
if [[ ! -f "$CONF" ]]; then
    cat >&2 <<AVISO
Falta el token de ngrok en la configuración de root. Corré esto (una vez):

  sudo ngrok config add-authtoken <tu-token>

El token está en ngrok.com → Universal Gateway → Your Authtoken.
AVISO
    exit 1
fi

# --- 3. vhost de solo imágenes ------------------------------------------------------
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

# --- 4. túnel como servicio ---------------------------------------------------------
cat > "$CONF" <<YAML
version: "3"
tunnels:
  imagenes:
    proto: http
    addr: 8081
    domain: $DOMINIO
YAML

cat > /etc/systemd/system/ngrok-imagenes.service <<SERVICIO
[Unit]
Description=Tunel ngrok para las imagenes publicas del panel Quantum
After=network-online.target apache2.service
Wants=network-online.target

[Service]
Type=simple
ExecStart=/usr/local/bin/ngrok start --all --config $CONF --log stdout
Restart=always
RestartSec=5

[Install]
WantedBy=multi-user.target
SERVICIO

systemctl daemon-reload
systemctl enable --now ngrok-imagenes >/dev/null 2>&1
sleep 4

# --- 5. verificación ----------------------------------------------------------------
echo
echo -n "panel por el túnel (debe ser 404):            "
curl -s -o /dev/null -w "%{http_code}\n" -m 25 "https://$DOMINIO/admin/login"
echo -n "/img por el túnel (404 sin token es correcto): "
curl -s -o /dev/null -w "%{http_code}\n" -m 25 "https://$DOMINIO/img/prueba/x.jpg"
echo
systemctl is-active ngrok-imagenes
echo "Si los dos códigos son 404, está bien: el panel no existe por el túnel y /img llega a la app."
