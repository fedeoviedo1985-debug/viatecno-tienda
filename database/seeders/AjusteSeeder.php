<?php

namespace Database\Seeders;

use App\Models\Ajuste;
use Illuminate\Database\Seeder;

// Siembra los ajustes editables con sus valores iniciales (los que hoy estaban
// hardcodeados en el layout). Idempotente: refresca la estructura (etiqueta/tipo/
// grupo/orden) pero NO pisa el 'valor' que el admin ya haya editado.
class AjusteSeeder extends Seeder
{
    /** [clave, tipo, grupo, etiqueta, valor inicial, ayuda] */
    private const DEFINICIONES = [
        // --- Datos de la empresa ---
        ['empresa_razon_social', 'text', 'empresa', 'Razón social', 'VIA MI FLOR NATAL SRL', 'Aparece en el pie y los comprobantes.'],
        ['empresa_cuit', 'text', 'empresa', 'CUIT', '', 'CUIT de la razón social (para pie / Data Fiscal).'],
        ['empresa_direccion', 'text', 'empresa', 'Dirección', 'Mar del Plata, Bs. As. (completar)', null],
        ['empresa_horarios', 'textarea', 'empresa', 'Horarios de atención', '', 'Ej.: Lun a Vie 9 a 18 hs · Sáb 9 a 13 hs.'],
        ['empresa_telefono', 'text', 'empresa', 'Teléfono fijo', '', null],
        ['empresa_whatsapp', 'text', 'empresa', 'WhatsApp (mostrado)', '223 530-0130', 'Cómo se ve el número en pantalla.'],
        ['empresa_whatsapp_link', 'text', 'empresa', 'WhatsApp (link)', '5492235300130', 'Solo números, con código de país (54 9...).'],
        ['empresa_email', 'text', 'empresa', 'E-mail', 'viatecno@hotmail.com.ar', null],
        ['empresa_tagline', 'textarea', 'empresa', 'Frase institucional', 'Tecnología y accesorios. Venta minorista en Mar del Plata, con envíos a todo el país.', 'Aparece en el pie de página.'],

        // --- Medios de pago + Mercado Pago (credenciales que carga Federico a mano) ---
        ['pago_efectivo_activo', 'bool', 'pagos', 'Efectivo / retiro en local', '1', 'Pago en efectivo al retirar el pedido.'],
        ['pago_transferencia_activo', 'bool', 'pagos', 'Transferencia bancaria', '1', 'Mostrar datos de cuenta para transferir (se cargan en Transferencias).'],
        ['modulo_mercadopago', 'bool', 'pagos', 'Mercado Pago (checkout online)', '0', 'Prendelo cuando estén cargadas las credenciales de abajo.'],
        ['mercadopago_public_key', 'text', 'pagos', 'Mercado Pago · Public Key', '', 'Mercado Pago → Tu negocio → Credenciales.'],
        ['mercadopago_access_token', 'secret', 'pagos', 'Mercado Pago · Access Token', '', 'Credencial PRIVADA. No la compartas.'],
        ['mercadopago_produccion', 'bool', 'pagos', 'Mercado Pago en producción', '0', 'Apagado = modo prueba (sandbox).'],
        ['mercadopago_webhook_secret', 'secret', 'pagos', 'Mercado Pago · Secret del webhook', '', 'Panel MP → Webhooks → Clave secreta. Sin esto NO se aceptan notificaciones de pago.'],

        // --- Facturación electrónica (Arca / AFIP) — definir con el contador ---
        ['modulo_arca', 'bool', 'fiscal', 'Facturación electrónica (Arca/AFIP)', '0', 'Prendela cuando esté todo configurado con el contador.'],
        ['arca_cuit', 'text', 'fiscal', 'Arca · CUIT emisor', '', 'CUIT de VIA MI FLOR NATAL SRL.'],
        ['arca_punto_venta', 'text', 'fiscal', 'Arca · Punto de venta', '', 'N° de punto de venta habilitado para web service.'],
        ['arca_tipo_comprobante', 'text', 'fiscal', 'Arca · Comprobante por defecto', 'Factura B', 'Ej.: Factura B, Ticket. Definir con el contador.'],
        ['arca_certificado', 'secret', 'fiscal', 'Arca · Certificado (.crt/.pem)', '', 'Contenido o ruta del certificado. Definir con el contador.'],
        ['arca_clave_privada', 'secret', 'fiscal', 'Arca · Clave privada (.key)', '', 'Credencial PRIVADA.'],
        ['arca_produccion', 'bool', 'fiscal', 'Arca en producción', '0', 'Apagado = homologación (pruebas).'],

        // --- Envíos ---
        ['envio_domicilio_activo', 'bool', 'envios', 'Envío a domicilio', '1', 'Con costo según zona / código postal.'],
        ['envio_domicilio_costo', 'text', 'envios', 'Costo del envío a domicilio ($)', '', 'Costo fijo v1 (zonas por CP más adelante). Vacío = $0.'],
        ['envio_domicilio_a_coordinar', 'bool', 'envios', 'Envío a domicilio: lo paga el cliente al repartidor', '1', 'Prendido = la web NO cobra el envío (no entra en el pago ni en la factura); el cliente le paga al repartidor. Apagado = se cobra el costo de abajo en el checkout.'],
        ['envio_domicilio_texto', 'textarea', 'envios', 'Envío a domicilio · aclaración', 'El envío lo abonás al repartidor al recibir. Te contactamos por WhatsApp para coordinar.', 'Lo que ve el cliente al elegir envío a domicilio cuando lo paga al repartidor.'],
        ['envio_retiro_activo', 'bool', 'envios', 'Retiro en local', '1', 'El cliente retira en el local.'],
        ['envio_gratis_activo', 'bool', 'envios', 'Envío gratis desde un monto', '0', 'Activá y completá el monto de abajo.'],
        ['envio_gratis_monto', 'text', 'envios', 'Monto para envío gratis ($)', '', 'Desde este total de compra el envío es gratis.'],
        ['envio_cadeteria_activo', 'bool', 'envios', 'Cadetería propia (zona limitada)', '0', 'Entrega con cadete en zona acotada.'],
        ['envio_cadeteria_costo', 'text', 'envios', 'Costo de la cadetería ($)', '', 'Vacío = $0.'],
        ['envio_interior_activo', 'bool', 'envios', 'Envío al interior del país', '0', 'A coordinar: el flete no se cobra online, se arregla por WhatsApp.'],
        ['envio_interior_texto', 'textarea', 'envios', 'Envío al interior · aclaración', 'Bonificamos la moto hasta el transporte desde $50.000. La encomienda la abonás al recibir, según destino (Andreani, Correo o micro). Coordinamos por WhatsApp.', 'Lo que ve el cliente al elegir "envío al interior".'],

        // --- Catalogo: selector de modelo para el vidrio generico ---
        ['selector_vidrio_activo', 'bool', 'catalogo', 'Selector de modelo en el vidrio generico', '1', 'El vidrio templado generico muestra un selector Marca -> Modelo (obligatorio) y el modelo elegido llega en el pedido.'],
        ['selector_vidrio_codigo', 'text', 'catalogo', 'Codigo del articulo con selector', '0000000000001', 'Codigo del vidrio generico en Tango. No lo cambies salvo que sepas lo que haces.'],
        ['selector_vidrio_modelos', 'textarea', 'catalogo', 'Modelos del selector (una marca por linea)', "Samsung: A03, A04, A04S, A04E, A05, A05S, A06, A07, A8, A11, A12, A13, A14, A15, A16, A17, A21S, A22 5G, A23, A24, A25, A26, A27, A30S / A50, A40, A31, A32, A33, A34, A35, A36, A37, A51, A52, A53, A54, A55, A56, S20 FE, S21 FE, S22 FE, S23 FE, S24 FE, S25 FE, S22, S22 Plus, S23, S23 Plus, S24, S24 Plus, S24 Ultra, S25, S25 Ultra\niPhone: 6 Plus, 6S Plus, 7, 8, 7 Plus, 8 Plus, XR, X, XS, XS Max, 11, 11 Pro, 11 Pro Max, 12, 12 Pro, 12 Mini, 12 Pro Max, 13, 13 Pro, 13 Mini, 13 Pro Max, 14, 14 Pro, 14 Plus, 14 Pro Max, 15, 15 Pro, 15 Plus, 15 Pro Max, 16, 16 Pro, 16 Pro Max, 16 E, 16 Plus, 17, 17 E, 17 Air, 17 Pro, 17 Pro Max\nMotorola: E6, E13, E14, E15, E20, E22, E40, G5 Plus, G10, G20, G30, G60S, G52, G04, G14, G24, G24 Power, G05, G15, G35, G75, G06, G56, G86, Edge 30, Edge 30 Pro, Edge 30 Neo\nXiaomi: A2 Lite, A3, A3X, Redmi 10C, Redmi 12C, Redmi 13C, Redmi 14C, Redmi 15C, Poco M7 Pro, Poco F7, Note 9S, Note 11, Note 14, Poco C75, Xiaomi 14, Xiaomi 14 T, Xiaomi 14 T Pro", 'Formato "Marca: modelo, modelo, ...". El cliente ve "Marca modelo" (ej. iPhone 13). Agrega o saca modelos cuando quieras.'],

        // --- Legal retail (B2C) — BORRADORES a validar con abogado antes de publicar ---
        ['legal_terminos', 'textarea', 'legal', 'Términos y condiciones', "BORRADOR — validar con abogado antes de publicar.\n\nCondiciones de venta de VIA MI FLOR NATAL SRL (\"Via Tecno\").\n\n1. Los precios están expresados en pesos argentinos e incluyen IVA.\n2. Los pedidos son solicitudes sujetas a confirmación de stock.\n3. Derecho de revocación: podés arrepentirte de la compra dentro de los 10 días corridos de recibida (Ley 24.240 art. 34; Res. 424/2020), usando el Botón de Arrepentimiento del sitio, sin costo alguno.\n4. Garantía legal: los productos nuevos tienen garantía legal de 6 meses (Ley 24.240 art. 11), sin perjuicio de la garantía del fabricante cuando sea mayor.\n5. Los productos publicados como réplicas o alternativos se identifican como tales.\n6. Defensa del Consumidor: para reclamos, dirigirse a la autoridad de aplicación local o a la Ventanilla Única Federal de Defensa del Consumidor.", 'Se muestra en /terminos. Validar con abogado.'],
        ['legal_privacidad', 'textarea', 'legal', 'Política de privacidad', "BORRADOR — validar con abogado antes de publicar.\n\nVIA MI FLOR NATAL SRL trata los datos personales conforme a la Ley 25.326 de Protección de Datos Personales.\n\n1. Los datos que cargás al registrarte (nombre, email, teléfono, dirección) se usan solo para gestionar tus pedidos y comunicaciones de la tienda.\n2. No vendemos ni cedemos tus datos a terceros, salvo los necesarios para procesar el pago (Mercado Pago) y el envío.\n3. Podés pedir el acceso, la rectificación o la supresión de tus datos escribiendo al email de contacto del pie de página.\n4. La AGENCIA DE ACCESO A LA INFORMACIÓN PÚBLICA, en su carácter de Órgano de Control de la Ley 25.326, tiene la atribución de atender las denuncias y reclamos que interpongan quienes resulten afectados en sus derechos.", 'Se muestra en /privacidad. Validar con abogado.'],
        ['legal_datafiscal_url', 'text', 'legal', 'Data Fiscal (link del QR de ARCA/AFIP)', '', 'URL del formulario 960/D que te da ARCA. Con esto aparece el logo Data Fiscal en el pie.'],

        // --- Redes sociales ---
        ['redes_instagram', 'text', 'redes', 'Instagram (link)', 'https://instagram.com/via.tecno', null],
        ['redes_facebook', 'text', 'redes', 'Facebook (link)', '', null],

        // --- Personalización (mostrar/ocultar secciones de la web) ---
        ['mostrar_menu_categorias', 'bool', 'personalizacion', 'Mostrar menú de categorías', '1', 'La barra de categorías debajo del header.'],
        ['mostrar_categorias_home', 'bool', 'personalizacion', 'Mostrar grilla de categorías en la home', '1', null],

        // --- Sobre nosotros (sección institucional en la home) ---
        ['institucional_activo', 'bool', 'institucional', 'Mostrar sección', '1', 'Bloque "Sobre nosotros" en la página de inicio.'],
        ['institucional_titulo', 'text', 'institucional', 'Título', 'Sobre nosotros', null],
        ['institucional_texto', 'textarea', 'institucional', 'Texto', 'En Via Tecno vendemos tecnología y accesorios: fundas, vidrios, cables, cargadores, audio, gaming, computación y mucho más. Desde Mar del Plata, con envíos a todo el país, retiro en local y atención personalizada.', null],

        // --- Popup / aviso (promos, envío bonificado, novedades). Se muestra una vez por visita. ---
        ['popup_activo', 'bool', 'popup', 'Mostrar popup', '0', 'Aviso emergente en la página de inicio.'],
        ['popup_titulo', 'text', 'popup', 'Título', '¡Envío bonificado!', null],
        ['popup_mensaje', 'textarea', 'popup', 'Mensaje', 'Por compras mayores a cierto monto, el envío corre por nuestra cuenta. Consultá por WhatsApp.', null],
        ['popup_imagen', 'imagen', 'popup', 'Imagen (opcional)', null, 'Se muestra arriba del texto. Se optimiza sola.'],
        ['popup_boton_texto', 'text', 'popup', 'Texto del botón', 'Ver productos', 'Dejalo vacío para no mostrar botón.'],
        ['popup_boton_link', 'text', 'popup', 'Link del botón', '/productos', 'A dónde lleva el botón (ej. /productos).'],

        // --- Devoluciones / RMA (plazos y topes editables, anti-abuso) ---
        ['devoluciones_activo', 'bool', 'devoluciones', 'Aceptar devoluciones', '1', 'Habilita que los clientes soliciten devoluciones desde la web.'],
        ['devoluciones_plazo_error_dias', 'text', 'devoluciones', 'Plazo por error de pedido (días)', '15', 'Días desde la factura para reclamar un pedido equivocado o incompleto.'],
        ['devoluciones_plazo_garantia_dias', 'text', 'devoluciones', 'Plazo por falla / garantía (días)', '180', 'Días desde la factura para reclamar una falla. 180 = 6 meses.'],
        ['devoluciones_max_abiertas', 'text', 'devoluciones', 'Máx. reclamos abiertos por cliente', '5', 'Solicitudes sin resolver por cliente (anti-abuso). 0 = sin límite.'],
        ['devoluciones_rubros_no_retornables', 'textarea', 'devoluciones', 'Rubros no retornables', '', 'Lista separada por comas (parte del rubro/descripción). Esos productos no se pueden devolver.'],

        // --- Reservas de stock (interruptor maestro + cartel de condiciones del checkout) ---
        ['reservas_stock_activo', 'bool', 'reservas', 'Activar reservas de stock', '0', 'Prender SOLO cuando Tango tenga el stock REAL. Reserva el stock al enviar el pedido (el primero que envía se lo queda), arranca las 48 hs desde "Listo para abonar" y cancela solo los pedidos que vencen sin pago. Apagado = la web funciona como antes.'],
        ['condiciones_titulo', 'text', 'reservas', 'Cartel de condiciones · Título', 'Cómo funciona tu pedido', 'Se muestra antes de enviar el pedido, cuando las reservas están activas.'],
        ['condiciones_texto', 'textarea', 'reservas', 'Cartel de condiciones · Texto', "Tu pedido es una solicitud que confirmamos a la brevedad. Cuando esté listo para abonar te avisamos, y a partir de ahí tenés 48 horas en las que:\n- Te mantenemos el precio congelado al dólar de hoy.\n- Te reservamos el stock.\n\nSi pasado ese plazo el pago no se concretó, liberamos los artículos para otros clientes y podés volver a armar tu pedido cuando quieras.", 'El cliente lo tiene que aceptar para poder enviar el pedido.'],
    ];

    public function run(): void
    {
        foreach (self::DEFINICIONES as $i => [$clave, $tipo, $grupo, $etiqueta, $valor, $ayuda]) {
            $existente = Ajuste::where('clave', $clave)->first();

            $estructura = [
                'tipo' => $tipo, 'grupo' => $grupo, 'etiqueta' => $etiqueta,
                'ayuda' => $ayuda, 'orden' => $i,
            ];

            if ($existente) {
                // No pisar el valor editado por el admin; sí refrescar la estructura.
                $existente->fill($estructura)->save();
            } else {
                Ajuste::create($estructura + ['clave' => $clave, 'valor' => $valor]);
            }
        }
    }
}
