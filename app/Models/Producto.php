<?php

namespace App\Models;

use App\Support\Categoria;
use App\Support\Dolar;
use App\Support\NombreComercial;
use App\Support\Variante;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Producto extends Model
{
    /** IVA general (accesorios). El precio final lo incluye. */
    public const IVA = 0.21;

    protected $table = 'productos';

    protected $fillable = [
        'codigo', 'codigo_facturacion', 'descripcion', 'nombre_comercial', 'descripcion_tecnica', 'spec_fuente', 'specs_manual', 'rubro', 'categoria', 'subcategoria', 'marca', 'grupo', 'color', 'foto',
        'precio_usd', 'precio_pesos', 'precio_oferta_usd', 'precio_oferta_pesos', 'precio_fijado', 'costo_usd', 'stock', 'reservado', 'disponibilidad', 'disp_fijada', 'activo', 'web_only', 'destacado', 'nuevo', 'oferta', 'ingresado_at', 'repuesto_at', 'orden', 'iva_porcentaje',
    ];

    /**
     * Código con el que se FACTURA este artículo (Excel/Tango). Normalmente es su
     * propio `codigo`; pero un artículo web puede facturar con otro código de Tango
     * (ej. el "celeste" de un bumper factura con el código del "azul" — mismo COD_ARTICU).
     */
    public function codigoFactura(): string
    {
        return $this->codigo_facturacion ?: $this->codigo;
    }

    /** Traduce el flag de la col A del GENERADOR a un estado de disponibilidad. */
    public static function disponibilidadDesdeFlag(string $flag): string
    {
        return match (strtoupper(trim($flag))) {
            'STOCK', 'R' => 'disponible',   // hay stock (R = ademas se esta reponiendo)
            'V'          => 'en_camino',    // sin stock pero viene / articulo nuevo
            default      => 'sin_stock',    // 'n'/'N' o vacio
        };
    }

    protected function casts(): array
    {
        return [
            'precio_usd' => 'decimal:4',
            'precio_pesos' => 'decimal:2',
            'precio_oferta_usd' => 'decimal:4',
            'precio_oferta_pesos' => 'decimal:2',
            'ingresado_at' => 'date',
            'repuesto_at' => 'datetime',
            'costo_usd'  => 'decimal:4',
            'stock'      => 'integer',
            'reservado'  => 'integer',
            'activo'     => 'boolean',
            'web_only'   => 'boolean',
            'destacado'  => 'boolean',
            'nuevo'      => 'boolean',
            'oferta'     => 'boolean',
            'disp_fijada' => 'boolean',
            'precio_fijado' => 'boolean',
            'specs_manual' => 'boolean',
        ];
    }

    /** ¿El precio de este artículo vive en pesos (Tango Via Tecno, lista 1)? */
    public function precioNativoEnPesos(): bool
    {
        return $this->precio_pesos !== null && (float) $this->precio_pesos > 0;
    }

    /**
     * Precio de venta en pesos, IVA incluido. Si el artículo tiene precio NATIVO
     * en pesos (Tango minorista), manda ese; si no, camino heredado USD x dólar BNA.
     */
    public function precioPesos(?int $dolar = null): int
    {
        if ($this->precioNativoEnPesos()) {
            return (int) round((float) $this->precio_pesos);
        }
        $dolar ??= Dolar::venta();

        return (int) round($this->precio_usd * $dolar);
    }

    /** ¿Tiene un precio de oferta válido (menor al normal)? Compara en la moneda nativa. */
    public function enOferta(): bool
    {
        if ($this->precioNativoEnPesos()) {
            return $this->precio_oferta_pesos !== null
                && (float) $this->precio_oferta_pesos > 0
                && (float) $this->precio_oferta_pesos < (float) $this->precio_pesos;
        }

        return $this->precio_oferta_usd !== null
            && (float) $this->precio_oferta_usd > 0
            && (float) $this->precio_oferta_usd < (float) $this->precio_usd;
    }

    /** Precio de OFERTA en pesos (si está en oferta), igual que precioPesos. */
    public function precioOfertaPesos(?int $dolar = null): int
    {
        if ($this->precioNativoEnPesos()) {
            return (int) round((float) $this->precio_oferta_pesos);
        }
        $dolar ??= Dolar::venta();

        return (int) round((float) $this->precio_oferta_usd * $dolar);
    }

    /** Precio VIGENTE en pesos: el de oferta si está en oferta, si no el normal.
     *  Es el que se cobra y se congela en el pedido (así la oferta es real). */
    public function precioVigentePesos(?int $dolar = null): int
    {
        return $this->enOferta() ? $this->precioOfertaPesos($dolar) : $this->precioPesos($dolar);
    }

    /** USD vigente (de oferta si aplica) — se congela en el renglón del pedido. */
    public function precioVigenteUsd(): float
    {
        return (float) ($this->enOferta() ? $this->precio_oferta_usd : $this->precio_usd);
    }

    /**
     * Precio neto sin impuestos nacionales (Ley 27.743 / RG 5614 — Transparencia
     * Fiscal). El precio final ya incluye IVA 21%, asi que se descuenta.
     */
    public function precioSinImpuestos(?int $dolar = null): int
    {
        return (int) round($this->precioPesos($dolar) / (1 + self::IVA));
    }

    /** Nombre del producto sin el color (para el título de la tarjeta agrupada). */
    public function nombreBase(): string
    {
        return Variante::separar($this->descripcion)['base'];
    }

    /**
     * Nombre comercial legible. Si lo cargaron a mano en el admin, manda ese;
     * si no, la heurística (expande abreviaturas: "ECO 5 MT E14" → "Agenda Eco 5 Motorola E14").
     */
    public function nombreComercial(): string
    {
        $manual = trim((string) $this->nombre_comercial);
        if ($manual !== '') {
            return $manual;
        }
        return NombreComercial::de($this->categoria, $this->nombreBase());
    }

    /**
     * URL de la foto del artículo. Prioridad: foto propia del artículo → biblioteca
     * de fotos por color (modelo puntual, después rubro entero) → null (la vista usa
     * placeholder). Así una foto de (rubro, color) se reusa en todos los modelos.
     */
    public function fotoUrl(): ?string
    {
        $ruta = $this->foto
            ?: FotoColor::rutaPara((string) $this->rubro, (string) $this->grupo, $this->colorLabel());

        return $ruta ? self::urlVersionada($ruta) : null;
    }

    /**
     * URL pública con ?v=<fecha de modificación>. Al reemplazar una foto se guarda con
     * el MISMO nombre; sin la versión el navegador seguía mostrando la vieja (caché).
     */
    public static function urlVersionada(string $ruta): string
    {
        $v = @filemtime(\Illuminate\Support\Facades\Storage::disk('public')->path($ruta));

        return asset('storage/' . $ruta) . ($v ? '?v=' . $v : '');
    }

    /** Fotos EXTRA del modelo (compartidas por todos los colores del grupo), ordenadas. */
    public function fotosExtra()
    {
        return GrupoFoto::where('grupo', $this->grupo)->orderBy('orden')->orderBy('id')->get();
    }

    /**
     * Galería completa para el visor: la PORTADA (foto propia o de color) primero, y
     * después las fotos EXTRA del modelo. URLs absolutas, sin duplicados. Si no hay
     * extra, devuelve solo la portada (se comporta como hasta ahora).
     *
     * @return array<int,string>
     */
    public function galeria(): array
    {
        $urls = [];
        if ($cover = $this->fotoUrl()) {
            $urls[] = $cover;
        }
        foreach ($this->fotosExtra() as $f) {
            $u = asset('storage/' . $f->ruta);
            if (! in_array($u, $urls, true)) {
                $urls[] = $u;
            }
        }

        return $urls;
    }

    /** Nombre comercial + color (para el carrito / línea de pedido). */
    public function nombreCompleto(): string
    {
        $color = $this->color ? ' · ' . \Illuminate\Support\Str::title(mb_strtolower($this->color)) : '';
        return $this->nombreComercial() . $color;
    }

    public function colorHex(): string
    {
        return Variante::hex($this->color);
    }

    /** CSS `background` del swatch: sólido, o partido a la mitad si el artículo es bicolor. */
    public function swatchCss(): string
    {
        return Variante::swatchCss($this->color);
    }

    /** Nombre legible del color ("ROS DOR" → "Rosa Dorado", "VER" → "Verde"). */
    public function colorLabel(): string
    {
        return Variante::colorLabel($this->color);
    }

    public function categoriaLabel(): string
    {
        return Categoria::label($this->categoria);
    }

    public function categoriaIcono(): string
    {
        return Categoria::icono($this->categoria);
    }

    /**
     * Publicables: activos, con precio y DISPONIBLES segun el flag del GENERADOR
     * (no segun el stock numerico de Tango, que esta descuadrado).
     *
     * Con las RESERVAS activas (Tango ya con stock real), ademas exige stock disponible
     * real (stock − reservado > 0): lo agotado/reservado sale del catalogo en vivo. Los
     * web_only (sin stock de Tango, ej. bumper celeste) quedan exentos, se rigen por el flag.
     */
    public function scopePublicable(Builder $q): Builder
    {
        $q->where('activo', true)
          ->where(fn ($w) => $w->where('precio_usd', '>', 0)->orWhere('precio_pesos', '>', 0))
          ->where('disponibilidad', 'disponible');

        if (\App\Support\Reservas::activo()) {
            $q->where(fn ($w) => $w->where('web_only', true)->orWhereRaw('stock - reservado > 0'));
        }

        return $q;
    }

    /**
     * VIDRIERA: todo lo que el cliente puede VER, tenga stock o no.
     *
     * A propósito es más amplio que publicable(): un artículo sin stock igual se muestra
     * (marcado como sin stock, con botón de consulta por WhatsApp) para que la gente lo
     * encuentre buscando y pregunte. Lo que se puede COMPRAR lo sigue decidiendo
     * publicable()/estaPublicable(), que es lo que valida el carrito.
     *
     * El único interruptor para sacar algo de la vista sigue siendo `activo` (o dejarlo
     * sin precio).
     */
    public function scopeEnVidriera(Builder $q): Builder
    {
        return $q->where('activo', true)
            ->where(fn ($w) => $w->where('precio_usd', '>', 0)->orWhere('precio_pesos', '>', 0));
    }

    /**
     * URL propia e indexable del producto. Termina en "-p{id}" para que sea estable
     * aunque cambie el nombre: el id es lo que resuelve, el texto es para Google y
     * para que el link se entienda cuando alguien lo pega en WhatsApp.
     */
    public function slugPublico(): string
    {
        $texto = \Illuminate\Support\Str::slug($this->nombreComercial());

        return ($texto !== '' ? $texto . '-' : '') . 'p' . $this->id;
    }

    public function urlPublica(): string
    {
        return route('producto', ['slug' => $this->slugPublico()]);
    }

    /** ¿Se puede comprar ahora mismo, o solo mirarlo y consultar? */
    public function hayStock(): bool
    {
        return $this->estaPublicable();
    }

    /** Condición SQL equivalente a hayStock(), para poder filtrar y ordenar en la base. */
    public static function sqlCondicionStock(): string
    {
        return \App\Support\Reservas::activo()
            ? "disponibilidad = 'disponible' and (web_only = 1 or stock - reservado > 0)"
            : "disponibilidad = 'disponible'";
    }

    /** 1/0 por fila. */
    public static function sqlHayStockFila(): string
    {
        return 'case when ' . self::sqlCondicionStock() . ' then 1 else 0 end';
    }

    /** 1/0 por GRUPO (agregado): sirve para ordenar el catálogo con lo comprable arriba. */
    public static function sqlHayStock(): string
    {
        return 'max(' . self::sqlHayStockFila() . ')';
    }

    /** Versión a nivel instancia del scope publicable: ¿este artículo se puede comprar
     *  ahora mismo? Lo usa el carrito persistente para avisar si un renglón guardado dejó
     *  de estar disponible mientras esperaba. */
    public function estaPublicable(): bool
    {
        if (! $this->activo || $this->disponibilidad !== 'disponible') {
            return false;
        }
        if ($this->precio_usd <= 0 && $this->precio_pesos <= 0) {
            return false;
        }
        if (\App\Support\Reservas::activo() && ! $this->web_only && $this->disponible() <= 0) {
            return false;
        }

        return true;
    }

    /** Unidades realmente ofrecibles = stock real (Tango) − reservado por pedidos en vuelo. */
    public function disponible(): int
    {
        return max(0, (int) $this->stock - (int) $this->reservado);
    }

    /**
     * Reserva ATOMICA de N unidades al enviar el pedido (UPDATE condicional: el lock de
     * fila serializa a los clientes concurrentes, gana el que llega primero). Devuelve
     * false si no alcanza. Los web_only (sin stock real de Tango) NO reservan: true sin tocar.
     */
    public function reservar(int $n): bool
    {
        if ($n < 1 || $this->web_only) {
            return true;
        }

        return static::where('id', $this->id)
            ->whereRaw('stock - reservado >= ?', [$n])
            ->increment('reservado', $n) > 0;
    }

    /** Libera N unidades reservadas (clamp a 0, idempotente ante inconsistencias). */
    public function liberar(int $n): void
    {
        if ($n < 1) {
            return;
        }
        $afectadas = static::where('id', $this->id)->where('reservado', '>=', $n)->decrement('reservado', $n);
        if ($afectadas === 0) {
            static::where('id', $this->id)->where('reservado', '>', 0)->update(['reservado' => 0]);
        }
    }
}
