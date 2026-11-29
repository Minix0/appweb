<?php


namespace App\Models;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

class Cliente extends Model
{
    protected $fillable = ['user_id', 'nombre', 'identificacion', 'telefono', 'correo', 'direccion', 'activo'];
    protected $casts = ['activo' => 'boolean'];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function solicitudes(): HasMany { return $this->hasMany(Solicitud::class); }
}
