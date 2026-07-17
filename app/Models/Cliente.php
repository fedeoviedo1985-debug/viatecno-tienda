<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

// Cliente mayorista autenticable. El "usuario" de login es cod_client.
class Cliente extends Authenticatable
{
    use Notifiable;

    protected $table = 'clientes';

    protected $fillable = [
        'cod_client', 'razon_social', 'localidad', 'cuit', 'nro_lista', 'cod_vended', 'cod_vended_fijado',
        'email', 'telefono', 'password', 'debe_cambiar_clave',
        'autorizado_web', 'habilitado', 'es_retail', 'ultimo_ingreso_at',
        'cc_habilitada', 'cc_dias_max', 'carrito_cupon',
    ];

    protected $hidden = ['password', 'remember_token', 'cuit'];

    protected function casts(): array
    {
        return [
            'password'           => 'hashed',
            'debe_cambiar_clave' => 'boolean',
            'cod_vended_fijado'  => 'boolean',
            'autorizado_web'     => 'boolean',
            'habilitado'         => 'boolean',
            'es_retail'          => 'boolean',
            'ultimo_ingreso_at'  => 'datetime',
            'cc_habilitada'      => 'boolean',
            'cc_dias_max'        => 'integer',
        ];
    }

    /** ¿El staff le habilitó pagar en cuenta corriente? (apagado por defecto para todos). */
    public function tieneCuentaCorriente(): bool
    {
        return (bool) $this->cc_habilitada;
    }

    /** Renglones del carrito PERSISTENTE del cliente (sobreviven a la sesión). */
    public function carritoItems(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CarritoItem::class);
    }

    // Normaliza un codigo de cliente tipeado a 5 digitos con ceros a la izquierda.
    // Los códigos retail (W#####) se devuelven tal cual, en mayúsculas.
    public static function normalizarCodigo(string $valor): string
    {
        $valor = trim($valor);
        if (preg_match('/^[Ww]\d+$/', $valor)) {
            return mb_strtoupper($valor);
        }
        $soloDigitos = preg_replace('/\D/', '', $valor);
        if ($soloDigitos === '') {
            return $valor;
        }
        return str_pad(ltrim($soloDigitos, '0') ?: '0', 5, '0', STR_PAD_LEFT);
    }

    /**
     * Próximo código de cliente RETAIL: serie W##### (no colisiona con el padrón
     * numérico de Tango). El unique de cod_client es la red de seguridad ante
     * dos registros simultáneos (el que pierde reintenta).
     */
    public static function proximoCodigoRetail(): string
    {
        $ultimo = static::where('cod_client', 'like', 'W%')
            ->orderByDesc('cod_client')
            ->value('cod_client');

        $n = $ultimo ? ((int) substr($ultimo, 1)) + 1 : 1;

        return 'W' . str_pad((string) $n, 5, '0', STR_PAD_LEFT);
    }

    public function nombreCorto(): string
    {
        return $this->razon_social;
    }

    /** Recupero de clave: el token se indexa por cod_client (no por email, que puede repetirse o faltar). */
    public function getEmailForPasswordReset(): string
    {
        return $this->cod_client;
    }

    /** Manda el mail de recupero al email del cliente (castellano, con el link de reset). */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\RecuperarClaveCliente($token));
    }
}
