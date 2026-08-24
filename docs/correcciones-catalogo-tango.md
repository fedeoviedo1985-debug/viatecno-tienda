# Correcciones a hacer en el maestro de artículos de Tango

Detectadas por los agentes que investigan fichas técnicas. Cada una se verificó contra
la fuente del fabricante o un retailer serio. **La corrección va en Tango**, no en la web:
el sync pisa la descripción y la marca en cada corrida.

## 1. Errores que pueden generar una venta mal vendida (prioridad alta)

| Código / artículo | Qué dice Tango | Qué es en realidad |
|---|---|---|
| AURICULARES JBL TUNE 520C | (sin aclarar) | Es **con cable USB-C**, NO Bluetooth. Publicarlo como inalámbrico = devolución segura. |
| MOUSE XTRIKE GM-510 "4800 DPI" | 4800 DPI | Llega a **6400 DPI**; 4800 es solo un escalón intermedio. Se está subvendiendo. |
| CARGADOR ACER ULTRABOOK "tip 3*1.0" | 3,0 × 1,0 mm | El conector real de los ultrabooks Acer es **3,0 × 1,1 mm**. |
| AURICULARES MULTILASER PULSE PH333 | — | **No tiene micrófono.** Varios revendedores lo publican como manos libres. |
| AURICULARES MOTOROLA EARBUDS 2 / 3 | "Earbuds 2" / "Earbuds 3" | Los modelos reales son **Earbuds 2-S** y **Earbuds 3-S**. Con el nombre corto se confunden con los Moto Buds TWS. |
| POWER BANK KODIAK 3600 mAh | Kodiak 3600 mAh | **No existe.** El único Kodiak de power banks es Outdoor Tech y es de 6000 mAh. Revisar en origen qué es realmente. |
| TECLADO KOLKE KET-1203 | KET-1203 | El nombre comercial completo es **Kolke Delta KET-1203**. |

## 2. Campo `marca` mal cargado (sistemático)

En los lotes revisados **la marca está mal en 6 a 7 de cada 11 artículos**. Marcas reales
cargadas como `otras` o vacías: Logitech, Kingston, Epson, Daihatsu, Skullcandy, Alcatel,
GTC, Mercusys, Dinax, Motorola, JBL, Genius, Razer, SanDisk.
Casos de marca cruzada: Kolke KVC-770 figura GTC · linterna Eveready, pila Philco y combo
Noga figuran "samsung" · DisplayPort Netmak figura KOLKE · parlante karaoke genérico figura KOLKE.

**Consecuencia concreta:** si algún día se quieren filtros por marca o buscador por marca en
la tienda, hoy no hay con qué. No es un problema de la web ni de las fichas: es el ERP.

## 3. Códigos de barras no confiables

Los EAN de 13 dígitos del catálogo **no sirven como clave de búsqueda**: varios están
reasignados a productos totalmente distintos (uno devuelve un desodorante Rexona) y los
códigos internos son inventados. Las fichas se investigan por descripción.

## 4. Descripciones a las que les falta el dato que distingue la variante

Estos NO se pueden fichar desde afuera, por más búsquedas que se hagan. Se resuelven
**mirando la caja en el depósito** (5 minutos) o pidiéndole el dato al proveedor:

- PAD MOUSE RAZER GOLIATHUS CONTROL FISSURE → falta el tamaño (Small/Medium/Large/Extended)
- PAD MOUSE RAZER GOLIATHUS CALL OF DUTY → falta edición y tamaño
- CARGADOR SPIGEN 30W → Spigen tiene 4+ modelos de 30 W
- CARGADOR LENOVO TIPO C "20/15/19/5V" → ese perfil no es PD real de Lenovo (el estándar es 20/15/9/5V); pinta genérico compatible
- CABLE GOLF USB A MICRO ROSA 1MT → Golf tiene varios de 1 m en rosa que difieren en amperaje (1,5 A vs 2 A)
- CABLE HDMI A DVI-D 24+1 1.8MTS → falta marca; varía versión y si el DVI-D es dual link real
- CABLE INTERLOCK PARA FUENTE DE PC → falta largo, sección y certificación IRAM
- CABLE MINIPLUG 3.5 C/MIC → no se sabe si es macho-macho o macho-hembra, ni el largo
- CORREA UNIVERSAL "PARA PUERTO AQUA" → descripción rota, no corresponde a ningún producto real
- SD PRO 9 → ese modelo no existe (hay "SD A9 Pro", que es otro)

## 5. Riesgos comerciales ya señalados

- **Portasube Ringo**: se vende en "modelos surtidos". Publicarlo con un diseño específico es una promesa que no se puede cumplir.
- **Adaptador de enchufe americano**: sin certificación.
- **Cartuchos y tóners alternativos** (GTC): las fichas los declaran "no original" a propósito, para no exponerse.
- **Mojibake en nombres de grupo**: aparecen cosas como `180Âº` en vez de `180º`.
