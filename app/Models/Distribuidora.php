<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Distribuidora extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id', 'sucursal_id', 'coordinador_id', 'presolicitud_id',
        'categoria', 'limite_credito', 'credito_disponible',
        'puntos_acumulados', 'estatus', 'referencia_pago',
        'banco', 'cuenta_bancaria', 'clabe', 'tiene_tolerancia',
    ];

    protected $casts = [
        'limite_credito'    => 'decimal:2',
        'credito_disponible'=> 'decimal:2',
        'tiene_tolerancia'  => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class);
    }

    public function coordinador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'coordinador_id');
    }

    public function presolicitud(): BelongsTo
    {
        return $this->belongsTo(Presolicitud::class);
    }

    public function clientesFinales(): HasMany
    {
        return $this->hasMany(ClienteFinal::class);
    }

    public function creditos(): HasMany
    {
        return $this->hasMany(Credito::class);
    }

    public function preVales(): HasMany
    {
        return $this->hasMany(PreVale::class);
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class);
    }

    public function relaciones(): HasMany
    {
        return $this->hasMany(Relacion::class);
    }

    public function reclamos(): HasMany
    {
        return $this->hasMany(Reclamo::class);
    }

    // Scopes
    public function scopeActivas($query)
    {
        return $query->where('estatus', 'activa');
    }

    public function scopeMorosas($query)
    {
        return $query->where('estatus', 'morosa');
    }

    public function scopePorSucursal($query, int $sucursalId)
    {
        return $query->where('sucursal_id', $sucursalId);
    }

    // Helpers
    public function porcentajeGanancia(): float
    {
        return match($this->categoria) {
            'cobre' => 0.03,
            'plata' => 0.06,
            'oro'   => 0.10,
        };
    }

    public function tieneCreditoDisponible(float $monto): bool
    {
        return $this->credito_disponible >= $monto;
    }
}