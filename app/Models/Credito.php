<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Credito extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'distribuidora_id', 'cliente_final_id', 'producto_id', 'corte_id',
        'monto_prestamo', 'comision', 'seguro', 'interes_total',
        'total', 'pago_quincenal', 'saldo_pendiente',
        'quincenas_totales', 'quincenas_pagadas',
        'estatus', 'liquidado_anticipado',
    ];

    protected $casts = [
        'monto_prestamo'      => 'decimal:2',
        'comision'            => 'decimal:2',
        'seguro'              => 'decimal:2',
        'interes_total'       => 'decimal:2',
        'total'               => 'decimal:2',
        'pago_quincenal'      => 'decimal:2',
        'saldo_pendiente'     => 'decimal:2',
        'liquidado_anticipado'=> 'boolean',
    ];

    public function distribuidora(): BelongsTo
    {
        return $this->belongsTo(Distribuidora::class);
    }

    public function clienteFinal(): BelongsTo
    {
        return $this->belongsTo(ClienteFinal::class);
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    public function corte(): BelongsTo
    {
        return $this->belongsTo(Corte::class);
    }

    public function vale(): HasOne
    {
        return $this->hasOne(Vale::class);
    }

    // Scopes
    public function scopeActivos($query)
    {
        return $query->where('estatus', 'activo');
    }

    public function estaLiquidado(): bool
    {
        return $this->saldo_pendiente <= 0;
    }
    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class);
    }
}