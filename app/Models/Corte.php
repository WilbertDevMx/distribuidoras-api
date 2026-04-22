<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Corte extends Model
{
    protected $fillable = [
        'dia_1', 'dia_2', 'fecha_vigencia_desde',
        'activo', 'configurado_por',
    ];

    protected $casts = [
        'fecha_vigencia_desde' => 'date',
        'activo'               => 'boolean',
    ];

    public function configuradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'configurado_por');
    }

    public function relaciones(): HasMany
    {
        return $this->hasMany(Relacion::class);
    }

    public function creditos(): HasMany
    {
        return $this->hasMany(Credito::class);
    }

    public function scopeActivo($query)
    {
        return $query->where('activo', true);
    }
}