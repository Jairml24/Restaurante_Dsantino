<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['turno_id', 'user_id', 'tipo', 'monto', 'concepto', 'posterior_cierre'])]
class MovimientoCaja extends Model
{
    protected $table = 'movimientos_caja';

    protected function casts(): array
    {
        return ['monto' => 'decimal:2', 'posterior_cierre' => 'boolean',];
    }

    public function turno(): BelongsTo
    {
        return $this->belongsTo(TurnoCaja::class, 'turno_id');
    }
}