<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['tipo', 'serie', 'siguiente_numero', 'activo'])]
class SerieComprobante extends Model
{
    protected $table = 'series_comprobante';

    protected function casts(): array
    {
        return [
            'siguiente_numero' => 'integer',
            'activo' => 'boolean',
        ];
    }
}