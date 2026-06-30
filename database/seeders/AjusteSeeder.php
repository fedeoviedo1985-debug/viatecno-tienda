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
        ['empresa_direccion', 'text', 'empresa', 'Dirección', 'Mar del Plata, Bs. As. (completar)', null],
        ['empresa_telefono', 'text', 'empresa', 'Teléfono fijo', '', null],
        ['empresa_whatsapp', 'text', 'empresa', 'WhatsApp (mostrado)', '223 530-0130', 'Cómo se ve el número en pantalla.'],
        ['empresa_whatsapp_link', 'text', 'empresa', 'WhatsApp (link)', '5492235300130', 'Solo números, con código de país (54 9...).'],
        ['empresa_email', 'text', 'empresa', 'E-mail', 'viatecno@hotmail.com.ar', null],
        ['empresa_tagline', 'textarea', 'empresa', 'Frase institucional', 'Tecnología y accesorios. Venta minorista en Mar del Plata, con envíos a todo el país.', 'Aparece en el pie de página.'],

        // --- Barra superior (anuncio editable + on/off) ---
        ['barra_texto', 'text', 'barra', 'Texto del anuncio', 'Tecnología y accesorios · Mar del Plata, Argentina', 'Aparece a la izquierda de la barra superior.'],
        ['barra_activa', 'bool', 'barra', 'Mostrar anuncio', '1', 'El dólar y el WhatsApp siguen visibles igual.'],

        // --- Módulos (se prenden cuando estén listos) ---
        ['modulo_mercadopago', 'bool', 'modulos', 'Pago con Mercado Pago', '0', 'Próximamente. Dejar apagado hasta integrarlo.'],
        ['modulo_arca', 'bool', 'modulos', 'Pago con Arca', '0', 'Próximamente. Dejar apagado hasta integrarlo.'],

        // --- Sobre nosotros (sección institucional en la home) ---
        ['institucional_activo', 'bool', 'institucional', 'Mostrar sección', '1', 'Bloque "Sobre nosotros" en la página de inicio.'],
        ['institucional_titulo', 'text', 'institucional', 'Título', 'Sobre nosotros', null],
        ['institucional_texto', 'textarea', 'institucional', 'Texto', 'En Via Tecno vendemos tecnología y accesorios: fundas, vidrios, cables, cargadores, audio, gaming, computación y mucho más. Desde Mar del Plata, con envíos a todo el país, retiro en local y atención personalizada.', null],

        // --- Popup / aviso (promos, envío bonificado, novedades). Se muestra una vez por visita. ---
        ['popup_activo', 'bool', 'popup', 'Mostrar popup', '0', 'Aviso emergente en la página de inicio.'],
        ['popup_titulo', 'text', 'popup', 'Título', '¡Envío bonificado!', null],
        ['popup_mensaje', 'textarea', 'popup', 'Mensaje', 'Por compras mayores a cierto monto, el envío corre por nuestra cuenta. Consultá con tu vendedor.', null],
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
