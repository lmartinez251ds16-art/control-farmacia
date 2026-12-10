<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class Auditoria extends Model
{
    protected $table = 'auditoria';

    protected $fillable = [
        'user_id',
        'accion',
        'entidad',
        'entidad_id',
        'detalle',
        'fecha',
    ];

    protected function casts(): array
    {
        return [
            'detalle' => 'array',
            'fecha'   => 'datetime',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public static function registrar(string $accion, string $entidad, ?int $entidadId = null, array $detalle = []): void
    {
        if (! Auth::check()) {
            return;
        }

        static::create([
            'user_id'    => Auth::id(),
            'accion'     => $accion,
            'entidad'    => $entidad,
            'entidad_id' => $entidadId,
            'detalle'    => $detalle,
            'fecha'      => now(),
        ]);
    }
}