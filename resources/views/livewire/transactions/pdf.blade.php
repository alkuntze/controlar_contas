<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>Lançamentos — {{ $periodLabel }}</title>
    <style>
        @page { margin: 24px 28px; }
        body { font-family: 'DejaVu Sans', sans-serif; color: #1c2b3a; font-size: 10px; }
        h1 { font-size: 16px; margin: 0 0 2px; }
        .subtitle { color: #5b6b78; font-size: 10px; margin: 0 0 14px; }

        table { width: 100%; border-collapse: collapse; }
        thead th {
            background: #1c2b3a; color: #ffffff; text-align: left;
            padding: 6px 8px; font-size: 9px; font-weight: bold;
        }
        thead th.right { text-align: right; }
        tbody td { padding: 5px 8px; border-bottom: 1px solid #dadcd1; }
        tbody td.right { text-align: right; }
        tbody tr:nth-child(even) { background: #f0f2ec; }

        .amount-income { color: #15803d; }
        .amount-expense { color: #b91c1c; }

        tbody tr.group-total { background: #ece6d3 !important; font-weight: bold; }
        tbody tr.group-total td { border-bottom: 1px solid #1c2b3a; }
        tbody tr.group-total td.right.negative { color: #b91c1c; }
        tbody tr.group-total td.right.positive { color: #15803d; }

        .totals { width: 260px; margin-top: 16px; margin-left: auto; }
        .totals td { padding: 4px 8px; }
        .totals td.label { color: #5b6b78; }
        .totals td.value { text-align: right; font-weight: bold; }
        .totals tr.balance td { border-top: 1px solid #1c2b3a; padding-top: 6px; }
    </style>
</head>
<body>
    <h1>Lançamentos</h1>
    <p class="subtitle">{{ $periodLabel }} &middot; gerado em {{ now()->format('d/m/Y H:i') }}</p>

    <table>
        <thead>
            <tr>
                <th>Competência</th>
                <th>Vencimento</th>
                <th>Pagamento</th>
                <th>Tipo</th>
                <th>Descrição</th>
                <th>Pessoa</th>
                <th>Conta</th>
                <th>Categoria</th>
                <th class="right">Valor</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @if ($groupedTransactions !== null)
                @forelse ($groupedTransactions as $group)
                    @foreach ($group['transactions'] as $transaction)
                        <tr>
                            <td>{{ $transaction->competency_date->format('d/m/Y') }}</td>
                            <td>{{ $transaction->due_date?->format('d/m/Y') ?? '—' }}</td>
                            <td>{{ $transaction->paid_at?->format('d/m/Y') ?? '—' }}</td>
                            <td>{{ $transaction->typeLabel() }}</td>
                            <td>{{ $transaction->description }}</td>
                            <td>{{ $transaction->person?->name ?? '—' }}</td>
                            <td>{{ $transaction->account->name }}{{ $transaction->type === 'transfer' ? ' -> '.$transaction->destinationAccount?->name : '' }}</td>
                            <td>{{ $transaction->category?->name ?? '—' }}</td>
                            <td class="right {{ $transaction->amountColorClass() === 'text-green-700' ? 'amount-income' : ($transaction->amountColorClass() === 'text-red-700' ? 'amount-expense' : '') }}">
                                {{ $transaction->formattedAmount() }}
                            </td>
                            <td>{{ $transaction->statusLabel() }}</td>
                        </tr>
                    @endforeach
                    <tr class="group-total">
                        <td colspan="8" class="right">Total {{ $group['category']?->name ?? 'Sem categoria' }}</td>
                        <td class="right {{ $group['total'] < 0 ? 'negative' : 'positive' }}">
                            {{ ($group['total'] < 0 ? '-' : '').\App\Support\Money::format(abs($group['total'])) }}
                        </td>
                        <td></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" style="text-align: center; padding: 16px; color: #5b6b78;">Nenhum lançamento encontrado para os filtros selecionados.</td>
                    </tr>
                @endforelse
            @else
                @forelse ($transactions as $transaction)
                    <tr>
                        <td>{{ $transaction->competency_date->format('d/m/Y') }}</td>
                        <td>{{ $transaction->due_date?->format('d/m/Y') ?? '—' }}</td>
                        <td>{{ $transaction->paid_at?->format('d/m/Y') ?? '—' }}</td>
                        <td>{{ $transaction->typeLabel() }}</td>
                        <td>{{ $transaction->description }}</td>
                        <td>{{ $transaction->person?->name ?? '—' }}</td>
                        <td>{{ $transaction->account->name }}{{ $transaction->type === 'transfer' ? ' -> '.$transaction->destinationAccount?->name : '' }}</td>
                        <td>{{ $transaction->category?->name ?? '—' }}</td>
                        <td class="right {{ $transaction->amountColorClass() === 'text-green-700' ? 'amount-income' : ($transaction->amountColorClass() === 'text-red-700' ? 'amount-expense' : '') }}">
                            {{ $transaction->formattedAmount() }}
                        </td>
                        <td>{{ $transaction->statusLabel() }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" style="text-align: center; padding: 16px; color: #5b6b78;">Nenhum lançamento encontrado para os filtros selecionados.</td>
                    </tr>
                @endforelse
            @endif
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td class="label">Entradas</td>
            <td class="value amount-income">R$ {{ \App\Support\Money::format($income) }}</td>
        </tr>
        <tr>
            <td class="label">Saídas</td>
            <td class="value amount-expense">R$ -{{ \App\Support\Money::format($expense) }}</td>
        </tr>
        <tr>
            <td class="label">Previsão de saídas</td>
            <td class="value amount-expense">R$ -{{ \App\Support\Money::format($projectedExpense) }}</td>
        </tr>
        <tr class="balance">
            <td class="label">Saldo</td>
            <td class="value">R$ {{ \App\Support\Money::format($income - $expense) }}</td>
        </tr>
    </table>
</body>
</html>
