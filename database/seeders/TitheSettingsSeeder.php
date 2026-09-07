<?php

namespace Database\Seeders;

use App\Models\TitheSetting;
use Illuminate\Database\Seeder;

class TitheSettingsSeeder extends Seeder
{
    /**
     * Regra padrão global de dízimo (10%) e oferta (2%), conforme as
     * colunas "Dízimo" e "Oferta 2%" aplicadas às entradas na planilha.
     */
    public function run(): void
    {
        TitheSetting::firstOrCreate(
            ['person_id' => null],
            [
                'tithe_percent' => 10,
                'offering_percent' => 2,
                'active' => true,
                'effective_from' => '2026-01-01',
            ],
        );
    }
}
