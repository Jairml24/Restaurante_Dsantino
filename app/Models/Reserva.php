<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'cliente', 'telefono', 'personas', 'inicio_at', 'fin_at',
    'duracion_minutos', 'adelanto', 'nota', 'estado', 'user_id',
])]
class Reserva extends Model
{
    protected function casts(): array
    {
        return [
            'personas' => 'integer',
            'duracion_minutos' => 'integer',
            'inicio_at' => 'datetime',
            'fin_at' => 'datetime',
            'adelanto' => 'decimal:2',
        ];
    }

    public function mesas(): BelongsToMany
    {
        return $this->belongsToMany(Mesa::class, 'reserva_mesas');
    }

    public function platos(): HasMany
    {
        return $this->hasMany(ReservaPlato::class)->orderBy('id');
    }
}