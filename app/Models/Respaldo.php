<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['archivo', 'tamano', 'origen', 'user_id', 'estado', 'mensaje'])]
class Respaldo extends Model
{
    protected function casts(): array
    {
        return ['tamano' => 'integer'];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Ruta completa del archivo en la carpeta principal (solo el nombre, nunca una ruta guardada). */
    public function ruta(): ?string
    {
        if (!$this->archivo) {
            return null;
        }

        return rtrim((string) config('respaldos.ruta'), '\\/') . DIRECTORY_SEPARATOR . basename($this->archivo);
    }

    /** Ruta del archivo en la carpeta extra (si hay una configurada). */
    public function rutaExtra(): ?string
    {
        $extra = config('respaldos.copia_extra');

        if (!$this->archivo || !$extra) {
            return null;
        }

        return rtrim((string) $extra, '\\/') . DIRECTORY_SEPARATOR . basename($this->archivo);
    }

    public function existe(): bool
    {
        $ruta = $this->ruta();

        return $ruta !== null && is_file($ruta);
    }
}