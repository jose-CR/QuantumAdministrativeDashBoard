#!/usr/bin/env bash
#
# Corre la suite dentro del contenedor, sin cruzar el montaje de Windows.
#
# Por qué: el proyecto vive en E:\dev\... y Docker lo monta desde Windows, así que cada
# archivo que Laravel abre al arrancar pasa por esa frontera. Medido en este equipo:
# arrancar el framework tarda 9 s con el montaje y 3 s sin él, y un test pasa de 1,9 s
# a 0,4 s. La primera copia tarda unos minutos; después solo se sincroniza el código.
#
# Uso:
#   bash scripts/tests-fast.sh                      # toda la suite
#   bash scripts/tests-fast.sh tests/Feature/Cash   # un área
#   bash scripts/tests-fast.sh --filter=permisos    # un filtro de phpunit
#
set -euo pipefail

CONTENEDOR="${CONTENEDOR:-quantum-web}"
DESTINO="${DESTINO:-/var/www/fast}"

# 1. Primera vez: copia completa (incluye vendor). Se hace una sola vez.
if ! docker exec "$CONTENEDOR" test -f "$DESTINO/vendor/autoload.php"; then
    echo "Primera copia al disco del contenedor (una sola vez, tarda unos minutos)..."
    docker exec "$CONTENEDOR" sh -c "mkdir -p $DESTINO && cp -a /var/www/html/. $DESTINO/"
fi

# 2. Sincroniza el código: solo las carpetas que cambian, nunca vendor.
# Se borran las carpetas antes de extraer: tar sobrescribe pero no elimina, y un
# archivo que se borró del repo seguiría vivo en la copia (una clase vieja puede
# hacer fallar una prueba por un motivo que ya no existe en el código).
docker exec "$CONTENEDOR" sh -c "cd $DESTINO && rm -rf app bootstrap/app.php config database tests lang routes resources"
docker exec "$CONTENEDOR" sh -c "cd /var/www/html && tar -cf - app bootstrap/app.php config database tests lang routes resources python phpunit.xml composer.json 2>/dev/null | tar -xf - -C $DESTINO"
docker exec "$CONTENEDOR" sh -c "chown -R www-data:www-data $DESTINO/storage $DESTINO/bootstrap/cache"

# 3. Corre los tests ahí dentro.
docker exec -u www-data -e HOME=/tmp -w "$DESTINO" "$CONTENEDOR" php artisan test "$@"
