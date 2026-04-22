<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClienteFinal extends Model
{
    use SoftDeletes;
    protected $table = 'clientes_finales';
    protected $fillable = [
        'distribuidora_id', 'nombre', 'curp', 'domicilio',
        'banco', 'cuenta_bancaria', 'clabe',
        'estatus', 'fecha_defuncion', 'acta_defuncion',
    ];

    protected $casts = [
        'fecha_defuncion' => 'date',
    ];

    public function distribuidora(): BelongsTo
    {
        return $this->belongsTo(Distribuidora::class);
    }

    public function creditos(): HasMany
    {
        return $this->hasMany(Credito::class);
    }

    public function preVales(): HasMany
    {
        return $this->hasMany(PreVale::class);
    }

    // Scopes
    public function scopeActivos($query)
    {
        return $query->where('estatus', 'activo');
    }

    public function tieneDeudaActiva(): bool
    {
        return $this->creditos()
                    ->where('estatus', 'activo')
                    ->exists();
    }
}