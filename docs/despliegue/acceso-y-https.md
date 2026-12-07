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
  └─ Red del taller    http://192.168.0.50/admin     (Apache, restringido por IP)

Imágenes públicas (solo /img/<token>/<archivo>)
  └─ ngrok (HTTPS)     https://<subdominio>.ngrok-free.app/img/...
     El túnel apunta a 127.0.0.1:8081, un vhost que marca PUBLIC_IMAGES_ONLY=1:
     Laravel responde 404 a todo lo que no sea /img.
```

Tailscale se descartó: la cuenta del taller no habilita certificados HTTPS, y sin eso no
hay Funnel. Se desinstala con `scripts/quitar-tailscale.sh`.

## Paso 1 — Quitar Tailscale y dejar el panel en la red del taller

```bash
sudo bash /var/www/AdmindashBoardFilament/scripts/quitar-tailscale.sh
```

Deja el panel en `http://192.168.0.50/admin`, sin túnel y sin el nombre de Tailscale.

## Paso 2 — ngrok (una cuenta gratis, sin dominio propio)

1. Cuenta en `ngrok.com` (GitHub o email).
2. Copiar el **authtoken** del panel de ngrok y, en la VM, como usuario normal:

```bash
ngrok config add-authtoken <tu-token>
```

3. Elegir el dominio fijo gratis que da ngrok (Panel → Domains, algo como
   `quantum-algo.ngrok-free.app`) y correr:

```bash
sudo bash /var/www/AdmindashBoardFilament/scripts/configurar-ngrok.sh quantum-algo.ngrok-free.app
```

Eso instala el binario si falta, crea el vhost de solo-imágenes, deja el túnel como
servicio systemd y verifica que `https://<dominio>/admin/login` dé **404** mientras
`https://<dominio>/img/...` llega a la aplicación.

## Lo que NO se hace

- Abrir puertos en el router: no sirve con CGNAT y expone el panel.
- DuckDNS: apunta a una IP que no llega (el router está detrás de CGNAT).
- Certificado de Let's Encrypt por HTTP: necesita el puerto 80 público, que acá no existe.

## Verificación

```bash
# 1. El panel responde en la red del taller
curl -s -o /dev/null -w "%{http_code}\n" -H "Host: quantum.test" http://192.168.0.50/admin/login   # 200

# 2. Por el túnel el panel no existe
curl -s -o /dev/null -w "%{http_code}\n" https://<dominio>.ngrok-free.app/admin/login              # 404

# 3. La imagen publicada sí
curl -s -o /dev/null -w "%{http_code}\n" https://<dominio>.ngrok-free.app/img/<token>/foto.jpg    # 200
```
