# Deploy a producción (VPS) — Tecnocel

Runbook para cuando esté el VPS. Mientras tanto la web corre local en XAMPP (esta PC,
con acceso LAN a Tango). Este documento deja **decidida la arquitectura** y el paso a paso
para que el deploy sea mecánico.

Stack: **Laravel 12 + Livewire 3 + Alpine + Tailwind (Vite)**, **PHP 8.2**, **MySQL/MariaDB**.

---

## 1. Arquitectura en producción (DECIDIDA)

El problema de fondo: **Tango vive en la LAN (192.168.1.100), sin IP pública.** La web en el
VPS NO puede hablarle directo. Por eso hay **dos componentes**:

```
   [ VPS / nube ]                                   [ LAN Tecnocel (esta PC) ]
   Web Laravel  ────────── HTTPS (API) ──────────►  Agente de sync
   + MySQL propia          ◄─────────────────────   (PowerShell + php artisan)
                                                     └─► SQL Server Tango (LAN)
```

- **Web (VPS):** catálogo, login, carrito, pedidos, paneles. Lee/escribe **su propia MySQL**.
  **Nunca toca Tango.** `TANGO_WRITE_ENABLED=false` siempre en el VPS.
- **Agente LAN (esta PC):** único que habla con Tango (tiene la LAN y el puente PowerShell).
  Hace de puente en **las dos direcciones**:
  1. **Lectura (Tango → web):** corre los `export-*.ps1` + empuja los datos a la web por una
     API autenticada (token `AGENTE_LAN_TOKEN`). Reemplaza al `tango:sync` local de hoy.
  2. **Escritura (pedidos → Tango):** la web marca el pedido como *pendiente de subir*; el
     agente **pollea** una API de la web, levanta los pedidos pendientes, los escribe en Tango
     con la lógica YA hecha (`App\Support\Tango\SubidorTango`) y marca *subido* en la web.

> Clave: el `SubidorTango`/`TangoBridge` (PowerShell→SQL) **solo corre en la LAN**. En el VPS
> no existe PowerShell ni la LAN. Toda escritura a Tango pasa por el agente.

### Lo que hay que CONSTRUIR para esto (Fase 2 del deploy)
- **Mitad A — LECTURA (Tango → web): ✅ HECHA (2026-06-17).**
  - Web: `POST /api/agente/sync/{dataset}` (middleware `agente`, token `AGENTE_LAN_TOKEN`).
    Recibe el archivo crudo o **gzip** (header `X-Sync-Gzip: 1`), lo escribe en streaming a
    `database/seeders/data/` y corre el seeder del dataset. Datasets: `clientes, productos,
    ventas, cc, costos, venta_lineas`. `App\Http\Controllers\Api\AgenteSyncController`.
  - Agente LAN: **`agente-sync.ps1`** (corre los export-*.ps1 y POSTea cada dataset gzipeado).
    Config en `agente-sync.config.ps1` (gitignored): `$AgenteWebUrl` + `$AgenteToken`.
    El `sync-tango.ps1` local (seedea local) queda como está para el modo todo-en-una-PC.
  - Pendiente de endurecer para prod: `venta_lineas` (746k filas / 128 MB → ~13 MB gz) corre
    el seeder dentro del request; en el VPS conviene **encolar** ese seeder (worker) y subir
    `post_max_size`/timeouts de nginx-fpm, o sincronizarlo incremental. El path liviano
    (clientes/productos/ventas/cc/costos, ≤9 MB) va directo y sin problema.
