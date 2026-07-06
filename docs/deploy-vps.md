# Deploy a producción (VPS) — VIA TECNO

Runbook del deploy de **Via Tecno** al VPS. Adaptado del runbook heredado de Tecnocel
(fork) — **OJO: ese runbook original describía la instalación de la tienda de Tecnocel;
seguirlo literal en este VPS la pisaría.**

Stack: **Laravel 12 + Livewire 3 + Alpine + Tailwind (Vite)**, **PHP 8.2+**, **MySQL/MariaDB**.

---

## 0. REGLA CERO — Convivencia con Tecnocel en el MISMO VPS

En este VPS **ya corre la web de producción de Tecnocel** (empresa DISTINTA). Via Tecno
conviene al lado con **aislamiento estricto**. Nada de Via Tecno toca nada de Tecnocel:

| Recurso            | Tecnocel (NO TOCAR)             | Via Tecno (crear NUEVO)              |
|--------------------|---------------------------------|--------------------------------------|
| Usuario Linux      | el suyo                         | `viatecno` (propio, sin sudo)        |
| Código             | `/var/www/tecnocel-tienda`      | `/var/www/viatecno-tienda`           |
| Base de datos      | `tecnocel` (+su user)           | `viatecno` + user `viatecno`@localhost |
| PHP-FPM            | su pool                         | pool propio `viatecno` (corre como user `viatecno`) |
| Nginx              | su server block                 | server block propio `viatecno.com.ar` |
| .env / APP_KEY     | los suyos                       | propios (KEY y tokens NUEVOS, no reusar) |
| storage / fotos    | el suyo                         | propio (`storage/app/public` propio) |
| Cron / workers     | los suyos                       | entradas propias bajo el user `viatecno` |
| Certificados SSL   | los suyos                       | certbot para `viatecno.com.ar` (agrega, no reemplaza) |

Verificaciones antes de CUALQUIER comando en el VPS:
- `pwd` y rutas SIEMPRE absolutas bajo `/var/www/viatecno-tienda`.
- Jamás `systemctl restart nginx` sin `nginx -t` antes (un vhost roto tira la web de Tecnocel también).
- Jamás tocar la base `tecnocel` ni sus usuarios MySQL.
- Los recursos son compartidos (CPU/RAM/disco): monitorear tras el go-live que una tienda
  no ahogue a la otra. Si el VPS queda corto, separar VPS antes que degradar a ambas.

---

## 1. Arquitectura (idéntica en forma a la de Tecnocel, con SUS propios extremos)

**El Tango de Via Tecno vive en SU LAN** (SERVER-T 192.168.1.250, base
`VIA_TECNO_SUC_SAN_MARTIN`). La web del VPS NUNCA le habla directo:

```
   [ VPS compartido ]                                [ LAN Via Tecno ]
   Web Via Tecno  ───────── HTTPS (API) ──────────►  Agente de sync (PC 107 u otra)
   + MySQL propia           ◄──────────────────────  └─► SQL Server Tango (192.168.1.250)
   (al lado, aislada,
    corre la web Tecnocel)
```

- **Web (VPS):** catálogo, registro/login retail, carrito, pedidos, pagos MP, paneles.
  `TANGO_WRITE_ENABLED=false` SIEMPRE.
- **Agente LAN (Via Tecno):** corre `export-productos.ps1` (+los demás cuando se adapten)
  y empuja por `POST /api/agente/sync/{dataset}` con token `AGENTE_LAN_TOKEN` PROPIO
  (distinto al de Tecnocel). La escritura de pedidos a Tango (Fase F) sigue PENDIENTE de
  adaptar (TangoBridge aún apunta a bases de Tecnocel — NO habilitar).

## 2. Software del servidor

Ya existe (lo usa Tecnocel): nginx, MariaDB, PHP-FPM, composer, certbot. **Solo verificar**
versiones/extensiones (`pdo_mysql, mbstring, xml, curl, zip, gd, bcmath, intl, fileinfo,
openssl`) — no reinstalar nada que pueda reiniciar servicios en horario comercial.

## 3. Base de datos (nueva, propia)

```sql
CREATE DATABASE viatecno CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'viatecno'@'localhost' IDENTIFIED BY '<clave fuerte NUEVA>';
GRANT ALL PRIVILEGES ON viatecno.* TO 'viatecno'@'localhost';
FLUSH PRIVILEGES;
```

## 4. Deploy de la app

