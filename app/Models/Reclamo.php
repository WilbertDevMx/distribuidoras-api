<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reclamo extends Model
{
    protected $fillable = [
        'distribuidora_id', 'pago_id', 'descripcion',
        'comprobante', 'estatus', 'resuelto_por', 'resolucion',
    ];

    public function distribuidora(): BelongsTo
    {
        return $this->belongsTo(Distribuidora::class);
    }

    public function pago(): BelongsTo
    {
        return $this->belongsTo(Pago::class);
    }

    public function resueltoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resuelto_por');
    }

    public function scopeAbiertos($query)
    {
        return $query->where('estatus', 'abierto');
    }
}