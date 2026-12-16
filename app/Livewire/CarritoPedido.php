<?php

namespace App\Livewire;

use App\Models\Cliente;
use App\Support\Carrito;
use App\Support\Pedidos;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

// Página del pedido (carrito). Ver/editar/quitar líneas, confirmar el pedido
// (lo persiste como "solicitud sujeta a confirmación") → Mis pedidos (Fase C).
class CarritoPedido extends Component
{
    public string $cuponInput = '';
    public string $cuponError = '';

    /** Circuito de compra (CLIENTES.md): método de pago + nota al confirmar. */
    public string $metodoPago = 'transferencia';
    public string $nota = '';

    /** Envío (retail): método + dirección si es a domicilio. El costo se ve ANTES de confirmar. */
    public string $envioMetodo = 'retiro';
    public string $envioDireccion = '';
    public string $envioCp = '';

    /** DNI: solo se pide cuando el total llega al monto de identificación de ARCA. */
    public string $dni = '';

    /** Aceptación del cartel de condiciones (obligatoria cuando las reservas están activas). */
    public bool $aceptaCondiciones = false;

    /** Métodos de pago disponibles para este cliente (cuenta corriente solo si el staff se la habilitó). */
    public function metodosDisponibles(): array
    {
        $metodos = \App\Models\Pedido::METODOS_PAGO;
        $cliente = Auth::user();
        if (! ($cliente && $cliente->tieneCuentaCorriente())) {
            unset($metodos['cuenta_corriente']);
        }
        // Checkout online solo con el módulo prendido y credenciales cargadas.
        if (! \App\Support\MercadoPago::habilitado()) {
            unset($metodos['mercadopago']);
        }

        return $metodos;
    }

    /** Aplica un cupón al carrito (valida código, vigencia y monto mínimo). */
    public function aplicarCupon(): void
    {
        $this->cuponError = '';
        $codigo = trim($this->cuponInput);
        if ($codigo === '') {
            return;
        }

        $cupon = \App\Models\Cupon::buscar($codigo);
        if (! $cupon) {
            $this->cuponError = 'Ese cupón no existe.';
            return;
        }
        if ($motivo = $cupon->motivoNoAplica(Carrito::total())) {
            $this->cuponError = $motivo;
            return;
        }

        Carrito::aplicarCupon($cupon->codigo);
        $this->cuponInput = '';
    }

    public function quitarCupon(): void
    {
        Carrito::quitarCupon();
        $this->cuponError = '';
    }

    /** Confirma el pedido: lo persiste con precio/dólar congelados y vacía el carrito. */
    public function confirmar()
    {
        /** @var Cliente $cliente */
        $cliente = Auth::user();
        if (! $cliente) {
            return $this->redirect(route('login'), navigate: true);
        }

        // Método de pago: solo uno de los habilitados para este cliente (no confiar en el front).
        if (! array_key_exists($this->metodoPago, $this->metodosDisponibles())) {
            $this->metodoPago = 'transferencia';
        }

        // Envío: método habilitado y, si es entrega, dirección obligatoria.
        if (! \App\Support\Envios::esValido($this->envioMetodo)) {
            $this->envioMetodo = 'retiro';
        }
        if (\App\Support\Envios::requiereDireccion($this->envioMetodo) && trim($this->envioDireccion) === '') {
            $this->addError('envioDireccion', 'Contanos a qué dirección enviamos tu pedido.');
            return;
        }

        // DNI: obligatorio desde el monto de identificación de ARCA (se revalida en Pedidos::confirmar).
        $resumen = \App\Support\Carrito::resumen();
        $totalEstimado = (int) $resumen['total'] + \App\Support\Envios::costo($this->envioMetodo, (int) $resumen['subtotal'], (bool) $resumen['envio_gratis']);
        if (Pedidos::requiereDni($totalEstimado) && Pedidos::normalizarDni($this->dni) === null) {
            $this->addError('dni', 'Para compras de este monto necesitamos tu DNI (7 u 8 números) para la factura.');
            return;
        }

        // Con reservas activas, exigir la aceptación de las condiciones antes de enviar.
        if (\App\Support\Reservas::activo() && ! $this->aceptaCondiciones) {
            $this->addError('aceptaCondiciones', 'Para enviar tu pedido, primero leé y aceptá las condiciones.');
            return;
        }

        try {
            $pedido = Pedidos::confirmar($cliente, $this->metodoPago, $this->nota, $this->aceptaCondiciones, [
                'metodo'    => $this->envioMetodo,
                'direccion' => $this->envioDireccion,
                'cp'        => $this->envioCp,
                'dni'       => $this->dni,
            ]);
        } catch (\App\Exceptions\StockInsuficiente $e) {
            // Otro cliente reservó algún artículo entre que armó el carrito y lo envió.
            session()->flash('pedido_stock', $e->agotados);
            $this->dispatch('carrito-actualizado');
            return;
        }

        if (! $pedido) {
            return;   // carrito vacío
        }

        $this->dispatch('carrito-actualizado');
        session()->flash('pedido_confirmado', $pedido->numero);

        // Pago online: crear la preferencia y mandarlo DERECHO a Mercado Pago.
        // Si MP falla, el pedido ya existe: se reintenta desde Mis pedidos.
        if ($pedido->metodo_pago === 'mercadopago' && \App\Support\MercadoPago::habilitado()) {
            $initPoint = \App\Support\MercadoPago::crearPreferencia($pedido);
            if ($initPoint) {
                return $this->redirect($initPoint);   // externo, sin wire:navigate
            }
            session()->flash('mp_error', 'No pudimos iniciar el pago online. Podés pagarlo desde Mis pedidos.');
        }

        return $this->redirect(route('mis-pedidos'), navigate: true);
    }

