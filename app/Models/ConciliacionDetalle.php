<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConciliacionDetalle extends Model
{
    protected $fillable = [
        'conciliacion_id', 'pago_id', 'referencia_banco',
        'monto_banco', 'monto_sistema', 'fecha_banco',
        'resultado', 'observaciones',
    ];

    protected $casts = [
        'monto_banco'   => 'decimal:2',
        'monto_sistema' => 'decimal:2',
        'fecha_banco'   => 'date',
    ];

    public function conciliacion(): BelongsTo
    {
        return $this->belongsTo(Conciliacion::class);
    }

    public function pago(): BelongsTo
    {
        return $this->belongsTo(Pago::class);
    }
}