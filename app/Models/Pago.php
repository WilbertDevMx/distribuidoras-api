<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pago extends Model
{
    use SoftDeletes;

    protected $fillable = [
    'distribuidora_id', 'relacion_id', 'credito_id', 'cajera_id',
    'monto', 'referencia', 'fecha_pago', 'tipo', 'estatus',
    'requiere_autorizacion', 'autorizado_por',
    ];

    protected $casts = [
        'monto'      => 'decimal:2',
        'fecha_pago' => 'date',
    ];

    public function distribuidora(): BelongsTo
    {
        return $this->belongsTo(Distribuidora::class);
    }

    public function relacion(): BelongsTo
    {
        return $this->belongsTo(Relacion::class);
    }

    public function cajera(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cajera_id');
    }

    public function reclamos(): HasMany
    {
        return $this->hasMany(Reclamo::class);
    }

    public function conciliacionDetalles(): HasMany
    {
        return $this->hasMany(ConciliacionDetalle::class);
    }
}