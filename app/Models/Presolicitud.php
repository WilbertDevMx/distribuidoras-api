<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Presolicitud extends Model
{
    use SoftDeletes;

    protected $table = 'presolicitudes';

    protected $fillable = [
        'coordinador_id', 'verificador_id', 'sucursal_id',
        'datos_personales', 'datos_familiares', 'domicilio',
        'datos_laborales', 'lat', 'lng', 'estatus', 'comentarios',
    ];

    protected $casts = [
        'datos_personales' => 'array',
        'datos_familiares' => 'array',
        'domicilio'        => 'array',
        'datos_laborales'  => 'array',
        'lat'              => 'decimal:7',
        'lng'              => 'decimal:7',
    ];

    public function coordinador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'coordinador_id');
    }

    public function verificador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verificador_id');
    }

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class);
    }

    public function distribuidora(): HasOne
    {
        return $this->hasOne(Distribuidora::class);
    }

    // Scopes
    public function scopePendientes($query)
    {
        return $query->where('estatus', 'pendiente');
    }

    public function scopeVerificadas($query)
    {
        return $query->where('estatus', 'verificada');
    }
    public function evidencias(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(Evidencia::class, 'evidenciable');
    }
}