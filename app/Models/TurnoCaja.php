<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'monto_apertura',
    'abierto_at',
    'cerrado_at',
    'efectivo_esperado',
    'efectivo_contado',
    'diferencia',
    'diferencia_original',
    'observacion',
])]
class TurnoCaja extends Model
{
    protected $table = 'turnos_caja';

    protected function casts(): array
    {
        return [
            'monto_apertura' => 'decimal:2',
            'efectivo_esperado' => 'decimal:2',
            'efectivo_contado' => 'decimal:2',
            'diferencia' => 'decimal:2',
            'diferencia_original' => 'decimal:2',
            'abierto_at' => 'datetime',
            'cerrado_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoCaja::class, 'turno_id');
    }

    // Solo pagos vigentes: los de recibos anulados (anulado_at) no cuentan en el arqueo
    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class, 'turno_id')->whereNull('pagos.anulado_at');
    }

    /**
     * Cifras del turno. El efectivo esperado = apertura + cobros en efectivo + ingresos - egresos.
     * Del cobro cuenta `monto` (lo aplicado a la cuenta), no lo recibido: el vuelto ya está descontado.
     */
    public function resumen(): array
    {
        $efectivo = (float) $this->pagos()
            ->whereHas('medioPago', fn($q) => $q->where('nombre', MedioPago::EFECTIVO))
            ->sum('monto');

        $ingresos = (float) $this->movimientos()->where('tipo', 'ingreso')->sum('monto');
        $egresos = (float) $this->movimientos()->where('tipo', 'egreso')->sum('monto');

        $porMedio = $this->pagos()
            ->join('medios_pago', 'medios_pago.id', '=', 'pagos.medio_pago_id')
            ->selectRaw('medios_pago.nombre as medio, SUM(pagos.monto) as total')
            ->groupBy('medios_pago.nombre')
            ->orderBy('medios_pago.nombre')
            ->get()
            ->map(fn($r) => ['medio' => $r->medio, 'total' => round((float) $r->total, 2)])
            ->all();

        return [
            'apertura' => round((float) $this->monto_apertura, 2),
            'efectivo' => round($efectivo, 2),
            'ingresos' => round($ingresos, 2),
            'egresos' => round($egresos, 2),
            'esperado' => round((float) $this->monto_apertura + $efectivo + $ingresos - $egresos, 2),
            'por_medio' => $porMedio,
            'total_cobrado' => round(array_sum(array_column($porMedio, 'total')), 2),
        ];
    }
}