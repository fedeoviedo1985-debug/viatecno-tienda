<?php

use App\Http\Controllers\ArchivoController;
use App\Http\Controllers\CambiarClaveController;
use App\Http\Controllers\ComprobanteController;
use App\Http\Controllers\InformeController;
use App\Http\Controllers\PedidoExcelController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// DEBUG (smoke headless, debug/smoke.cjs). Login-as para verificar la UI en un
// navegador real. CUÁDRUPLE guardado: solo entorno local, solo desde 127.0.0.1,
// solo con la clave secreta DEBUG_LOGIN_KEY, y SOLO si la request NO viene por un
// proxy/túnel (sin header X-Forwarded-For). Esto último es clave: detrás de un túnel
// (cloudflared/ngrok) la request se ve como 127.0.0.1, así que sin este chequeo la
// puerta quedaría abierta a internet. En producción la ruta directamente NO existe.
if (app()->environment('local') && env('DEBUG_LOGIN_KEY')) {
    Route::get('/__debug-login', function () {
        abort_unless(
            request()->ip() === '127.0.0.1'
                && ! request()->headers->has('X-Forwarded-For')
                && request('k') === env('DEBUG_LOGIN_KEY'),
            404
        );
        $guard = request('guard') === 'web' ? 'web' : 'staff';
        Auth::guard('staff')->logout();
        Auth::guard('web')->logout();
        Auth::guard($guard)->loginUsingId((int) request('u'));

        return redirect(request('to', $guard === 'web' ? '/' : '/gestion'));
    });
}

Route::view('/', 'home')->name('home');

// Archivos PRIVADOS (fotos de evidencia de RMA y de guías de envío). El controller
// chequea pertenencia (cliente dueño o staff con alcance). NO van por /storage
// público porque su nombre era enumerable. Sin auth de ruta: el controller autoriza.
Route::get('/archivo/rma/{rma}/foto/{i}', [ArchivoController::class, 'rmaFoto'])->whereNumber('i')->name('archivo.rma-foto');
Route::get('/archivo/guia/{pedido}', [ArchivoController::class, 'guiaFoto'])->name('archivo.guia');
Route::get('/archivo/pago/{pedido}', [ArchivoController::class, 'pagoComprobante'])->name('archivo.pago');
Route::get('/archivo/retencion/{pedido}/{i}', [ArchivoController::class, 'retencionComprobante'])->whereNumber('i')->name('archivo.retencion');

// --- Catálogo (público; los precios se ven solo logueado) ---
Route::view('/productos', 'catalogo')->name('productos');

// Pagina propia de cada producto: es la unica forma de que Google indexe un articulo
// (el catalogo es Livewire con modales). El id va al final del slug: "-p123".
Route::get('/producto/{slug}', [\App\Http\Controllers\ProductoPublicoController::class, 'show'])
    ->where('slug', '[A-Za-z0-9\-]+')
    ->name('producto');

Route::get('/sitemap.xml', [\App\Http\Controllers\SitemapController::class, 'index'])->name('sitemap');
Route::get('/sitemap-paginas.xml', [\App\Http\Controllers\SitemapController::class, 'paginas'])->name('sitemap.paginas');
Route::get('/sitemap-productos-{tramo}.xml', [\App\Http\Controllers\SitemapController::class, 'productos'])
    ->whereNumber('tramo')->name('sitemap.productos');

// --- Listado completo de una colección de la home (el "ver todo" de cada carrusel) ---
Route::get('/coleccion/{clave}', function (string $clave) {
    abort_unless(\App\Support\Colecciones::existe($clave), 404);

    return view('coleccion', ['clave' => $clave, 'titulo' => \App\Support\Colecciones::titulo($clave)]);
})->name('coleccion');

// --- Pedido rápido por modelo (familia = slug del rubro) ---
Route::get('/pedido-rapido/{familia}', fn (string $familia) => view('pedido-rapido', ['familia' => $familia]))
    ->name('pedido-rapido');

// --- Pedido / carrito (retail: el carrito es público; el login se pide recién
// al CONFIRMAR el pedido — ver CarritoPedido::confirmar) ---
Route::view('/carrito', 'carrito')->name('carrito');

