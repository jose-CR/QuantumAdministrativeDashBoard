# Acceso al panel y HTTPS para las imágenes

Cómo se entra al sistema desde otras computadoras y cómo se publican las imágenes sin
abrir el router. Escrito con lo que se midió en la VM `quantumdev@192.168.0.50`.

## Lo que hay hoy

| Cosa | Estado medido |
|---|---|
| Apache | escucha **solo HTTP:80**, sin TLS |
| vhost | `ServerName quantum.test` (sin `ServerAlias`) |
| vhost dev | `admindashboard-dev.conf` queda **primero** en `sites-enabled` y hace de vhost por defecto |
| Efecto | `Host: quantum.test` → 200 · `Host: 192.168.0.50` o `localhost` → **503** |
| Red de la VM | dos placas: `enp0s3` 10.0.2.15 (NAT, ruta por defecto) y `enp0s8` 192.168.0.50 (puenteada) |
| Tailscale | instalado (1.104.7), `BackendState: NeedsLogin`; soporta `funnel` y `cert` |
| IP pública | 190.99.26.28 |
| **IP del router (WAN)** | **10.141.7.98** ← privada |

## Por qué DuckDNS no sirve acá

El router reporta su WAN en **10.141.7.98**, una dirección privada, mientras internet ve
**190.99.26.28**. Eso es **CGNAT**: el proveedor pone un NAT propio delante de la casa.

Consecuencia: **el reenvío de puertos no puede funcionar**. Aunque en el router se abra el
80 y el 443 hacia 192.168.0.50, las conexiones que llegan a 190.99.26.28 se quedan en el
NAT del proveedor. Un nombre de DuckDNS apuntaría a una IP que nunca llega al router, así
que tampoco es posible sacar el certificado de Let's Encrypt por HTTP.

Salidas posibles: pedir IP pública al proveedor (normalmente no en residencial), o un
túnel que salga desde la VM. La segunda es la que se usa acá.

## Arquitectura elegida

```
Panel (todo el sistema)
  ├─ Red del taller    http://192.168.0.50/admin        (Apache, vhost interno)
  └─ Tailscale         https://<maquina>.<tailnet>.ts.net/admin
     Restringido por IP: 192.168.0.0/24 + 100.64.0.0/10 + localhost

Imágenes públicas (solo /img/<token>/<archivo>)
  └─ Tailscale Funnel  https://<maquina>.<tailnet>.ts.net/img/...
     Apache sirve un vhost aparte que responde SOLO a /img y devuelve 403 en el resto
```

El panel no se expone a internet en ningún caso; lo único público es la ruta de imágenes,
que ya está protegida por token y responde 404 cuando la foto se despublica.

## Paso 1 — Entrar a Tailscale (una vez, con tu cuenta)

En la VM, con tu contraseña de sudo:

```bash
sudo tailscale up
```

Imprime una URL (`https://login.tailscale.com/a/...`): abrila en el navegador y autorizá la
máquina. Después, para no necesitar sudo en cada consulta:

```bash
sudo tailscale set --operator=$USER
tailscale status
```

En el panel de Tailscale (admin console) hay que tener activado **MagicDNS** y
**HTTPS Certificates** para poder usar `tailscale cert` y `funnel`.

## Paso 2 — Cerrar el panel a la red del taller

Guardar el vhost actual y reemplazarlo por este (`/etc/apache2/sites-available/admindashboard.conf`):

```apache
<VirtualHost *:80>
    ServerAdmin admin@localhost
    ServerName quantum.test
    ServerAlias 192.168.0.50
    DocumentRoot /var/www/AdmindashBoardFilament/public

    <Directory /var/www/AdmindashBoardFilament/public>
        Options FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    # Solo la red del taller, la red de Tailscale (100.64.0.0/10) y la propia máquina.
    <Location />
        Require ip 127.0.0.1 ::1 192.168.0.0/24 100.64.0.0/10
    </Location>

    ErrorLog ${APACHE_LOG_DIR}/admindashboard_error.log
    CustomLog ${APACHE_LOG_DIR}/admindashboard_access.log combined
</VirtualHost>
```

Y sacar el vhost de desarrollo del primer lugar (es el que contesta 503 a cualquier nombre):

```bash
sudo mv /etc/apache2/sites-enabled/admindashboard-dev.conf \
        /etc/apache2/sites-enabled/z-admindashboard-dev.conf
sudo apache2ctl configtest && sudo systemctl reload apache2
```

Comprobación: desde otra computadora del taller, `http://192.168.0.50/admin` tiene que
abrir el login (antes daba 503).

## Paso 3 — Imágenes públicas solo por /img (después de mergear la rama de imágenes)

Vhost aparte, en un puerto que solo escucha en localhost; Funnel es el único que lo publica:

```apache
Listen 127.0.0.1:8081

<VirtualHost 127.0.0.1:8081>
    ServerName imagenes
    DocumentRoot /var/www/AdmindashBoardFilament/public

    <Directory /var/www/AdmindashBoardFilament/public>
        Options FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    # Lo único que se publica: la ruta de imágenes.
    <Location />
        Require all denied
    </Location>
    <Location /img>
        Require all granted
    </Location>

    ErrorLog ${APACHE_LOG_DIR}/imagenes_error.log
    CustomLog ${APACHE_LOG_DIR}/imagenes_access.log combined
</VirtualHost>
```

```bash
sudo a2ensite imagenes && sudo apache2ctl configtest && sudo systemctl reload apache2
tailscale funnel --bg 8081          # primera vez: pide confirmar en el navegador
tailscale funnel status
```

La URL queda como `https://<maquina>.<tailnet>.ts.net/img/<token>/<archivo>` y el
certificado lo emite Tailscale: no hay Let's Encrypt, no hay puerto abierto, no hay
DuckDNS.

## Lo que NO se hace

- Abrir puertos en el router: no sirve con CGNAT y expone el panel.
- DuckDNS: apunta a una IP que no llega (ver arriba).
- Certificado de Let's Encrypt por HTTP: necesita el puerto 80 público, que acá no existe.

## Verificación

```bash
# 1. El panel responde en la red del taller y NO fuera de ella
curl -s -o /dev/null -w "%{http_code}\n" -H "Host: quantum.test" http://192.168.0.50/admin/login   # 200

# 2. El vhost de imágenes rechaza todo lo que no sea /img
curl -s -o /dev/null -w "%{http_code}\n" http://127.0.0.1:8081/admin/login                          # 403

# 3. La URL pública de una imagen publicada
curl -s -o /dev/null -w "%{http_code}\n" https://<maquina>.<tailnet>.ts.net/img/<token>/foto.jpg    # 200
```
