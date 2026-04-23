<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conciliacion extends Model
{
    protected $table = 'conciliaciones';
    protected $fillable = [
        'cajera_id', 'archivo_banco', 'fecha_proceso',
        'total_registros', 'correctos', 'faltantes', 'diferencias',
    ];

    protected $casts = [
        'fecha_proceso' => 'date',
    ];

    public function cajera(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cajera_id');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(ConciliacionDetalle::class);
    }
}