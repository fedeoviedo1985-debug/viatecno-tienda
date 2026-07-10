# Go-live de Via Tecno — qué falta para vender

Checklist consolidado de **todo lo que separa a Via Tecno de cobrarle a un cliente
real**. El paso a paso técnico del deploy está en [`deploy-vps.md`](deploy-vps.md); este
documento es el **estado + los pendientes**, con responsable y qué bloquea qué.

Última actualización: 2026-07-10.

**Leyenda de responsable:** 🟦 Dev (Claude/quien programe) · 🟨 Federico · 🟩 Lucas ·
🟥 Tercero (contador / abogado / Mercado Pago). **Bloqueante** = sin esto no se vende.

---

## Resumen en 30 segundos

La tienda está **funcionalmente completa en código y probada en local**: catálogo real
del Tango con precios en pesos, registro/login/recuperar por email, carrito público,
envíos, checkout de Mercado Pago con webhook verificado, y legal retail (arrepentimiento,
T&C, privacidad, Data Fiscal). Suite en verde (~530 tests).

**Lo que falta NO es código, es puesta en producción y datos:** deployar al VPS (el
webhook de MP necesita URL pública, si no los pagos no se confirman), configurar el envío
de mails, cargar credenciales/datos reales, y cerrar factura y textos legales con
contador y abogado. Detalle abajo.

**Camino crítico para el primer cobro real:** Deploy VPS → SMTP → credenciales MP + alta
del webhook → prueba en sandbox → datos de Federico → piloto → cutover del dominio.

---

## 1. BLOQUEANTES — sin esto no se puede cobrar

- [ ] **Deploy al VPS** 🟦🟨 — la web tiene que estar online con dominio público y HTTPS.
  El webhook de Mercado Pago **no puede notificar a `127.0.0.1`**: sin sitio público, un
  pago se inicia pero nunca se marca "pagado". Runbook: `deploy-vps.md`. **Requiere que
  Federico/Lucas den el acceso SSH al VPS** (co-hosteado con Tecnocel — aislamiento
  estricto, ver runbook). *Este es el desbloqueante principal.*
- [ ] **Envío de mails (SMTP real)** 🟦🟨 — hoy `MAIL_MAILER=log` (los mails se escriben a
  un archivo, no se mandan). Sin esto **no llega**: el link de recuperar contraseña, ni
  confirmaciones al cliente. Hace falta un SMTP (el del hosting, o Gmail/SendGrid/Resend)
  y completar `MAIL_*` en el `.env`. Definir la casilla `noreply@viatecno.com.ar`.
- [ ] **Credenciales de Mercado Pago reales** 🟨 — cargar en `/gestion/contenido` → Pagos:
  Public Key, Access Token y el **secret del webhook**, y prender el módulo. Primero las
  de **TEST** para el sandbox, después las productivas.
- [ ] **Alta del webhook en el panel de MP** 🟨 — en Mercado Pago → Webhooks, apuntar a
  `https://viatecno.com.ar/api/webhooks/mercadopago` (evento *payments*). El secret que
  muestra MP va al ajuste `mercadopago_webhook_secret`. Sin esto los pagos no se confirman.
- [ ] **Prueba de pago end-to-end en sandbox** 🟦 — con credenciales de TEST y usuario de
  prueba de MP: confirmar un pedido → pagar → verificar que el webhook lo marca "Pagado".
  Recién con esto verde, pasar a credenciales productivas.

---

## 2. LEGAL / FISCAL — obligatorio para vender a consumidor final (B2C)

- [ ] **Textos de Términos y Condiciones y Privacidad validados por abogado** 🟥🟨 — hoy
  hay BORRADORES cargados (lo dicen en su primera línea), redactados como base. **No son
  asesoramiento legal.** Un abogado los revisa; se editan desde `/gestion/contenido` →
  Legal.
- [ ] **Data Fiscal (ARCA/AFIP)** 🟨 — cargar en el ajuste `legal_datafiscal_url` la URL
  del formulario **960/D** que emite ARCA. Con eso aparece el logo Data Fiscal en el pie
  (obligatorio en el sitio).
- [ ] **CUIT y razón social visibles** 🟨 — cargar `empresa_cuit` (VIA MI FLOR NATAL SRL)
  y dirección real en `/gestion/contenido` → Empresa. Ya se muestran en el pie cuando se
  completan.
- [ ] **Factura electrónica ARCA** 🟥🟨 — **con contador.** No está integrada. El contador
  define punto de venta y tipo de comprobante (Factura B/C). Opción transitoria válida:
  **cobrar por MP y facturar a mano** mientras se integra WSFE — pero definilo con él, no
  lo dejes implícito.
