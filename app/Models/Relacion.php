<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Relacion extends Model
{
    protected $table = 'relaciones';
    protected $fillable = [
        'distribuidora_id', 'corte_id', 'saldo_anterior',
        'total_a_pagar', 'penalizacion', 'puntos_generados',
        'puntos_penalizados', 'fecha_limite_pago',
        'fecha_pago_anticipado', 'estatus', 'autorizada_edicion',
    ];

    protected $casts = [
        'saldo_anterior'       => 'decimal:2',
        'total_a_pagar'        => 'decimal:2',
        'penalizacion'         => 'decimal:2',
        'fecha_limite_pago'    => 'date',
        'fecha_pago_anticipado'=> 'date',
        'autorizada_edicion'   => 'boolean',
    ];

    public function distribuidora(): BelongsTo
    {
        return $this->belongsTo(Distribuidora::class);
    }

    public function corte(): BelongsTo
    {
        return $this->belongsTo(Corte::class);
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class);
    }

    public function scopePendientes($query)
    {
        return $query->where('estatus', 'pendiente');
    }

    public function scopeMorosas($query)
    {
        return $query->where('estatus', 'morosa');
    }
}