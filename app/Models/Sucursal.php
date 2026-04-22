<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sucursal extends Model
{
    use SoftDeletes;

    protected $table = 'sucursales';

    protected $fillable = [
        'parent_id', 'nombre', 'es_matriz',
        'direccion', 'telefono', 'estatus',
    ];

    protected $casts = [
        'es_matriz' => 'boolean',
    ];

    // Relaciones
    public function matriz(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class, 'parent_id');
    }

    public function sucursales(): HasMany
    {
        return $this->hasMany(Sucursal::class, 'parent_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function distribuidoras(): HasMany
    {
        return $this->hasMany(Distribuidora::class);
    }

    public function presolicitudes(): HasMany
    {
        return $this->hasMany(Presolicitud::class);
    }

    // Scopes
    public function scopeActivas($query)
    {
        return $query->where('estatus', 'activa');
    }

    public function scopeMatriz($query)
    {
        return $query->where('es_matriz', true);
    }
}