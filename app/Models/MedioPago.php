<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['nombre', 'activo'])]
class MedioPago extends Model
{
    protected $table = 'medios_pago';

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }
}