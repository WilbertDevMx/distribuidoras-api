<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasRoles, Notifiable, SoftDeletes;

    protected $fillable = [
        'sucursal_id', 'name', 'email',
        'password', 'telefono', 'curp',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password'          => 'hashed',
    ];

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class);
    }

    public function distribuidora(): HasOne
    {
        return $this->hasOne(Distribuidora::class);
    }

    public function familiares(): HasMany
    {
        return $this->hasMany(Familiar::class);
    }

    public function esFamiliarDe(User $user): bool
    {
        return Familiar::where(function ($q) use ($user) {
            $q->where('user_id', $this->id)
              ->where('familiar_user_id', $user->id);
        })->orWhere(function ($q) use ($user) {
            $q->where('user_id', $user->id)
              ->where('familiar_user_id', $this->id);
        })->exists();
    }
}