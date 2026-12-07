#!/usr/bin/env bash
#
# Comparte una carpeta de la VM con Windows por la red del taller (Samba).
#
#     sudo bash scripts/compartir-carpeta.sh                 → /srv/compartido
#     sudo bash scripts/compartir-carpeta.sh /home/quantumdev/compartido
#
# La carpeta queda SIEMPRE fuera del proyecto (/var/www/AdmindashBoardFilament): no se
# versiona ni se mezcla con el código.
#
# Por qué por red y no con la carpeta compartida de VirtualBox: las Guest Additions no
# están instaladas en la VM, y montarlas pide módulos del kernel y reiniciar. Samba
# funciona ya, sin reiniciar, y Windows la ve como una unidad de red.
#
# Después de correrlo (una vez):
#
#   sudo smbpasswd -a quantumdev        ← pone la contraseña de la carpeta
#
#   En Windows, Explorador → \\192.168.0.50\compartido
#   (usuario: quantumdev, la contraseña que acabás de poner)
#
# Para que quede como unidad Z: cada vez que arranca Windows:
#
#   net use Z: \\192.168.0.50\compartido /user:quantumdev
#
set -euo pipefail

CARPETA="${1:-/srv/compartido}"
USUARIO="${SUDO_USER:-quantumdev}"

if [[ $EUID -ne 0 ]]; then
    echo "Corrélo con sudo:  sudo bash scripts/compartir-carpeta.sh" >&2
    exit 1
fi

if ! command -v smbd >/dev/null 2>&1; then
    echo "Instalando Samba..."
    DEBIAN_FRONTEND=noninteractive apt-get install -y samba >/dev/null
fi

if [[ "$CARPETA" == /var/www/AdmindashBoardFilament* ]]; then
    echo "Esa ruta está dentro del proyecto: elegí otra (ej. /srv/compartido)." >&2
    exit 1
fi

mkdir -p "$CARPETA"
chown "$USUARIO":"$USUARIO" "$CARPETA"
chmod 775 "$CARPETA"

# Respaldo del smb.conf y bloque propio (idempotente: se reemplaza si ya existe).
cp -a /etc/samba/smb.conf "/etc/samba/smb.conf.bak-$(date +%Y%m%d-%H%M)"

python3 - "$USUARIO" "$CARPETA" <<'PY'
import re, sys

usuario, carpeta = sys.argv[1], sys.argv[2]
ruta = "/etc/samba/smb.conf"
texto = open(ruta, encoding="utf-8").read()

bloque = f"""
[compartido]
   comment = Carpeta compartida con Windows
   path = {carpeta}
   browseable = yes
   read only = no
   valid users = {usuario}
   force user = {usuario}
   create mask = 0664
   directory mask = 0775
"""

# Se quita un bloque anterior con el mismo nombre antes de agregarlo.
texto = re.sub(r"\n\[compartido\].*?(?=\n\[|\Z)", "", texto, flags=re.S)

open(ruta, "w", encoding="utf-8").write(texto.rstrip() + "\n" + bloque)
print("smb.conf actualizado")
PY

systemctl enable smbd >/dev/null 2>&1 || true
systemctl restart smbd
systemctl enable nmbd >/dev/null 2>&1 || true
systemctl restart nmbd 2>/dev/null || true

if command -v ufw >/dev/null 2>&1 && ufw status | grep -q "Status: active"; then
    ufw allow from 192.168.0.0/24 to any app Samba >/dev/null 2>&1 || ufw allow from 192.168.0.0/24 to any port 445 >/dev/null 2>&1 || true
    echo "ufw: abierto Samba para la red del taller."
fi

echo
echo "Carpeta lista: $CARPETA (usuario $USUARIO)"
echo -n "smbd: "
systemctl is-active smbd
echo
echo "Falta la contraseña de la carpeta:"
echo "  sudo smbpasswd -a $USUARIO"
echo
echo "En Windows:  \\\\$(hostname -I | awk '{print $2}')\\compartido"
echo "  usuario: $USUARIO  ·  contraseña: la que pusiste arriba"
