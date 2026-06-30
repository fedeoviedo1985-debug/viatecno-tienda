# Via Tecno — Tienda online

Tienda de **tecnología y accesorios** (venta **minorista**) para **VIA MI FLOR NATAL SRL** — dominio `viatecno.com.ar`.

Construida sobre el código de la tienda Tecnocel (Laravel 12 + Livewire 3 + Tailwind v4, PHP 8.2, MySQL/SQLite), **rebrandeada a Via Tecno** y con los datos de negocio vaciados a la espera de la integración con el **Tango propio de Via Tecno**.

> ⚠️ **Proyecto EN ADAPTACIÓN.** Tecnocel es mayorista; Via Tecno es minorista. Falta convertir el modelo: registro de clientes retail, Mercado Pago, módulo de envíos, precios con IVA, categorías/atributos de computación, factura electrónica. **La hoja de ruta completa, accesos y claves están en `Contexto.MD` (en el escritorio de la PC donde se generó este repo).**

## Stack
- PHP 8.2 · Laravel 12 · Livewire 3 · Alpine.js · Tailwind CSS v4 (Vite)
- MySQL en producción · SQLite en dev (por defecto)

## Puesta en marcha (dev)

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed   # crea el admin + ajustes; SIN productos (stock vacío)
npm run build                # o: npm run dev
php artisan serve
```

Admin inicial: **`admin@viatecno.com.ar`** / **`viatecno`** (fuerza cambio de clave al primer ingreso).

## Notas
- Colores de marca en `resources/css/app.css`: azul `#0090F0` + naranja `#F4701D` (tomados del logo de Via Tecno). Los tokens se siguen llamando `marca`/`lima` por compatibilidad.
- Convive con la web de Tecnocel en el mismo VPS, **aislada**: otra base de datos, otro vhost de nginx y otro dominio.
- Esta base trae todavía lógica mayorista/Tango de Tecnocel (comisiones, ventas, bases MARCAS/TECNOCEL). Ver `Contexto.MD` para qué se reemplaza.
