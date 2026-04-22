<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Familiar extends Model
{
    protected $fillable = [
        'user_id', 'familiar_user_id', 'parentesco',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function familiar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'familiar_user_id');
    }
}