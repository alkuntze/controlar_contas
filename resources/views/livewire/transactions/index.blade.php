<div>
    <div class="mb-4 rounded border border-gray-200 bg-white p-4">
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-4 lg:grid-cols-8">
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
            <div>
                <label class="block text-xs font-medium text-gray-500">Vencimento de</label>
                <input type="date" wire:model.live="filterDueFrom" class="mt-1 w-full rounded border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-gray-500 focus:ring-gray-500">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500">Vencimento até</label>
                <input type="date" wire:model.live="filterDueTo" class="mt-1 w-full rounded border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-gray-500 focus:ring-gray-500">
            </div>
        </div>
        <div class="mt-3 flex items-center justify-between">
            <button type="button" wire:click="clearFilters" class="text-sm text-gray-600 hover:text-gray-900">Limpar filtros</button>
            <label class="flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" wire:model.live="groupByCategory" class="rounded border-gray-300">
                Agrupar por categoria
            </label>
        </div>
    </div>

    <div class="mb-4 flex justify-end">
        @can('create_transactions')
            <button type="button" wire:click="openCreate" class="flex items-center gap-2 rounded bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700">
                <x-icon name="plus" class="h-4 w-4" />
                Novo lançamento
            </button>
        @endcan
    </div>

    <div class="overflow-x-auto rounded border border-gray-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-800 text-xs font-semibold uppercase tracking-wide text-gray-100">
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
                            <button type="button" wire:click="sort('{{ $column }}')" class="flex items-center gap-1 whitespace-nowrap hover:text-white">
                                {{ $label }}
                                @if ($sortBy === $column)
                                    <span>{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                                @endif
                            </button>
                        </th>
                    @endforeach
                    <th class="px-4 py-3">Parcela</th>
                    @foreach (['amount' => 'Valor', 'status' => 'Status'] as $column => $label)
                        <th class="px-4 py-3 {{ $column === 'amount' ? 'text-right' : '' }}">
                            <button type="button" wire:click="sort('{{ $column }}')" class="flex items-center gap-1 whitespace-nowrap hover:text-white {{ $column === 'amount' ? 'ml-auto' : '' }}">
                                {{ $label }}
                                @if ($sortBy === $column)
                                    <span>{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                                @endif
                            </button>
                        </th>
                    @endforeach
                    <th class="px-4 py-3 text-center">Ação</th>
                </tr>
            </thead>
            @if ($groupByCategory)
                @forelse ($groupedTransactions as $group)
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($group['transactions'] as $transaction)
                            @include('livewire.transactions._row', ['transaction' => $transaction])
                        @endforeach
                        <tr class="bg-gray-200 font-semibold">
                            <td colspan="9" class="px-4 py-2 text-right text-gray-900">Total {{ $group['category']?->name ?? 'Sem categoria' }}</td>
                            <td class="whitespace-nowrap px-4 py-2 text-right {{ $group['total'] < 0 ? 'text-red-800' : 'text-green-800' }}">
                                {{ ($group['total'] < 0 ? '-' : '').\App\Support\Money::format(abs($group['total'])) }}
                            </td>
                            <td colspan="2"></td>
                        </tr>
                    </tbody>
                @empty
                    <tbody>
                        <tr>
                            <td colspan="12" class="px-4 py-6 text-center text-gray-500">Nenhum lançamento cadastrado.</td>
                        </tr>
                    </tbody>
                @endforelse
            @else
                <tbody class="divide-y divide-gray-100">
                    @forelse ($transactions as $transaction)
                        @include('livewire.transactions._row', ['transaction' => $transaction])
                    @empty
                        <tr>
                            <td colspan="12" class="px-4 py-6 text-center text-gray-500">Nenhum lançamento cadastrado.</td>
                        </tr>
                    @endforelse
                </tbody>
            @endif
        </table>
    </div>

    <div class="mt-4">{{ $groupByCategory ? '' : $transactions->links() }}</div>

    <div x-data="{ open: @entangle('payingId') }" x-show="open" x-transition.opacity.duration.350ms style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 px-4" x-on:keydown.escape.window="$wire.closePay()">
        <div x-show="open" x-transition:enter="transition ease-out duration-350" x-transition:enter-start="scale-95 opacity-0" x-transition:enter-end="scale-100 opacity-100" x-transition:leave="transition ease-in duration-250" x-transition:leave-start="scale-100 opacity-100" x-transition:leave-end="scale-95 opacity-0" class="w-full max-w-sm rounded bg-white p-6 shadow-lg">
            @if ($payingTransaction)
                <h2 class="flex items-center gap-2 text-lg font-semibold text-gray-900"><x-icon name="check-circle" class="h-5 w-5" />Registrar pagamento</h2>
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
                        <label for="payAccountId" class="block text-sm font-medium text-gray-700">Conta <span class="text-red-600">*</span></label>
                        <select id="payAccountId" wire:model="payAccountId" class="mt-1 w-full rounded border-gray-300 px-3 py-2 shadow-sm focus:border-gray-500 focus:ring-gray-500">
                            @foreach ($accounts as $account)
                                <option value="{{ $account->id }}">{{ $account->name }}</option>
                            @endforeach
                        </select>
                        @error('payAccountId') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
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
            @endif
        </div>
    </div>

    <div x-data="{ open: @entangle('showCreateModal') }" x-show="open" x-transition.opacity.duration.350ms style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 px-4" x-on:keydown.escape.window="$wire.closeModal()">
        <div x-show="open" x-transition:enter="transition ease-out duration-350" x-transition:enter-start="scale-95 opacity-0" x-transition:enter-end="scale-100 opacity-100" x-transition:leave="transition ease-in duration-250" x-transition:leave-start="scale-100 opacity-100" x-transition:leave-end="scale-95 opacity-0" class="w-full max-w-2xl rounded bg-white p-6 shadow-lg">
            <h2 class="mb-4 flex items-center gap-2 text-lg font-semibold text-gray-900"><x-icon name="plus" class="h-5 w-5" />Novo lançamento</h2>
            @if ($showCreateModal)
                <livewire:transactions.create :modal="true" wire:key="create-transaction-modal" />
            @endif
        </div>
    </div>

    <div x-data="{ open: @entangle('editingTransactionId') }" x-show="open" x-transition.opacity.duration.350ms style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 px-4" x-on:keydown.escape.window="$wire.closeModal()">
        <div x-show="open" x-transition:enter="transition ease-out duration-350" x-transition:enter-start="scale-95 opacity-0" x-transition:enter-end="scale-100 opacity-100" x-transition:leave="transition ease-in duration-250" x-transition:leave-start="scale-100 opacity-100" x-transition:leave-end="scale-95 opacity-0" class="w-full max-w-2xl rounded bg-white p-6 shadow-lg">
            <h2 class="mb-4 flex items-center gap-2 text-lg font-semibold text-gray-900"><x-icon name="pencil-square" class="h-5 w-5" />Editar lançamento</h2>
            @if ($editingTransaction)
                <livewire:transactions.edit :transaction="$editingTransaction" :modal="true" wire:key="edit-transaction-modal-{{ $editingTransaction->id }}" />
            @endif
        </div>
    </div>
</div>
