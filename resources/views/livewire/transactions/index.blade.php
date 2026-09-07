<div>
    <div class="mb-4 flex justify-end">
        @can('create_transactions')
            <a href="{{ route('transactions.create') }}" class="rounded bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700">
                Novo lançamento
            </a>
        @endcan
    </div>

    <div class="overflow-x-auto rounded border border-gray-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                <tr>
                    @foreach ([
                        'competency_date' => 'Competência',
                        'due_date' => 'Vencimento',
                        'paid_at' => 'Pagamento',
                        'type' => 'Tipo',
                        'description' => 'Descrição',
                        'person' => 'Pessoa',
                        'account' => 'Conta',
                        'category' => 'Categoria',
                    ] as $column => $label)
                        <th class="px-4 py-3">
                            <button type="button" wire:click="sort('{{ $column }}')" class="flex items-center gap-1 whitespace-nowrap hover:text-gray-700">
                                {{ $label }}
                                @if ($sortBy === $column)
                                    <span>{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                                @endif
                            </button>
                        </th>
                    @endforeach
                    <th class="px-4 py-3">Parcela</th>
                    @foreach (['amount' => 'Valor', 'status' => 'Status'] as $column => $label)
                        <th class="px-4 py-3">
                            <button type="button" wire:click="sort('{{ $column }}')" class="flex items-center gap-1 whitespace-nowrap hover:text-gray-700">
                                {{ $label }}
                                @if ($sortBy === $column)
                                    <span>{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                                @endif
                            </button>
                        </th>
                    @endforeach
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($transactions as $transaction)
                    <tr>
                        <td class="whitespace-nowrap px-4 py-3">{{ $transaction->competency_date->format('m/Y') }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $transaction->due_date?->format('d/m/Y') ?? '—' }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $transaction->paid_at?->format('d/m/Y') ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $transaction->type === 'income' ? 'Entrada' : 'Saída' }}</td>
                        <td class="px-4 py-3">{{ $transaction->description }}</td>
                        <td class="px-4 py-3">{{ $transaction->person?->name }}</td>
                        <td class="px-4 py-3">{{ $transaction->account->name }}</td>
                        <td class="px-4 py-3">{{ $transaction->category?->name }}</td>
                        <td class="whitespace-nowrap px-4 py-3">
                            {{ $transaction->installment_number && $transaction->installment_total ? $transaction->installment_number . '/' . $transaction->installment_total : '—' }}
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 {{ $transaction->type === 'income' ? 'text-green-700' : 'text-red-700' }}">
                            {{ number_format($transaction->amount, 2, ',', '.') }}
                        </td>
                        <td class="whitespace-nowrap px-4 py-3">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $transaction->statusBadgeClass() }}">
                                {{ $transaction->statusLabel() }}
                            </span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-right">
                            @can('update_transactions')
                                <a href="{{ route('transactions.edit', $transaction) }}" class="text-gray-600 hover:text-gray-900">Editar</a>
                            @endcan
                            @can('delete_transactions')
                                <button type="button" x-on:click="confirmAction('Excluir este lançamento?', { confirmButtonText: 'Excluir' }).then((confirmed) => confirmed && $wire.delete({{ $transaction->id }}))" class="ml-3 text-red-600 hover:text-red-800">Excluir</button>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="12" class="px-4 py-6 text-center text-gray-500">Nenhum lançamento cadastrado.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $transactions->links() }}</div>
</div>
