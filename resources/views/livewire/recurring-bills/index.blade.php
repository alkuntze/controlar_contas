<div>
    <div class="mb-4 flex justify-end">
        @can('create_recurring_bills')
            <a href="{{ route('recurring-bills.create') }}" class="rounded bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700">
                Nova conta recorrente
            </a>
        @endcan
    </div>

    <div class="overflow-x-auto rounded border border-gray-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                <tr>
                    <th class="px-4 py-3">Descrição</th>
                    <th class="px-4 py-3">Categoria</th>
                    <th class="px-4 py-3">Conta</th>
                    <th class="px-4 py-3">Pessoa</th>
                    <th class="px-4 py-3">Dia vencimento</th>
                    <th class="px-4 py-3">Valor padrão</th>
                    <th class="px-4 py-3">Este mês</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($recurringBills as $bill)
                    <tr>
                        <td class="px-4 py-3">{{ $bill->description }}</td>
                        <td class="px-4 py-3">{{ $bill->category->name }}</td>
                        <td class="px-4 py-3">{{ $bill->account?->name }}</td>
                        <td class="px-4 py-3">{{ $bill->person?->name }}</td>
                        <td class="px-4 py-3">{{ $bill->due_day }}</td>
                        <td class="whitespace-nowrap px-4 py-3 {{ $bill->default_amount !== null ? 'text-red-700' : '' }}">
                            {{ $bill->default_amount !== null ? '-'.\App\Support\Money::format($bill->default_amount) : '—' }}
                        </td>
                        <td class="whitespace-nowrap px-4 py-3">
                            @if (in_array($bill->id, $launchedThisMonthIds))
                                <span class="inline-flex rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800">Lançado</span>
                            @elseif ($bill->active)
                                @can('create_transactions')
                                    <a href="{{ route('transactions.create', ['recurring_bill_id' => $bill->id]) }}" class="inline-flex rounded-full bg-blue-100 px-2.5 py-0.5 text-xs font-medium text-blue-800 hover:bg-blue-200">
                                        Lançar este mês
                                    </a>
                                @endcan
                            @else
                                <span class="text-xs text-gray-400">Inativa</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            @can('update_recurring_bills')
                                <a href="{{ route('recurring-bills.edit', $bill) }}" class="text-gray-600 hover:text-gray-900">Editar</a>
                            @endcan
                            @can('delete_recurring_bills')
                                <button type="button" x-on:click="confirmAction('Excluir esta conta recorrente?', { confirmButtonText: 'Excluir' }).then((confirmed) => confirmed && $wire.delete({{ $bill->id }}))" class="ml-3 text-red-600 hover:text-red-800">Excluir</button>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-6 text-center text-gray-500">Nenhuma conta recorrente cadastrada.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $recurringBills->links() }}</div>
</div>