// --- Legal retail (público): Botón de Arrepentimiento (Res. 424/2020), T&C y Privacidad ---
Route::view('/arrepentimiento', 'arrepentimiento')->name('arrepentimiento');
Route::get('/terminos', function () {
    $a = \App\Models\Ajuste::where('clave', 'legal_terminos')->first();
    return view('legal', ['titulo' => 'Términos y condiciones', 'texto' => (string) ($a?->valor ?? ''), 'actualizado' => $a?->updated_at]);
})->name('terminos');
Route::get('/privacidad', function () {
    $a = \App\Models\Ajuste::where('clave', 'legal_privacidad')->first();
    return view('legal', ['titulo' => 'Política de privacidad', 'texto' => (string) ($a?->valor ?? ''), 'actualizado' => $a?->updated_at]);
})->name('privacidad');

// --- Acceso: login (mayorista por nº de cliente / retail por email) y registro retail ---
Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login')->name('login');
    Route::view('/registro', 'auth.registro')->name('registro');
    Route::view('/recuperar', 'auth.recuperar')->name('recuperar');
    Route::view('/recuperar/clave', 'auth.restablecer')->name('recuperar.clave');
});

// Retorno del Checkout Pro de Mercado Pago (back_urls). El estado REAL lo pone
// el webhook; acá solo se recibe al cliente y se lo lleva a Mis pedidos.
Route::get('/pedido/{pedido}/mp/{resultado}', function (\App\Models\Pedido $pedido, string $resultado) {
    session()->flash('mp_retorno', in_array($resultado, ['success', 'pending', 'failure'], true) ? $resultado : 'pending');
    return redirect()->route('mis-pedidos');
})->middleware('auth')->name('pedido.mp.retorno');

Route::middleware('auth')->group(function () {
    Route::view('/cambiar-clave', 'auth.cambiar-clave')->name('cambiar-clave');
    // Fallback sin JS: el form de cambio de clave POSTea acá si Livewire no carga.
    Route::post('/cambiar-clave', [CambiarClaveController::class, 'store'])->name('cambiar-clave.store');

    // --- Pedidos del cliente (Fase C) ---
    Route::view('/mis-pedidos', 'mis-pedidos')->name('mis-pedidos');
    Route::get('/pedido/{pedido}/excel', [PedidoExcelController::class, 'cliente'])->name('pedido.excel');

    // --- Datos para transferencias (cuentas bancarias) ---
    Route::view('/datos-de-pago', 'datos-de-pago')->name('datos-de-pago');

    // --- Comprobantes del cliente (factura/remito de sus compras en Tango) ---
    Route::view('/mis-comprobantes', 'mis-comprobantes')->name('mis-comprobantes');

    // --- Sugerencias (wishlist) ---
    Route::view('/sugerir', 'sugerir')->name('sugerir');

    // --- Devoluciones / cambios (RMA) ---
    Route::view('/devoluciones', 'devoluciones')->name('devoluciones');

    // --- Cuenta corriente del cliente (la suya propia) ---
    Route::view('/mi-cuenta', 'mi-cuenta')->name('mi-cuenta');
    Route::get('/comprobante/{venta}/pdf', [ComprobanteController::class, 'cliente'])->name('comprobante.cliente');
    Route::get('/factura/{factura}/pdf', [\App\Http\Controllers\FacturaController::class, 'cliente'])->name('factura.cliente');

    Route::post('/logout', function () {
        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();
        return redirect()->route('home');
    })->name('logout');
});

