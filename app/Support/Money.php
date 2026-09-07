<?php

namespace App\Support;

class Money
{
    /**
     * Converte um valor mascarado em pt-BR (ex: "5.725,01") para float (5725.01).
     */
    public static function parse(?string $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        $normalized = str_replace(['.', ','], ['', '.'], $value);

        return is_numeric($normalized) ? (float) $normalized : null;
    }

    /**
     * Converte um valor numérico para o formato mascarado em pt-BR (ex: 5725.01 -> "5.725,01").
     */
    public static function format(float|string|null $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return number_format((float) $value, 2, ',', '.');
    }
}