```bash
sudo adduser --disabled-password viatecno       # usuario propio, sin sudo
cd /var/www
sudo git clone https://github.com/TecnoDemo/viatecno-tienda.git viatecno-tienda
sudo chown -R viatecno:www-data viatecno-tienda
cd viatecno-tienda
sudo -u viatecno composer install --no-dev --optimize-autoloader
sudo -u viatecno cp .env.production.example .env    # completar: DB viatecno, APP_URL, tokens NUEVOS
sudo -u viatecno php artisan key:generate
sudo -u viatecno php artisan migrate --force
sudo -u viatecno php artisan storage:link
# Assets: buildear LOCAL (npm run build) y subir public/build (no instalar Node en el VPS)
sudo -u viatecno php artisan config:cache && sudo -u viatecno php artisan route:cache && sudo -u viatecno php artisan view:cache
sudo chmod -R ug+rwx storage bootstrap/cache
```

- **PHP-FPM**: crear pool `/etc/php/8.x/fpm/pool.d/viatecno.conf` (user/group `viatecno`,
  socket propio `/run/php/php-viatecno.sock`) y `systemctl reload php8.x-fpm` (reload, no restart).
- **Nginx**: server block NUEVO `server_name viatecno.com.ar www.viatecno.com.ar;`
  root `/var/www/viatecno-tienda/public`, fastcgi al socket `viatecno`. `nginx -t` SIEMPRE
  antes de `systemctl reload nginx`.
- **Cron** (crontab del usuario `viatecno`): `* * * * * cd /var/www/viatecno-tienda && php artisan schedule:run`.

## 5. Dominio `viatecno.com.ar` + SSL

Hoy apunta a la tienda vieja (Rubicom). **Probar TODO en un host temporal ANTES del cutover**
(p. ej. subdominio `piloto.viatecno.com.ar` → IP del VPS, o /etc/hosts local):

1. NIC.ar: registro **A** `@` y `www` → IP del VPS (o primero solo `piloto`).
2. `sudo certbot --nginx -d viatecno.com.ar -d www.viatecno.com.ar` (agrega cert nuevo;
   no toca los de Tecnocel).
3. Con el piloto aprobado por Federico/Lucas: cutover del `@`/`www`.

## 6. Mercado Pago (requiere el sitio público)

- Cargar en el panel (/gestion/contenido → Pagos): Public Key, Access Token (primero TEST),
  secret del webhook, y prender el módulo.
- En el panel de MP: dar de alta el webhook `https://viatecno.com.ar/api/webhooks/mercadopago`
  (evento payments). El secret que muestra MP va al ajuste `mercadopago_webhook_secret`.
- Probar el circuito completo en sandbox (pago aprobado → pedido Pagado vía webhook)
  ANTES de pasar credenciales productivas.

## 7. Checklist de producción Via Tecno

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` NUEVA.
- [ ] `APP_URL=https://viatecno.com.ar`.
- [ ] `TANGO_WRITE_ENABLED=false`.
- [ ] `AGENTE_LAN_TOKEN` NUEVO (no el de Tecnocel, no el del piloto).
- [ ] DB `viatecno` migrada; catálogo cargado vía agente (`export-productos.ps1` + sync)
      y `SpecsSeeder` (fichas) corrido.
- [ ] Fotos: copiar `storage/app/public/productos` desde la PC de dev (no están en git)
      o re-correr `fotos:desde-fuentes`.
- [ ] HTTPS + `SESSION_SECURE_COOKIE=true`.
- [ ] `trustProxies` pineado (no `'*'`).
- [ ] Deshabilitar cliente de prueba 99999 (`ClientePruebaSeeder` no corre en prod, pero
      verificar que no viajó en un dump) y cambiar la clave del staff seed.
- [ ] Backups: dump diario de la MySQL `viatecno` + las fotos (endpoint agente/backup ya existe).
- [ ] Legal: textos T&C/privacidad validados por abogado; CUIT + URL Data Fiscal cargados.
- [ ] Re-auditar seguridad sobre la topología real (headers, HSTS, CSP) — pendiente heredado.
- [ ] Verificar que la web de TECNOCEL sigue OK después de cada paso que toque nginx/php-fpm.

## 8. Actualizaciones

```bash
cd /var/www/viatecno-tienda
sudo -u viatecno php artisan down
sudo -u viatecno git pull
sudo -u viatecno composer install --no-dev --optimize-autoloader
sudo -u viatecno php artisan migrate --force
sudo -u viatecno php artisan config:cache && sudo -u viatecno php artisan route:cache && sudo -u viatecno php artisan view:cache
sudo -u viatecno php artisan up
```
