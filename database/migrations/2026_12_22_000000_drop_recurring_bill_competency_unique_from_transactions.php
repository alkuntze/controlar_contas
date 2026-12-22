<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Uma mesma conta recorrente pode ter mais de um lançamento na mesma
 * competência (ex.: conta de água atrasada paga junto com a do mês).
 * Remove a unicidade (recurring_bill_id, competency_date), mantendo um
 * índice simples para as consultas por conta recorrente.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->index(['recurring_bill_id', 'competency_date']);
            $table->dropUnique(['recurring_bill_id', 'competency_date']);
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->unique(['recurring_bill_id', 'competency_date']);
            $table->dropIndex(['recurring_bill_id', 'competency_date']);
        });
    }
};
