<?php

namespace App\Support;

class Normalizador
{
    public static function digitos(?string $valor): string
    {
        return preg_replace('/\D/', '', (string) $valor);
    }

    public static function telefono(?string $valor): string
    {
        $digitos = self::digitos($valor);

        // Quita el código de país (+1) si viene incluido
        if (strlen($digitos) === 11 && str_starts_with($digitos, '1')) {
            $digitos = substr($digitos, 1);
        }

        return $digitos;
    }
}