- [x] Botón de arrepentimiento (Res. 424/2020), T&C y privacidad publicables, Data Fiscal
  en el pie: **implementados** (faltan solo los datos/textos de arriba).

---

## 3. DATOS Y DECISIONES DE FEDERICO

- [ ] **Costos de envío reales** 🟨 — en `/gestion/contenido` → Envíos: costo a domicilio,
  cadetería, y el monto de "envío gratis desde $X" si aplica. Hoy están en $0.
- [ ] **Datos bancarios / transferencia** 🟨 — para el método "transferencia" (CBU/alias),
  en el módulo de contenido correspondiente.
- [ ] **Alcance del piloto v1** 🟩🟨 — confirmar con Lucas: ¿se sale con Mercado Pago +
  transferencia, o solo uno? ¿retiro en local únicamente al principio o también envío?
- [ ] **Fotos del catálogo** 🟨 — 82 de 5.587 publicables tienen foto (1,5%). No bloquea el
  deploy, pero **un catálogo sin fotos casi no convierte**. La biblioteca por color está
  lista; la lista priorizada es `php artisan fotos:shot-list` (ver `fotos-catalogo.md`).
  Es trabajo de cámara.
- [ ] **Sync del catálogo en producción** 🟦🟨 — el catálogo del VPS se llena vía el
  **agente LAN** (corre en la LAN de Via Tecno, empuja el export a la web). Para v1 puede
  hacerse una carga inicial manual; el agente automático se configura después. `export-
  productos.ps1` ya está listo; los demás export (clientes/ventas) siguen apuntando a
  Tecnocel — no se usan hasta adaptarlos.

---

## 4. RECOMENDADO antes de escalar (no bloquea el piloto)

- [ ] **Re-auditar seguridad sobre la topología real** 🟦 — headers HSTS/CSP/X-Frame,
  `trustProxies` pineado a la IP del proxy (hoy `'*'`), re-chequeo con HTTPS real. Ver
  §7b de `deploy-vps.md`.
- [ ] **Backups automáticos** 🟦 — dump diario de la MySQL `viatecno` + las fotos. El
  endpoint `/api/agente/backup` y `/api/agente/backup-fotos` ya existen.
- [ ] **Rotar secretos** 🟦🟨 — `APP_KEY` y `AGENTE_LAN_TOKEN` nuevos para prod (no reusar
  los del piloto). Y el **PAT de GitHub** que está en `Contexto.MD` del escritorio sigue
  sin rotar desde el 30/06.
- [ ] **Deshabilitar el cliente de prueba** (99999) y **cambiar la clave del staff seed**
  en producción. El `ClientePruebaSeeder` ya no corre en prod, pero verificar que no viaje
  en un dump.
- [ ] **Escritura de pedidos a Tango (Fase F)** 🟦 — `TangoBridge` aún apunta a bases de
  Tecnocel; NO habilitar hasta adaptarlo. Para v1 la web toma el pedido y se factura
  aparte; la subida automática a Tango es una fase posterior.

---

## 5. Qué NECESITO (Dev) para avanzar

1. **Acceso SSH al VPS** (usuario y clave/llave) — es lo único que me frena para ejecutar
   el deploy. Con eso corro el runbook paso a paso, respetando el aislamiento de Tecnocel.
2. Definición de la **casilla de mail** y su SMTP.
3. Que Federico junte los **datos del bloque 3** (los puede cargar él desde el panel
   después del deploy; no bloquean el deploy en sí).

---

## 6. Secuencia sugerida de go-live

1. **Deploy a un host temporal** (subdominio `piloto.viatecno.com.ar` o IP) — nada
   apuntando al dominio real todavía.
2. Configurar SMTP + credenciales MP de TEST → **prueba de pago en sandbox**.
3. Carga inicial del catálogo (agente o manual) + datos de Federico + textos legales.
4. **Piloto**: Federico/Lucas prueban el circuito completo de compra en el host temporal.
5. Pasar MP a credenciales productivas + **una compra real de prueba** (monto chico).
6. **Cutover**: apuntar `viatecno.com.ar` al VPS (hoy va a la tienda vieja de Rubicom).
   Verificar que la web de Tecnocel en el mismo VPS sigue OK.
7. Post-go-live: fotos, backups automáticos, re-auditoría de seguridad, agente de sync
   programado, factura ARCA con contador.

> **Mínimo vendible (v1):** bloques 1 y 2 completos + costos de envío y datos bancarios
> del bloque 3. Con eso ya se cobra legalmente. Fotos y factura automática pueden ir
> mejorándose en paralelo, pero la factura hay que resolverla con el contador desde el día 1
> (aunque sea manual).