// --- Gestión interna (personal/Dev, guard 'staff') — Fase C ---
Route::prefix('gestion')->group(function () {
    // Índice de gestión: manda al lugar correcto según sesión/rol. Sin esto,
    // entrar a /gestion a secas daba 404 (solo existían las rutas hijas).
    Route::get('/', function () {
        $staff = Auth::guard('staff')->user();

        return $staff
            ? redirect()->route($staff->rutaInicio())   // Dev/CEO → dashboard; vendedor → mis-ventas
            : redirect()->route('gestion.login');
    })->name('gestion.inicio');

    Route::middleware('guest:staff')->group(function () {
        Route::view('/login', 'gestion.login')->name('gestion.login');
    });

    Route::middleware('auth:staff')->group(function () {
        // Cambio de clave OBLIGATORIO del staff (lo fuerza AsegurarClaveStaff).
        Route::view('/cambiar-clave', 'gestion.cambiar-clave')->name('gestion.cambiar-clave');

        // Compartidas: Dev y CEO ven todo; el vendedor ve solo lo suyo (scoping
        // y gateo de acciones de escritura dentro de cada componente).
        Route::view('/pedidos', 'gestion.pedidos')->name('gestion.pedidos');
        Route::view('/clientes', 'gestion.clientes')->name('gestion.clientes');
        Route::view('/mis-ventas', 'gestion.mis-ventas')->name('gestion.mis-ventas');
        Route::view('/transferencias', 'gestion.transferencias')->name('gestion.transferencias');
        Route::view('/sugerencias', 'gestion.sugerencias')->name('gestion.sugerencias');
        Route::view('/rmas', 'gestion.rmas')->name('gestion.rmas');
        Route::view('/arrepentimientos', 'gestion.arrepentimientos')->name('gestion.arrepentimientos');
        Route::get('/cuenta/{cod}', fn (string $cod) => view('gestion.cuenta', ['cod' => $cod]))->name('gestion.cuenta');
        Route::get('/pedido/{pedido}/excel', [PedidoExcelController::class, 'staff'])->name('gestion.pedido.excel');
        Route::get('/pedido/{pedido}/editar', fn (\App\Models\Pedido $pedido) => view('gestion.pedido-editar', ['pedido' => $pedido]))->name('gestion.pedido.editar');
        Route::get('/pedido/{pedido}/tango', fn (\App\Models\Pedido $pedido) => view('gestion.pedido-tango', ['pedido' => $pedido]))->name('gestion.pedido.tango');
        Route::get('/comprobante/{venta}/pdf', [ComprobanteController::class, 'descargar'])->name('gestion.comprobante.pdf');
        Route::get('/factura/{factura}/pdf', [\App\Http\Controllers\FacturaController::class, 'gestion'])->name('gestion.factura.pdf');

        // Dev y CEO: dashboard ejecutivo + comisiones (blindado al vendedor).
        Route::middleware('rol:dev,ceo')->group(function () {
            Route::view('/dashboard', 'gestion.dashboard')->name('gestion.dashboard');
            Route::view('/informes', 'gestion.informes')->name('gestion.informes');
            Route::view('/analisis', 'gestion.analisis')->name('gestion.analisis');
            Route::get('/informe/excel', [InformeController::class, 'excel'])->name('gestion.informe.excel');
            Route::view('/comisiones', 'gestion.comisiones')->name('gestion.comisiones');
            Route::view('/cupones', 'gestion.cupones')->name('gestion.cupones');
            Route::view('/changelog', 'gestion.changelog')->name('gestion.changelog');
            Route::view('/carruseles', 'gestion.carruseles')->name('gestion.carruseles');
        });

        // Solo CEO: su ganancia privada (ni Dev ni vendedor; cada socio ve solo lo suyo).
        Route::middleware('rol:ceo')->group(function () {
            Route::view('/ganancias', 'gestion.ganancias')->name('gestion.ganancias');
        });

        // Productos: el Dev siempre, o una cuenta con permiso (ej. Federico).
        // Incluye el importador masivo y la descarga de la plantilla.
        Route::middleware('can:gestionar-productos')->group(function () {
            Route::view('/productos', 'gestion.productos')->name('gestion.productos');
            Route::get('/productos/plantilla', [\App\Http\Controllers\PlantillaProductosController::class, 'descargar'])->name('gestion.productos.plantilla');
            Route::view('/precios', 'gestion.precios')->middleware('can:ver-precios')->name('gestion.precios');
            Route::view('/fotos-color', 'gestion.fotos-color')->name('gestion.fotos-color');
            Route::view('/fichas', 'gestion.fichas')->name('gestion.fichas');
        });

        // Solo Dev: resto de la edición del admin y gestión de personal.
        Route::middleware('rol:dev')->group(function () {
            Route::view('/costos', 'gestion.costos')->name('gestion.costos');
            Route::view('/contenido', 'gestion.contenido')->name('gestion.contenido');
            Route::view('/banners', 'gestion.banners')->name('gestion.banners');
            Route::view('/personal', 'gestion.personal')->name('gestion.personal');
        });

        Route::post('/logout', function () {
            Auth::guard('staff')->logout();
            session()->invalidate();
            session()->regenerateToken();
            return redirect()->route('gestion.login');
        })->name('gestion.logout');
    });
});
