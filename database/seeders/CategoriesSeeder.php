<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategoriesSeeder extends Seeder
{
    /**
     * Categorias de entrada e os grupos de "Saídas Fixas" da planilha
     * "Controle de contas" (Cartão de Crédito, Apto 54, Carro, etc.).
     */
    public function run(): void
    {
        $income = [
            'Salário',
            'Ajuda',
            'PLR',
            '13º Salário',
            'Vale Alimentação',
            'Juro Poupança',
            'Cartão de Natal',
        ];

        $expense = [
            'Dízimo',
            'Oferta',
            'Cartão de Crédito',
            'Lívia',
            'Apto 54 - 9 de Março',
            'Graci',
            'Carro - SPIN',
            'Casa da Praia - Floripa',
            'ALKBYTE',
            'Alessandro',
            'Casa de Bom Retiro',
        ];

        foreach ($income as $name) {
            Category::firstOrCreate(['name' => $name, 'type' => 'income'], ['active' => true]);
        }

        foreach ($expense as $name) {
            Category::firstOrCreate(['name' => $name, 'type' => 'expense'], ['active' => true]);
        }
    }
}
