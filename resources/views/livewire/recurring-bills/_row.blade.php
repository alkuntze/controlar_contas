<tr>
    <td class="px-4 py-3">{{ $bill->description }}</td>
    <td class="px-4 py-3">{{ $bill->category->name }}</td>
    <td class="px-4 py-3">{{ $bill->account?->name }}</td>
    <td class="px-4 py-3">{{ $bill->person?->name }}</td>
    <td class="px-4 py-3">{{ $bill->due_day }}</td>
    <td class="whitespace-nowrap px-4 py-3 text-right {{ $bill->default_amount !== null ? 'text-red-700' : '' }}">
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
            <span class="text-xs text-ink-soft">Inativa</span>
        @endif
    </td>
    <td class="px-4 py-3">
        <div class="flex items-center justify-center gap-2">
            @can('update_recurring_bills')
                <button type="button" wire:click="openEdit({{ $bill->id }})" class="btn-edit"><x-icon name="pencil-square" class="h-3.5 w-3.5" />Editar</button>
            @endcan
            @can('delete_recurring_bills')
                <button type="button" x-on:click="confirmAction('Excluir esta conta recorrente?', { confirmButtonText: 'Excluir' }).then((confirmed) => confirmed && $wire.delete({{ $bill->id }}))" class="btn-delete"><x-icon name="trash" class="h-3.5 w-3.5" />Excluir</button>
            @endcan
        </div>
    </td>
</tr>
