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
    <td class="whitespace-nowrap px-4 py-3">
        <div class="flex items-center justify-center gap-2">
            @can('update_transactions')
                @if (! $transaction->paid_at && $transaction->type === 'expense')
                    <button type="button" wire:click="openPay({{ $transaction->id }})" class="flex items-center gap-1 rounded bg-green-100 px-2.5 py-1 text-xs font-medium text-green-800 hover:bg-green-200"><x-icon name="check-circle" class="h-3.5 w-3.5" />Pagar</button>
                @endif
                @if (! $transaction->paid_at || auth()->user()->hasRole('Administrador'))
                    <button type="button" wire:click="openEdit({{ $transaction->id }})" class="flex items-center gap-1 rounded bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700 hover:bg-gray-200"><x-icon name="pencil-square" class="h-3.5 w-3.5" />Editar</button>
                @endif
            @endcan
            @can('delete_transactions')
                <button type="button" x-on:click="confirmAction('Excluir este lançamento?', { confirmButtonText: 'Excluir' }).then((confirmed) => confirmed && $wire.delete({{ $transaction->id }}))" class="flex items-center gap-1 rounded bg-red-100 px-2.5 py-1 text-xs font-medium text-red-800 hover:bg-red-200"><x-icon name="trash" class="h-3.5 w-3.5" />Excluir</button>
            @endcan
        </div>
    </td>
</tr>
