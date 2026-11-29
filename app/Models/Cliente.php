<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cliente extends Model
{
    protected $fillable = ['user_id', 'nombre', 'identificacion', 'telefono', 'correo', 'direccion', 'activo'];
    protected $casts = ['activo' => 'boolean'];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function solicitudes(): HasMany { return $this->hasMany(Solicitud::class); }

    protected function identificacionFormateada(): Attribute
    {
        return Attribute::get(function () {
            $d = $this->identificacion;

            return strlen($d) === 11
                ? substr($d, 0, 3).'-'.substr($d, 3, 7).'-'.substr($d, 10, 1)
                : $d;
        });
    }

    protected function telefonoFormateado(): Attribute
    {
        return Attribute::get(
            fn () => preg_replace('/^(\d{3})(\d{3})(\d{4})$/', '$1-$2-$3', $this->telefono)
        );
    }
}