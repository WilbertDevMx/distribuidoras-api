<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vale extends Model
{
    protected $fillable = [
        'pre_vale_id', 'cajera_id', 'credito_id',
        'monto', 'estatus', 'motivo_rechazo', 'fecha_fereo',
    ];

    protected $casts = [
        'monto'      => 'decimal:2',
        'fecha_fereo'=> 'datetime',
    ];

    public function preVale(): BelongsTo
    {
        return $this->belongsTo(PreVale::class);
    }

    public function cajera(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cajera_id');
    }

    public function credito(): BelongsTo
    {
        return $this->belongsTo(Credito::class);
    }
}