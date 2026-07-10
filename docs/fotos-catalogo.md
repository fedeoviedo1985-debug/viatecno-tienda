# Fotos del catálogo — guía operativa

Cómo ponerle fotos al catálogo de Via Tecno **rindiendo el máximo por foto sacada**.
Pensado para quien hace el trabajo de cámara (Federico / quien gestione productos).

Tango **no** tiene fotos: la web es el repositorio de imágenes. Hay **dos vías**, y el
catálogo las combina automáticamente.

---

## De dónde salen las fotos (orden de prioridad que usa la web)

Para cada producto, la tarjeta muestra la primera que encuentre:

1. **Foto propia del producto** (campo `foto`). Es la que baja el scraping de fuentes
   oficiales — `php artisan fotos:desde-fuentes`. Ya cubre ~90 productos de marca
   (JBL, Xiaomi, Logitech…). No requiere trabajo manual.
2. **Biblioteca por color** (tabla `fotos_color`). Una foto de **(rubro, color)** se
   reusa en TODOS los modelos de ese rubro con ese color. Es la vía para el grueso del
   catálogo — fundas, vidrios, agendas: ~3.000 productos genéricos que no existen en
   internet y hay que fotografiar.
3. Si no hay ninguna: placeholder (ícono de la categoría).

> Por eso las marcas ya tienen foto sin esfuerzo, y el trabajo de cámara se concentra
> en las fundas/vidrios/accesorios genéricos, que es donde la biblioteca por color rinde.

---

## La idea clave: UNA foto cubre MUCHOS productos

Una funda "Silicone Case Negro" es visualmente la misma para el iPhone 15, el A54, el
Moto G23… Sacás **una** foto del silicone case negro y la web la muestra en los ~200
modelos de ese rubro en color negro. Por eso conviene fotografiar **por rubro + color**,
no producto por producto.

Y hay un atajo más: desde un color **base** (uno saturado, ej. rojo o azul), la web
**genera automáticamente** las variantes de los demás colores no-neutros (recoloreo, sin
IA). Sacás la foto roja, apretás un botón, y salen la verde, la fucsia, la violeta…

Los colores **neutros** (negro, blanco, gris, transparente) **no** se recolorean bien:
esos hay que sacarlos aparte.

---

## Por dónde empezar: la lista priorizada

```bash
php artisan fotos:shot-list
# o solo lo que falta:
php artisan fotos:shot-list --faltantes
```

Genera `database/seeders/data/fotos-shot-list.csv` (abrible en Excel), ordenado por
**impacto** (stock × precio): arriba, los rubros que más plata mueven. Por cada rubro y
color te dice:

- **cubre_productos**: a cuántos productos publicables les pone foto esa toma.
- **rol**:
  - `BASE (sacar esta; genera las demás por recoloreo)` → sacá esta sí o sí.
  - `NEUTRO (sacar aparte: no se recolorea)` → negro/blanco/gris, foto propia.
  - `se genera desde la BASE` → NO hace falta fotografiarla; sale del recoloreo.
- **ya_tiene_foto**: si ya está cargada en la biblioteca.

Regla práctica: por cada rubro, sacás **la BASE + los NEUTROS**. Con eso cubrís todos
sus colores. Arrancá por prioridad 1 y bajá.

---

## Cómo cargarlas: `/gestion/fotos-color`

(Requiere estar logueado como staff con permiso de productos.)

1. **Elegí el rubro** (buscador arriba). Ves sus colores y sus modelos.
2. **Subí la foto del color BASE**: click en el color → subir imagen (JPG/PNG/WebP,
   hasta 6 MB; se optimiza sola a WebP). Nivel **rubro** = cubre todos los modelos.
3. **Generá las variantes**: botón "Generar variantes de color" → preview de los colores
   que salen del recoloreo → destildá los que no convenzan → **Confirmar**. Listo, todos
   esos colores quedan con foto.
4. **Sacá los NEUTROS aparte** (negro/blanco/gris): misma pantalla, subís cada uno.
5. **Editor** (opcional, ícono de lápiz sobre una foto cargada): fondo blanco o
   transparente, recorte/encuadre y realce, con preview antes de guardar. No destructivo.

**Foto puntual por modelo**: si un modelo es físicamente distinto del resto del rubro
(típico en cables o combos), cargás la foto a nivel **modelo** (grupo) y esa le gana a
la del rubro solo para ese modelo.

---

## Cómo sacar las fotos (para que queden parejas)

- **Fondo blanco liso** (o el editor lo blanquea después).
- **Encuadre cuadrado** y producto centrado (las tarjetas son cuadradas; el editor
  recorta si hace falta).
- Buena luz difusa, sin sombras duras ni reflejos.
- Mínimo ~800 px de lado (idealmente 1200+); la web reescala a 1600 px máx.
- Para el color BASE del recoloreo, elegí una foto **nítida y bien iluminada** de un
  color **saturado** (rojo/azul/verde funcionan mejor que un pastel).

---

## Comandos de referencia

| Comando | Qué hace |
|---|---|
| `php artisan fotos:shot-list` | Lista priorizada de qué fotografiar (CSV). |
| `php artisan fotos:shot-list --faltantes` | Solo rubros sin foto completa. |
| `php artisan fotos:desde-fuentes` | Baja fotos oficiales de productos con ficha técnica (automático). |

Las fotos viven en `storage/app/public/` (fuera de git). En el deploy: copiar esa
carpeta o re-correr los comandos. El endpoint del agente `/api/agente/backup-fotos` ya
las respalda a la LAN.
