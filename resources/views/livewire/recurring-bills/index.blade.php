<div>
    <div class="mb-4 flex justify-end">
        @can('create_recurring_bills')
            <a href="{{ route('recurring-bills.create') }}" class="rounded bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700">
                Nova conta recorrente
            </a>
        @endcan
    </div>

    <div class="overflow-hidden rounded border border-gray-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                <tr>
                    <th class="px-4 py-3">Descrição</th>
                    <th class="px-4 py-3">Categoria</th>
                    <th class="px-4 py-3">Conta</th>
                    <th class="px-4 py-3">Pessoa</th>
                    <th class="px-4 py-3">Dia vencimento</th>
                    <th class="px-4 py-3">Valor padrão</th>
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
                        <td class="px-4 py-3">{{ $bill->default_amount !== null ? number_format($bill->default_amount, 2, ',', '.') : '-' }}</td>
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
                        <td colspan="7" class="px-4 py-6 text-center text-gray-500">Nenhuma conta recorrente cadastrada.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $recurringBills->links() }}</div>
</div>
