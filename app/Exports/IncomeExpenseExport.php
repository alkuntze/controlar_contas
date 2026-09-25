<?php

namespace App\Exports;

use App\Models\Transaction;
use App\Support\Money;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class IncomeExpenseExport implements FromCollection, WithHeadings, WithMapping, WithStyles
{
    public function __construct(private Collection $transactions) {}

    public function collection(): Collection
    {
        return $this->transactions;
    }

    public function headings(): array
    {
        return ['Competência', 'Vencimento', 'Pagamento', 'Tipo', 'Descrição', 'Pessoa', 'Conta', 'Categoria', 'Valor', 'Status'];
    }

    public function map($transaction): array
    {
        /** @var Transaction $transaction */
        return [
            $transaction->competency_date->format('d/m/Y'),
            $transaction->due_date?->format('d/m/Y') ?? '—',
            $transaction->paid_at?->format('d/m/Y') ?? '—',
            $transaction->type === 'income' ? 'Entrada' : 'Saída',
            $transaction->description,
            $transaction->person?->name ?? '—',
            $transaction->account->name,
            $transaction->category?->name ?? '—',
            ($transaction->type === 'expense' ? '-' : '').Money::format($transaction->amount),
            $transaction->statusLabel(),
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
