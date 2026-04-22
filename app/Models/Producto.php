<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Producto extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'nombre', 'descripcion', 'monto_prestamo',
        'comision_porcentaje', 'seguro', 'interes_quincenal',
        'quincenas_plazo', 'estatus', 'creado_por',
    ];

    protected $casts = [
        'monto_prestamo'      => 'decimal:2',
        'comision_porcentaje' => 'decimal:2',
        'seguro'              => 'decimal:2',
        'interes_quincenal'   => 'decimal:2',
    ];

    public function creadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por');
    }

    public function creditos(): HasMany
    {
        return $this->hasMany(Credito::class);
    }

    public function preVales(): HasMany
    {
        return $this->hasMany(PreVale::class);
    }

    public function scopeActivos($query)
    {
        return $query->where('estatus', 'activo');
    }
}