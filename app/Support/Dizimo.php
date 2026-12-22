<?php

namespace App\Support;

use App\Models\TitheSetting;

/**
 * Porcentagens de dízimo e oferta (TitheSetting): a configuração ativa da pessoa,
 * senão a geral (sem pessoa); sem nenhuma, 10% e 2%.
 */
class Dizimo
{
    public const DIZIMO_PADRAO = 10.0;

    public const OFERTA_PADRAO = 2.0;

    /** @return array{dizimo: float, oferta: float} */
    public static function percentuais(?int $pessoaId): array
    {
        $ativas = TitheSetting::query()->where('active', true)->orderByDesc('effective_from');

        $config = ($pessoaId ? (clone $ativas)->where('person_id', $pessoaId)->first() : null)
            ?? $ativas->whereNull('person_id')->first();

        return [
            'dizimo' => (float) ($config?->tithe_percent ?? self::DIZIMO_PADRAO),
            'oferta' => (float) ($config?->offering_percent ?? self::OFERTA_PADRAO),
        ];
    }

    /**
     * Porcentagens por pessoa, para a prévia no formulário (o valor gravado é sempre
     * recalculado no servidor). A chave "geral" vale para quem não tem configuração própria.
     *
     * @return array<string, array{dizimo: float, oferta: float}>
     */
    public static function tabela(): array
    {
        $tabela = ['geral' => self::percentuais(null)];

        TitheSetting::query()->where('active', true)->whereNotNull('person_id')
            ->distinct()->pluck('person_id')
            ->each(function (int $pessoa) use (&$tabela) {
                $tabela[(string) $pessoa] = self::percentuais($pessoa);
            });

        return $tabela;
    }
}
