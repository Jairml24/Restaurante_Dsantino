<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'tipo',
    'estado',
    'mesa_id',
    'user_id',
    'comensales',
    'dividida_de_id',
    'unida_a_id',
    'costo_envio',
    'total',
    'abierta_at',
    'pagada_at',
    'motivo_anulacion',
    'cliente',
    'telefono',
    'direccion',
    'delivery_estado',
    'delivery_estado_at',
])]
class Cuenta extends Model
{
    // Estados: abierta | por_cobrar | pagada | anulada
    public const ESTADOS_ACTIVOS = ['abierta', 'por_cobrar'];

    protected function casts(): array
    {
        return [
            'costo_envio' => 'decimal:2',
            'total' => 'decimal:2',
            'abierta_at' => 'datetime',
            'pagada_at' => 'datetime',
            'delivery_estado_at' => 'datetime',
        ];
    }

    public function mesa(): BelongsTo
    {
        return $this->belongsTo(Mesa::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(CuentaItem::class);
    }

    public function estaActiva(): bool
    {
        return in_array($this->estado, self::ESTADOS_ACTIVOS, true);
    }

    // Total real de la cuenta: productos no anulados + costo de envío
    public function calcularTotal(): float
    {
        $centimos = $this->items()
            ->where('estado', '!=', 'anulado')
            ->get()
            ->sum(fn($i) => (int) round((float) $i->precio_unitario * 100) * $i->cantidad);

        return ($centimos + (int) round((float) $this->costo_envio * 100)) / 100;
    }

    // Lo ya cobrado, en céntimos: suma de los comprobantes no anulados de la cuenta
    public function cobradoCentimos(): int
    {
        return (int) $this->comprobantes()
            ->where('estado', '!=', 'anulado')
            ->get()
            ->sum(fn($c) => (int) round((float) $c->total * 100));
    }

    // Lo que falta cobrar, en céntimos
    public function saldoCentimos(): int
    {
        return (int) round($this->calcularTotal() * 100) - $this->cobradoCentimos();
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class);
    }

    public function comprobantes(): HasMany
    {
        return $this->hasMany(Comprobante::class);
    }
}