- **Mitad B — ESCRITURA (pedidos → Tango): ✅ HECHA (2026-06-17).**
  - Web: `GET /api/agente/pedidos-pendientes` (pedidos que el staff marcó, con líneas) +
    `POST /api/agente/pedidos/{id}/subido` (recibe `{base, nro}`, persiste y pone el candado
    al completar el split). `App\Http\Controllers\Api\AgentePedidosController`. El staff "marca"
    desde el preview de subida (botón **Solicitar subida** cuando `TANGO_WRITE_ENABLED=false`).
  - Agente LAN: comando **`php artisan tango:subir-pendientes`** (corre en la LAN, con
    `TANGO_WRITE_ENABLED=true`): pollea pendientes, hidrata el pedido, lo escribe en Tango con
    `SubidorTango::escribir()` y reporta el nº por base. **Crash-safe:** diario local
    (`storage/app/tango-subidas.json`, `App\Support\Tango\RegistroSubidas`) anota cada base
    ANTES de confirmarla a la web; si el POST falla, se re-reporta y NUNCA se reinserta en Tango
    (evita pedidos duplicados). Programar en Task Scheduler cada pocos minutos.
  - Config del agente: `AGENTE_WEB_URL` (la web/VPS) + `AGENTE_LAN_TOKEN` (mismo token).
  - **A endurecer para go-live:** la idempotencia fuerte ideal es consultar Tango por
    `WEB_ORDER_ID` antes de insertar (hoy se confía en el nº reportado + diario local, que cubre
    el caso común de POST fallido). El camino local viejo (`PreviewSubidaTango::subir()`) sigue
    para el modo web+Tango-en-una-PC.

> Alternativa más simple a la API de sync: **MySQL remoto** (el agente conecta a la MySQL del
> VPS y seedea). Más fácil de armar pero menos robusto (hay que abrir/whitelistear el puerto y
> la IP pública del local es dinámica). **Recomendado: API con token.**

---

## 2. Provisionar el VPS

- SO sugerido: **Ubuntu 22.04/24.04 LTS**.
- Recursos mínimos para arrancar: 2 vCPU / 4 GB RAM / 50 GB SSD (B2B con pocos usuarios concurrentes).
- Crear el VPS (Hostinger u otro). Anotar IP pública.
- Acceso por SSH con clave (no password). Crear un usuario `deploy` (no usar root para la app).
- Firewall: abrir solo 22 (SSH), 80 y 443.

## 3. Software del servidor

```bash
sudo apt update && sudo apt upgrade -y
# PHP 8.2 + extensiones que usa el proyecto
sudo apt install -y php8.2-fpm php8.2-cli php8.2-mysql php8.2-mbstring \
  php8.2-xml php8.2-curl php8.2-zip php8.2-gd php8.2-bcmath php8.2-intl unzip git
# Nginx + MySQL
sudo apt install -y nginx mariadb-server
# Composer
curl -sS https://getcomposer.org/installer | php && sudo mv composer.phar /usr/local/bin/composer
# Node (solo si se buildean assets en el server; preferible buildear local y subir public/build)
```

Extensiones que el proyecto USA (verificar todas activas): `pdo_mysql, mbstring, xml, curl,
zip, gd, bcmath, intl, fileinfo, openssl`. (gd → optimizador de imágenes WebP; zip/xml →
PhpSpreadsheet; bcmath → cálculos.)

## 4. Base de datos

```sql
CREATE DATABASE tecnocel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'tecnocel'@'localhost' IDENTIFIED BY '<clave fuerte>';
GRANT ALL PRIVILEGES ON tecnocel.* TO 'tecnocel'@'localhost';
FLUSH PRIVILEGES;
```

## 5. Deploy de la app

```bash
cd /var/www
git clone <repo> tecnocel-tienda && cd tecnocel-tienda
composer install --no-dev --optimize-autoloader
cp .env.production.example .env          # y completar (DB, APP_URL, AGENTE_LAN_TOKEN...)
php artisan key:generate
php artisan migrate --force
php artisan storage:link
# Assets: buildear LOCAL (npm run build) y subir public/build, o buildear en el server.
php artisan config:cache && php artisan route:cache && php artisan view:cache
# Permisos
sudo chown -R deploy:www-data storage bootstrap/cache
sudo chmod -R ug+rwx storage bootstrap/cache
```

- **Document root de Nginx = `/var/www/tecnocel-tienda/public`** (NO la raíz del proyecto).
- Nginx: bloque server con `try_files $uri $uri/ /index.php?$query_string;` y fastcgi a php8.2-fpm.
- Cron para el scheduler (si se usa): `* * * * * cd /var/www/tecnocel-tienda && php artisan schedule:run >> /dev/null 2>&1`.

## 6. Dominio `tecnocel.com.ar` + SSL

