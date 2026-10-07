<?php

namespace App\Exports;

use App\Models\Transaction;
use App\Support\Money;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TransactionsExport implements FromArray, WithHeadings, WithStyles
{
    private array $groupTotalRows = [];

    public function __construct(
        private Collection $transactions,
        private ?Collection $groupedTransactions = null,
    ) {}

    public function headings(): array
    {
        return ['Competência', 'Vencimento', 'Pagamento', 'Tipo', 'Descrição', 'Pessoa', 'Conta', 'Categoria', 'Valor', 'Status'];
    }

    public function array(): array
    {
        if ($this->groupedTransactions === null) {
            return $this->transactions->map(fn (Transaction $transaction) => $this->mapRow($transaction))->all();
        }

        $rows = [];
        $rowNumber = 1; // heading row

        foreach ($this->groupedTransactions as $group) {
            foreach ($group['transactions'] as $transaction) {
                $rows[] = $this->mapRow($transaction);
                $rowNumber++;
            }

            $rowNumber++;
            $this->groupTotalRows[] = $rowNumber;

            $total = $group['total'];
            $rows[] = [
                '', '', '', '', 'Total '.($group['category']?->name ?? 'Sem categoria'), '', '', '',
                ($total < 0 ? '-' : '').Money::format(abs($total)), '',
            ];
        }

        return $rows;
    }

    private function mapRow(Transaction $transaction): array
    {
        $accountName = $transaction->account->name;

        if ($transaction->type === 'transfer') {
            $accountName .= ' -> '.$transaction->destinationAccount?->name;
        }

        return [
            $transaction->competency_date->format('d/m/Y'),
            $transaction->due_date?->format('d/m/Y') ?? '—',
            $transaction->paid_at?->format('d/m/Y') ?? '—',
            $transaction->typeLabel(),
            $transaction->description,
            $transaction->person?->name ?? '—',
            $accountName,
            $transaction->category?->name ?? '—',
            ($transaction->type === 'expense' ? '-' : '').Money::format($transaction->amount),
            $transaction->statusLabel(),
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        $styles = [
            1 => ['font' => ['bold' => true]],
        ];

        foreach ($this->groupTotalRows as $row) {
            $styles[$row] = [
                'font' => ['bold' => true],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'ECE6D3'],
                ],
            ];
        }

        return $styles;
    }
}
