<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'cuenta_id',
    'producto_id',
    'comprobante_id',
    'nombre',
    'precio_unitario',
    'cantidad',
    'observacion',
    'estado',
    'enviado_at',
    'promocion_id',
    'detalle',
])]
class CuentaItem extends Model
{
    protected function casts(): array
    {
        return [
            'precio_unitario' => 'decimal:2',
            'enviado_at' => 'datetime',
        ];
    }

    public function cuenta(): BelongsTo
    {
        return $this->belongsTo(Cuenta::class);
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    // Comprobante que cobró este plato (null = pendiente de pago)
    public function comprobante(): BelongsTo
    {
        return $this->belongsTo(Comprobante::class);
    }
}