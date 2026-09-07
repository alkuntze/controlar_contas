<div>
    <div class="mb-4 rounded border border-gray-200 bg-white p-4">
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
            <div>
                <label class="block text-xs font-medium text-gray-500">Competência</label>
                <input type="month" wire:model.live="filterCompetency" class="mt-1 w-full rounded border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-gray-500 focus:ring-gray-500">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500">Tipo</label>
                <select wire:model.live="filterType" class="mt-1 w-full rounded border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-gray-500 focus:ring-gray-500">
                    <option value="">Todos</option>
                    <option value="income">Entrada</option>
                    <option value="expense">Saída</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500">Status</label>
                <select wire:model.live="filterStatus" class="mt-1 w-full rounded border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-gray-500 focus:ring-gray-500">
                    <option value="">Todos</option>
                    <option value="paid">Pago</option>
                    <option value="overdue">Atrasado</option>
                    <option value="pending">Pendente</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500">Pessoa</label>
                <select wire:model.live="filterPerson" class="mt-1 w-full rounded border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-gray-500 focus:ring-gray-500">
                    <option value="">Todas</option>
                    @foreach ($people as $person)
                        <option value="{{ $person->id }}">{{ $person->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500">Conta</label>
                <select wire:model.live="filterAccount" class="mt-1 w-full rounded border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-gray-500 focus:ring-gray-500">
                    <option value="">Todas</option>
                    @foreach ($accounts as $account)
                        <option value="{{ $account->id }}">{{ $account->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500">Categoria</label>
                <select wire:model.live="filterCategory" class="mt-1 w-full rounded border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-gray-500 focus:ring-gray-500">
                    <option value="">Todas</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="mt-3">
            <button type="button" wire:click="clearFilters" class="text-sm text-gray-600 hover:text-gray-900">Limpar filtros</button>
        </div>
    </div>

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
                        <td class="whitespace-nowrap px-4 py-3 {{ $transaction->amountColorClass() }}">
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
                @empty
                    <tr>
                        <td colspan="12" class="px-4 py-6 text-center text-gray-500">Nenhum lançamento cadastrado.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $transactions->links() }}</div>

    @if ($payingTransaction)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 px-4" x-on:keydown.escape.window="$wire.closePay()">
            <div class="w-full max-w-sm rounded bg-white p-6 shadow-lg">
                <h2 class="text-lg font-semibold text-gray-900">Registrar pagamento</h2>
                <p class="mt-1 text-sm text-gray-500">{{ $payingTransaction->description }}</p>

                <form wire:submit="confirmPay" class="mt-4 flex flex-col gap-4">
                    <div>
                        <label for="payAmount" class="block text-sm font-medium text-gray-700">Valor pago <span class="text-red-600">*</span></label>
                        <div class="mt-1 flex items-center rounded border border-gray-300 shadow-sm focus-within:border-gray-500 focus-within:ring-1 focus-within:ring-gray-500">
                            <span class="pl-3 text-sm text-gray-500">R$</span>
                            <input type="text" id="payAmount" inputmode="numeric" placeholder="0,00" value="{{ $payAmount }}"
                                x-on:input="$event.target.value = moneyMask($event.target.value); $wire.payAmount = $event.target.value"
                                class="w-full border-0 bg-transparent px-2 py-2 focus:ring-0">
                        </div>
                        @error('payAmount') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="payPaidAt" class="block text-sm font-medium text-gray-700">Data de pagamento <span class="text-red-600">*</span></label>
                        <input type="date" id="payPaidAt" wire:model="payPaidAt" class="mt-1 w-full rounded border-gray-300 px-3 py-2 shadow-sm focus:border-gray-500 focus:ring-gray-500">
                        @error('payPaidAt') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="mt-2 flex justify-end gap-3">
                        <button type="button" wire:click="closePay" class="rounded px-4 py-2 text-sm text-gray-600 hover:text-gray-900">Cancelar</button>
                        <button type="submit" class="rounded bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700">Confirmar pagamento</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
