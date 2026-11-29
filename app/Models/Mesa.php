<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['sala_id', 'nombre', 'capacidad', 'orden', 'activo'])]
class Mesa extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'capacidad' => 'integer',
            'orden' => 'integer',
            'activo' => 'boolean',
        ];
    }

    public function sala(): BelongsTo
    {
        return $this->belongsTo(Sala::class);
    }
}