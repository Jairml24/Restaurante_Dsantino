<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['nombre', 'activo'])]
class MedioPago extends Model
{
    public const EFECTIVO = 'Efectivo';

    protected $table = 'medios_pago';

    protected $appends = ['es_efectivo'];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    // Es el medio que usará el arqueo de caja: no se renombra, desactiva ni elimina
    protected function esEfectivo(): Attribute
    {
        return Attribute::get(fn() => $this->nombre === self::EFECTIVO);
    }
}