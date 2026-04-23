<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Evidencia extends Model
{
    protected $fillable = [
        'evidenciable_type', 'evidenciable_id',
        'ruta', 'nombre_original', 'tipo', 'subido_por',
    ];

    public function evidenciable(): MorphTo
    {
        return $this->morphTo();
    }

    public function subidoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'subido_por');
    }
}