<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'cuenta_id', 'turno_id', 'user_id', 'tipo', 'serie', 'numero',
    'total', 'cliente', 'tipo_solicitado', 'documento', 'telefono',
    'estado', 'motivo_anulacion',
])]
class Comprobante extends Model
{
    protected function casts(): array
    {
        return [
            'numero' => 'integer',
            'total' => 'decimal:2',
        ];
    }

    // R001-000123
    protected function numeroCompleto(): Attribute
    {
        return Attribute::get(fn () => $this->serie.'-'.str_pad((string) $this->numero, 6, '0', STR_PAD_LEFT));
    }

    public function cuenta(): BelongsTo
    {
        return $this->belongsTo(Cuenta::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}