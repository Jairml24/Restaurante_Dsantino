<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'cuenta_id', 'turno_id', 'user_id', 'tipo', 'serie', 'numero',
    'total', 'cliente', 'tipo_solicitado', 'documento', 'telefono',
    'estado', 'motivo_anulacion', 'modo', 'anulado_por', 'anulado_at',
    'sunat_enviado_at', 'sunat_enviado_por', 'sunat_comprobante',
])]
class Comprobante extends Model
{
    // Modos de cobro: toda | platos | monto
    // Estados: emitido | anulado
    protected function casts(): array
    {
        return [
            'numero' => 'integer',
            'total' => 'decimal:2',
            'anulado_at' => 'datetime',
            'sunat_enviado_at' => 'datetime',
        ];
    }

    // 2026-000123
    protected function numeroCompleto(): Attribute
    {
        return Attribute::get(fn () => $this->serie.'-'.str_pad((string) $this->numero, 6, '0', STR_PAD_LEFT));
    }

    public function cuenta(): BelongsTo
    {
        return $this->belongsTo(Cuenta::class);
    }

    // Caja (turno) en la que se cobró
    public function turno(): BelongsTo
    {
        return $this->belongsTo(TurnoCaja::class, 'turno_id');
    }

    // Quien cobró
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Quien anuló el recibo
    public function anuladoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'anulado_por');
    }

    // Quien lo marcó como declarado en SUNAT
    public function sunatPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sunat_enviado_por');
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class);
    }

    // Platos que cobró este comprobante
    public function items(): HasMany
    {
        return $this->hasMany(CuentaItem::class);
    }

    // Pagos de este comprobante. Los recibos anteriores a la división de cuentas no tienen
    // pagos enlazados: en ese caso son los pagos de la cuenta que no tienen comprobante.
    public function pagosAsociados(): Collection
    {
        $propios = $this->pagos()->with('medioPago:id,nombre')->orderBy('id')->get();

        if ($propios->isNotEmpty()) {
            return $propios;
        }

        return $this->cuenta->pagos()
            ->whereNull('comprobante_id')
            ->with('medioPago:id,nombre')
            ->orderBy('id')
            ->get();
    }
}