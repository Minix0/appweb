<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Solicitud extends Model
{
    protected $table = 'solicitudes';
    protected $fillable = ['cliente_id', 'servicio_id', 'empleado_id', 'descripcion', 'fecha', 'estado', 'prioridad'];
    protected $casts = ['fecha' => 'date'];

    public function cliente(): BelongsTo { return $this->belongsTo(Cliente::class); }
    public function servicio(): BelongsTo { return $this->belongsTo(Servicio::class); }
    public function empleado(): BelongsTo { return $this->belongsTo(Empleado::class); }
    public function historial(): HasMany { return $this->hasMany(Historial::class); }
}