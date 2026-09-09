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
                    <button type="button" wire:click="openPay({{ $transaction->id }})" class="rounded bg-green-100 px-2.5 py-1 text-xs font-medium text-green-800 hover:bg-green-200">Pagar</button>
                @endif
                @if (! $transaction->paid_at || auth()->user()->hasRole('Administrador'))
                    <button type="button" wire:click="openEdit({{ $transaction->id }})" class="rounded bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700 hover:bg-gray-200">Editar</button>
                @endif
            @endcan
            @can('delete_transactions')
                <button type="button" x-on:click="confirmAction('Excluir este lançamento?', { confirmButtonText: 'Excluir' }).then((confirmed) => confirmed && $wire.delete({{ $transaction->id }}))" class="rounded bg-red-100 px-2.5 py-1 text-xs font-medium text-red-800 hover:bg-red-200">Excluir</button>
            @endcan
        </div>
    </td>
</tr>