1. En **NIC.ar** (nic.ar, con Clave Fiscal AFIP): cambiar los **nameservers** del dominio a los
   del proveedor del VPS (o apuntar un registro **A** a la IP del VPS si se maneja DNS aparte).
   - Si se usa el DNS del proveedor: `A  @  -> IP_VPS` y `A  www -> IP_VPS` (o CNAME www→@).
2. Esperar propagación (puede tardar horas).
3. SSL: **Let's Encrypt** con certbot:
   ```bash
   sudo apt install -y certbot python3-certbot-nginx
   sudo certbot --nginx -d tecnocel.com.ar -d www.tecnocel.com.ar
   ```
4. Forzar HTTPS (certbot lo hace) + `SESSION_SECURE_COOKIE=true` (ya en el template).

> Hacer el deploy y probar TODO sobre la IP/host temporal ANTES de tocar el DNS de
> tecnocel.com.ar (así no hay ventana de sitio roto de cara al público).

## 7. Checklist de producción (antes de salir en vivo)

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` generada.
- [ ] `APP_URL=https://www.tecnocel.com.ar`.
- [ ] `TANGO_WRITE_ENABLED=false` (la web nunca escribe a Tango directo).
- [ ] `DEBUG_LOGIN_KEY` **sin setear** (la ruta `/__debug-login` es solo `local`, no existe en prod).
- [ ] DB de prod migrada; datos iniciales cargados por el agente LAN (sync).
- [ ] Credenciales `sa` de Tango **SOLO en el agente LAN** (decisión 2026-06-17: NO se rotan — riesgo de romper el POS/Tango; el VPS nunca las recibe, así que no salen de la LAN). Opcional futuro: login SQL dedicado de permisos mínimos.
- [ ] `AGENTE_LAN_TOKEN` largo/aleatorio, mismo valor en web y agente.
- [ ] HTTPS + redirección, `SESSION_SECURE_COOKIE=true`.
- [ ] Backups: dump diario de la MySQL del VPS + snapshot del VPS.
- [ ] `storage`/`bootstrap/cache` con permisos correctos; `storage:link` hecho.
- [ ] Quitar/!deshabilitar el usuario de prueba (`99999`) y el seeder de prueba en prod.
- [ ] Cambiar la clave del staff seed (`tecnocel`) por una real.
- [ ] **`trustProxies`**: en `bootstrap/app.php` hoy está en `'*'` (necesario para el túnel/DuckDNS). En el VPS, **pinearlo a la IP del proxy/nginx** (`trustProxies(at: ['127.0.0.1', '<ip-proxy>'])`) para que no se puedan falsear los headers `X-Forwarded-*`.
- [ ] Correr **`php artisan db:seed --class=BumpersCelesteSeeder --force`** DESPUÉS del primer sync de productos (los "celeste" son web-only y dependen de que existan los azules; facturan con el código del azul vía `codigo_facturacion`).

## 7b. Seguridad — pendientes para el VPS

Se hizo una **auditoría de seguridad de la app** (2026-06-18, commit `b7f14bb`): se taparon IDOR de cuenta corriente/panel vendedor (`#[Locked]`), se agregó rate-limit anti fuerza bruta al login (cliente y staff), y se hizo persistente el middleware de rol en Livewire. Verificado limpio: XSS, SQLi (incl. puente Tango), mass-assignment, uploads, `/__debug-login`, API del agente, hashing, CSRF, secretos. Pendiente al estar el VPS:

- [ ] **Re-auditar sobre la topología REAL del VPS** (HTTPS verdadero, nginx/proxy, entorno de producción): repetir el chequeo de seguridad con la web ya online.
- [ ] **Headers de seguridad** (a evaluar en nginx/Laravel): HSTS, `X-Frame-Options`/CSP, `X-Content-Type-Options`.
- [ ] **Rotar `APP_KEY`** y `AGENTE_LAN_TOKEN` para producción (no reusar los de la fase piloto).
- [ ] (Opcional, prolijidad) Guards `mount()` explícitos en los paneles admin que hoy quedan cubiertos por el gate de ruta + el persistente: cupones, comisiones, contenido, banners, costos.

## 8. Deploys siguientes (actualizaciones)

```bash
cd /var/www/tecnocel-tienda
php artisan down
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan up
```

(Más adelante conviene un `deploy.sh` o un pipeline; con esto alcanza para arrancar.)
