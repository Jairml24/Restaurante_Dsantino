<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['reserva_id', 'producto_id', 'nombre', 'cantidad'])]
class ReservaPlato extends Model
{
    public $timestamps = false;

    protected $table = 'reserva_platos';
}