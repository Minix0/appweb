<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Servicio extends Model
{
    protected $fillable = ['nombre', 'descripcion', 'precio', 'activo'];
    protected $casts = ['precio' => 'decimal:2', 'activo' => 'boolean'];

    /** Precio con formato dominicano: RD$ 1,500.00 */
    public function getPrecioFormateadoAttribute(): string
    {
        return 'RD$ '.number_format((float) $this->precio, 2, '.', ',');
    }

    public function solicitudes(): HasMany { return $this->hasMany(Solicitud::class); }
}