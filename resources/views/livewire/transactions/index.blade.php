<div>
    <div class="mb-4 paper-panel p-4">
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-4 lg:grid-cols-8">
            <div>
                <label class="filter-label">Competência</label>
                <input type="month" wire:model.live="filterCompetency" class="field-input-sm">
            </div>
            <div>
                <label class="filter-label">Tipo</label>
                <select wire:model.live="filterType" class="field-input-sm">
                    <option value="">Todos</option>
                    <option value="income">Entrada</option>
                    <option value="expense">Saída</option>
                    <option value="transfer">Movimentação de conta</option>
                </select>
            </div>
            <div>
                <label class="filter-label">Status</label>
                <select wire:model.live="filterStatus" class="field-input-sm">
                    <option value="">Todos</option>
                    <option value="paid">Pago</option>
                    <option value="received">Recebido</option>
                    <option value="overdue">Atrasado</option>
                    <option value="pending">Pendente</option>
                    <option value="transferred">Concluída</option>
                </select>
            </div>
            <div>
                <label class="filter-label">Pessoa</label>
                <select wire:model.live="filterPerson" class="field-input-sm">
                    <option value="">Todas</option>
                    @foreach ($people as $person)
                        <option value="{{ $person->id }}">{{ $person->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="filter-label">Conta</label>
                <select wire:model.live="filterAccount" class="field-input-sm">
                    <option value="">Todas</option>
                    @foreach ($accounts as $account)
                        <option value="{{ $account->id }}">{{ $account->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="filter-label">Categoria</label>
                <select wire:model.live="filterCategory" class="field-input-sm">
                    <option value="">Todas</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="filter-label">Vencimento de</label>
                <input type="date" wire:model.live="filterDueFrom" class="field-input-sm">
            </div>
            <div>
                <label class="filter-label">Vencimento até</label>
                <input type="date" wire:model.live="filterDueTo" class="field-input-sm">
            </div>
        </div>
        <div class="mt-3 flex items-center justify-between">
            <button type="button" wire:click="clearFilters" class="text-sm text-ink-soft hover:text-ink">Limpar filtros</button>
            <label class="flex items-center gap-2 text-sm text-ink-soft">
                <input type="checkbox" wire:model.live="groupByCategory" class="rounded border-rule text-ink focus:ring-gold">
                Agrupar por categoria
            </label>
        </div>
    </div>

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex gap-6 text-sm">
            <p class="text-ink-soft">Entradas <span class="font-serif text-base font-medium text-green-700">R$ {{ \App\Support\Money::format($income) }}</span></p>
            <p class="text-ink-soft">Saídas <span class="font-serif text-base font-medium text-red-700">R$ -{{ \App\Support\Money::format($expense) }}</span></p>
            <p class="text-ink-soft">Previsão de saídas <span class="font-serif text-base font-medium text-red-700">R$ -{{ \App\Support\Money::format($projectedExpense) }}</span></p>
            <p class="text-ink-soft">Saldo <span class="font-serif text-base font-medium {{ ($income - $expense) >= 0 ? 'text-green-700' : 'text-red-700' }}">R$ {{ \App\Support\Money::format($income - $expense) }}</span></p>
        </div>
        <div class="flex gap-2">
            <button type="button" wire:click="exportPdf" class="btn-ghost border border-rule">
                <x-icon name="clipboard-document-list" class="h-4 w-4" />
                Exportar PDF
            </button>
            <button type="button" wire:click="exportExcel" class="btn-ghost border border-rule">
                <x-icon name="chart-bar" class="h-4 w-4" />
                Exportar Excel
            </button>
            @can('create_transactions')
                <button type="button" wire:click="openCreate" class="btn-primary">
                    <x-icon name="plus" class="h-4 w-4" />
                    Novo lançamento
                </button>
            @endcan
        </div>
    </div>

    <div class="overflow-x-auto rounded-lg border border-rule bg-surface">
        <table class="ledger-table w-full text-left text-sm">
            <thead>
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
                    <tbody>
                        @foreach ($group['transactions'] as $transaction)
                            @include('livewire.transactions._row', ['transaction' => $transaction])
                        @endforeach
                        <tr class="bg-gold-soft font-semibold">
                            <td colspan="9" class="px-4 py-2 text-right text-ink">Total {{ $group['category']?->name ?? 'Sem categoria' }}</td>
                            <td class="whitespace-nowrap px-4 py-2 text-right {{ $group['total'] < 0 ? 'text-red-800' : 'text-green-800' }}">
                                {{ ($group['total'] < 0 ? '-' : '').\App\Support\Money::format(abs($group['total'])) }}
                            </td>
                            <td colspan="2"></td>
                        </tr>
                    </tbody>
                @empty
                    <tbody>
                        <tr>
                            <td colspan="12" class="px-4 py-6 text-center text-ink-soft">Nenhum lançamento cadastrado.</td>
                        </tr>
                    </tbody>
                @endforelse
            @else
                <tbody>
                    @forelse ($transactions as $transaction)
                        @include('livewire.transactions._row', ['transaction' => $transaction])
                    @empty
                        <tr>
                            <td colspan="12" class="px-4 py-6 text-center text-ink-soft">Nenhum lançamento cadastrado.</td>
                        </tr>
                    @endforelse
                </tbody>
            @endif
        </table>
    </div>

    <div class="mt-4">{{ $groupByCategory ? '' : $transactions->links() }}</div>

    <div x-data="{ open: @entangle('payingId') }" x-show="open" x-transition.opacity.duration.350ms style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 px-4" x-on:keydown.escape.window="$wire.closePay()">
        <div x-show="open" x-transition:enter="transition ease-out duration-350" x-transition:enter-start="scale-95 opacity-0" x-transition:enter-end="scale-100 opacity-100" x-transition:leave="transition ease-in duration-250" x-transition:leave-start="scale-100 opacity-100" x-transition:leave-end="scale-95 opacity-0" class="w-full max-w-sm rounded-lg border border-rule bg-surface p-6 shadow-lg">
            @if ($payingTransaction)
                <h2 class="flex items-center gap-2 font-serif text-xl text-ink"><x-icon name="check-circle" class="h-5 w-5" />Registrar pagamento</h2>
                <p class="mt-1 text-sm text-ink-soft">{{ $payingTransaction->description }}</p>

                <form wire:submit="confirmPay" class="mt-4 flex flex-col gap-4">
                    <div>
                        <label for="payAmount" class="field-label">Valor pago <span class="text-red-600">*</span></label>
                        <div class="field-money">
                            <span class="pl-3 text-sm text-ink-soft">R$</span>
                            <input type="text" id="payAmount" inputmode="numeric" placeholder="0,00" value="{{ $payAmount }}"
                                x-on:input="$event.target.value = moneyMask($event.target.value); $wire.payAmount = $event.target.value"
                                class="w-full border-0 bg-transparent px-2 py-2 focus:ring-0">
                        </div>
                        @error('payAmount') <p class="field-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="payAccountId" class="field-label">Conta <span class="text-red-600">*</span></label>
                        <select id="payAccountId" wire:model="payAccountId" class="field-input">
                            @foreach ($accounts as $account)
                                <option value="{{ $account->id }}">{{ $account->name }}</option>
                            @endforeach
                        </select>
                        @error('payAccountId') <p class="field-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="payPaidAt" class="field-label">Data de pagamento <span class="text-red-600">*</span></label>
                        <input type="date" id="payPaidAt" wire:model="payPaidAt" class="field-input">
                        @error('payPaidAt') <p class="field-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="mt-2 flex justify-end gap-3">
                        <button type="button" wire:click="closePay" class="btn-ghost">Cancelar</button>
                        <button type="submit" class="btn-primary">Confirmar pagamento</button>
                    </div>
                </form>
            @endif
        </div>
    </div>

    <div x-data="{ open: @entangle('showCreateModal') }" x-show="open" x-transition.opacity.duration.350ms style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 px-4" x-on:keydown.escape.window="$wire.closeModal()">
        <div x-show="open" x-transition:enter="transition ease-out duration-350" x-transition:enter-start="scale-95 opacity-0" x-transition:enter-end="scale-100 opacity-100" x-transition:leave="transition ease-in duration-250" x-transition:leave-start="scale-100 opacity-100" x-transition:leave-end="scale-95 opacity-0" class="w-full max-w-2xl rounded-lg border border-rule bg-surface p-6 shadow-lg">
            <h2 class="mb-4 flex items-center gap-2 font-serif text-xl text-ink"><x-icon name="plus" class="h-5 w-5" />Novo lançamento</h2>
            @if ($showCreateModal)
                <livewire:transactions.create :modal="true" wire:key="create-transaction-modal" />
            @endif
        </div>
    </div>

    <div x-data="{ open: @entangle('editingTransactionId') }" x-show="open" x-transition.opacity.duration.350ms style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 px-4" x-on:keydown.escape.window="$wire.closeModal()">
        <div x-show="open" x-transition:enter="transition ease-out duration-350" x-transition:enter-start="scale-95 opacity-0" x-transition:enter-end="scale-100 opacity-100" x-transition:leave="transition ease-in duration-250" x-transition:leave-start="scale-100 opacity-100" x-transition:leave-end="scale-95 opacity-0" class="w-full max-w-2xl rounded-lg border border-rule bg-surface p-6 shadow-lg">
            <h2 class="mb-4 flex items-center gap-2 font-serif text-xl text-ink"><x-icon name="pencil-square" class="h-5 w-5" />Editar lançamento</h2>
            @if ($editingTransaction)
                <livewire:transactions.edit :transaction="$editingTransaction" :modal="true" wire:key="edit-transaction-modal-{{ $editingTransaction->id }}" />
            @endif
        </div>
    </div>
</div>