    public function incrementar(string $codigo, string $variante = ''): void
    {
        // Revalida que el producto siga publicable (pudo despublicarse / quedar sin
        // stock desde que entró al carrito) — igual que ManejaCarrito::agregar.
        if (! \App\Models\Producto::publicable()->where('codigo', $codigo)->exists()) {
            return;
        }
        Carrito::agregar($codigo, 1, $variante);
        $this->dispatch('carrito-actualizado');
    }

    public function decrementar(string $codigo, string $variante = ''): void
    {
        $actual = Carrito::cantidad($codigo, $variante);
        Carrito::establecer($codigo, $actual - 1, $variante);
        $this->dispatch('carrito-actualizado');
    }

    public function quitar(string $codigo, string $variante = ''): void
    {
        Carrito::quitar($codigo, $variante);
        $this->dispatch('carrito-actualizado');
    }

    public function vaciar(): void
    {
        Carrito::vaciar();
        $this->dispatch('carrito-actualizado');
    }

    public function render()
    {
        $lineas = Carrito::lineas();

        // Fase 4 — disponibilidad en vivo: con las reservas activas, revisamos en cada
        // refresco (wire:poll) si algún artículo del carrito se quedó sin stock suficiente
        // (otro cliente lo reservó) para avisarle ANTES de que intente enviar el pedido.
        $agotadosCarrito = [];
        if (\App\Support\Reservas::activo()) {
            foreach ($lineas as $l) {
                $p = $l['producto'];
                if (! $p->web_only && $p->disponible() < (int) $l['cantidad']) {
                    $agotadosCarrito[] = [
                        'nombre'     => $p->nombreCompleto(),
                        'disponible' => $p->disponible(),
                        'cantidad'   => (int) $l['cantidad'],
                    ];
                }
            }
        }

        // Costo de envío EN VIVO según método elegido y subtotal (regla B2C: sin sorpresas).
        $resumen = Carrito::resumen();
        $envioCosto = \App\Support\Envios::costo($this->envioMetodo, (int) $resumen['subtotal'], (bool) $resumen['envio_gratis']);

        return view('livewire.carrito-pedido', [
            'lineas'  => $lineas,
            'agotadosCarrito' => $agotadosCarrito,
            'total'   => Carrito::total(),
            'resumen' => $resumen,
            'envioMetodos' => \App\Support\Envios::metodos(),
            'envioCosto'   => $envioCosto,
            'totalConEnvio' => (int) $resumen['total'] + $envioCosto,
            'pideDni'       => Pedidos::requiereDni((int) $resumen['total'] + $envioCosto),
            'saldoPendiente' => Auth::check() ? \App\Support\CuentaCorriente::saldo(Auth::user()->cod_client) : 0,
            'monedaSaldo' => Auth::check() ? \App\Support\CuentaCorriente::moneda(Auth::user()->cod_client) : 'ARS',
            'reservasActivas' => \App\Support\Reservas::activo(),
            'condicionesTitulo' => \App\Support\Ajustes::get('condiciones_titulo', 'Cómo funciona tu pedido'),
            'condicionesTexto' => \App\Support\Ajustes::get('condiciones_texto', ''),
        ]);
    }
}
