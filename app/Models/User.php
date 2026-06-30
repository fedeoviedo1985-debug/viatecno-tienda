<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'rol',
        'cod_vended',
        'puede_productos',
        'puede_pedidos',
        'puede_devoluciones',
        'sueldo_basico',
        'porcentaje_socio',
        'activo',
        'password',
        'debe_cambiar_clave',
    ];

    /**
     * Defaults coherentes con la BD (la migración pone activo=true). Sin esto, una
     * instancia recién creada sin pasar 'activo' lo deja en null en memoria (aunque
     * en la BD quede true), y el middleware AsegurarStaffActivo la trataría como
     * desactivada.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'activo' => true,
    ];

    /** Roles del personal interno (Fase E). */
    public const ROLES = [
        'dev'      => 'Desarrollo',
        'ceo'      => 'CEO / Socio',
        'vendedor' => 'Vendedor',
    ];

    public function esDev(): bool
    {
        return $this->rol === 'dev';
    }

    public function esCeo(): bool
    {
        return $this->rol === 'ceo';
    }

    public function esVendedor(): bool
    {
        return $this->rol === 'vendedor';
    }

    /** Solo el Dev edita el admin (productos, precios, contenido, banners, estados). */
    public function puedeEditarAdmin(): bool
    {
        return $this->esDev();
    }

    /**
     * Puede gestionar e importar productos: el Dev siempre, y cualquier cuenta
     * a la que el Dev le haya dado el permiso `puede_productos` (ej. Federico).
     */
    public function puedeGestionarProductos(): bool
    {
        return $this->esDev() || (bool) $this->puede_productos;
    }

    /** Gestionar PEDIDOS (avanzar estado, editar, envío, eliminar): Dev o cuenta habilitada. */
    public function puedeGestionarPedidos(): bool
    {
        return $this->esDev() || (bool) $this->puede_pedidos;
    }

    /** Gestionar DEVOLUCIONES (autorizar, recibir, resolver, rechazar): Dev o cuenta habilitada. */
    public function puedeGestionarDevoluciones(): bool
    {
        return $this->esDev() || (bool) $this->puede_devoluciones;
    }

    /** Dev y CEOs ven TODO (todos los clientes/pedidos). El vendedor ve solo lo suyo. */
    public function veTodo(): bool
    {
        return $this->esDev() || $this->esCeo();
    }

    /** Las comisiones son visibles solo para Dev y CEOs (blindadas al vendedor). */
    public function veComisiones(): bool
    {
        return $this->esDev() || $this->esCeo();
    }

    public function rolLabel(): string
    {
        return self::ROLES[$this->rol] ?? $this->rol;
    }

    /** Ruta de inicio del panel según el rol (Dev/CEO → dashboard; vendedor → su panel). */
    public function rutaInicio(): string
    {
        return $this->veTodo() ? 'gestion.dashboard' : 'gestion.mis-ventas';
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'activo' => 'boolean',
            'debe_cambiar_clave' => 'boolean',
            'puede_productos' => 'boolean',
            'puede_pedidos' => 'boolean',
            'puede_devoluciones' => 'boolean',
            'sueldo_basico' => 'decimal:2',
            'porcentaje_socio' => 'decimal:2',
        ];
    }
}
