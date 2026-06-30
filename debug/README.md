# Herramientas de debug

Para **auto-verificar la UI en un navegador real** (además de `php artisan test`).
Regla del proyecto: usar SIEMPRE la sandbox (tests) + este smoke antes de dar algo por hecho.

## Smoke headless (`smoke.cjs`)

Recorre editar → buscador en vivo → preview de subida a Tango y verifica que todo
funcione, dejando un screenshot en `debug/last-smoke.png`.

### Una sola vez
- `DEBUG_LOGIN_KEY` debe estar en `.env` (clave secreta aleatoria). Ya está generada.
- `npm i -D puppeteer-core` (usa el Chrome instalado del sistema; no descarga nada).

### Cada vez
```bash
# 1) datos de prueba + debug/ids.json (idempotente, nunca en prod)
/c/xampp/php/php.exe artisan db:seed --class=DebugDataSeeder

# 2) servidor de prueba (en otra consola)
/c/xampp/php/php.exe artisan serve --port=8093

# 3) correr el smoke
node debug/smoke.cjs
```

Sale `✅ SMOKE OK` o lista los fallos. Mirá `debug/last-smoke.png` para verlo.

## Login de debug

La ruta `/__debug-login` permite loguear como un usuario del staff para el smoke.
Está **triple-guardada**: solo entorno `local`, solo desde `127.0.0.1`, y solo con la
clave `DEBUG_LOGIN_KEY`. Si la clave no está en `.env`, la ruta ni existe. Segura
incluso si el servidor local queda expuesto.

> `debug/ids.json` y `debug/last-smoke.png` son locales (gitignored).
