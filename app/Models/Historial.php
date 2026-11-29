<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Historial extends Model
{
    protected $table = 'historial';
    protected $fillable = ['solicitud_id', 'usuario_id', 'estado_anterior', 'estado_nuevo'];

    public function solicitud(): BelongsTo { return $this->belongsTo(Solicitud::class); }
    public function usuario(): BelongsTo { return $this->belongsTo(User::class, 'usuario_id'); }
}