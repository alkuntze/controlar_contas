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
    <td class="whitespace-nowrap px-4 py-3 text-right {{ $transaction->amountColorClass() }}">
        {{ $transaction->formattedAmount() }}
    </td>
    <td class="whitespace-nowrap px-4 py-3">
        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $transaction->statusBadgeClass() }}">
            {{ $transaction->statusLabel() }}
        </span>
    </td>
    <td class="whitespace-nowrap px-4 py-3 text-right">
        @can('update_transactions')
            @if (! $transaction->paid_at)
                <button type="button" wire:click="openPay({{ $transaction->id }})" class="text-green-700 hover:text-green-900">Pagar</button>
            @endif
            @if (! $transaction->paid_at || auth()->user()->hasRole('Administrador'))
                <a href="{{ route('transactions.edit', $transaction) }}" class="ml-3 text-gray-600 hover:text-gray-900">Editar</a>
            @endif
        @endcan
        @can('delete_transactions')
            <button type="button" x-on:click="confirmAction('Excluir este lançamento?', { confirmButtonText: 'Excluir' }).then((confirmed) => confirmed && $wire.delete({{ $transaction->id }}))" class="ml-3 text-red-600 hover:text-red-800">Excluir</button>
        @endcan
    </td>
</tr>
