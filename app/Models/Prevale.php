<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PreVale extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'distribuidora_id', 'cliente_final_id', 'producto_id',
        'monto_solicitado', 'estatus', 'fecha_expiracion',
    ];

    protected $casts = [
        'monto_solicitado' => 'decimal:2',
        'fecha_expiracion' => 'date',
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

    public function vale(): HasOne
    {
        return $this->hasOne(Vale::class);
    }

    public function scopePendientes($query)
    {
        return $query->where('estatus', 'pendiente');
    }

    public function estaExpirado(): bool
    {
        return $this->fecha_expiracion?->isPast() ?? false;
    }
}