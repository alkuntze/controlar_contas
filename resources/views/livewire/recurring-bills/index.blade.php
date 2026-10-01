<div>
    <div class="mb-4 paper-panel p-4">
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
            <div>
                <label class="filter-label">Buscar por descrição</label>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Descrição..." class="field-input-sm">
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
                <label class="filter-label">Conta</label>
                <select wire:model.live="filterAccount" class="field-input-sm">
                    <option value="">Todas</option>
                    @foreach ($accounts as $account)
                        <option value="{{ $account->id }}">{{ $account->name }}</option>
                    @endforeach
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
                <label class="filter-label">Ativa</label>
                <select wire:model.live="filterActive" class="field-input-sm">
                    <option value="">Todas</option>
                    <option value="1">Sim</option>
                    <option value="0">Não</option>
                </select>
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

    <div class="mb-4 flex justify-end">
        @can('create_recurring_bills')
            <button type="button" wire:click="openCreate" class="btn-primary">
                <x-icon name="plus" class="h-4 w-4" />
                Nova conta recorrente
            </button>
        @endcan
    </div>

    <div class="overflow-x-auto rounded-lg border border-rule bg-surface">
        <table class="ledger-table w-full text-left text-sm">
            <thead>
                <tr>
                    <th class="px-4 py-3">
                        <button type="button" wire:click="sort('description')" class="flex items-center gap-1 whitespace-nowrap hover:text-white">
                            Descrição
                            @if ($sortBy === 'description')
                                <span>{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                            @endif
                        </button>
                    </th>
                    <th class="px-4 py-3">Categoria</th>
                    <th class="px-4 py-3">Conta</th>
                    <th class="px-4 py-3">Pessoa</th>
                    <th class="px-4 py-3">
                        <button type="button" wire:click="sort('due_day')" class="flex items-center gap-1 whitespace-nowrap hover:text-white">
                            Dia vencimento
                            @if ($sortBy === 'due_day')
                                <span>{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                            @endif
                        </button>
                    </th>
                    <th class="px-4 py-3 text-right">
                        <button type="button" wire:click="sort('default_amount')" class="ml-auto flex items-center gap-1 whitespace-nowrap hover:text-white">
                            Valor padrão
                            @if ($sortBy === 'default_amount')
                                <span>{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                            @endif
                        </button>
                    </th>
                    <th class="px-4 py-3">Este mês</th>
                    <th class="px-4 py-3 text-center">Ação</th>
                </tr>
            </thead>
            @if ($groupByCategory)
                @forelse ($groupedRecurringBills as $group)
                    <tbody>
                        @foreach ($group['bills'] as $bill)
                            @include('livewire.recurring-bills._row', ['bill' => $bill])
                        @endforeach
                        <tr class="bg-gold-soft font-semibold">
                            <td colspan="5" class="px-4 py-2 text-right text-ink">Total {{ $group['category']?->name ?? 'Sem categoria' }}</td>
                            <td class="whitespace-nowrap px-4 py-2 text-right text-red-800">
                                -{{ \App\Support\Money::format($group['total']) }}
                            </td>
                            <td colspan="2"></td>
                        </tr>
                    </tbody>
                @empty
                    <tbody>
                        <tr>
                            <td colspan="8" class="px-4 py-6 text-center text-ink-soft">Nenhuma conta recorrente cadastrada.</td>
                        </tr>
                    </tbody>
                @endforelse
            @else
                <tbody>
                    @forelse ($recurringBills as $bill)
                        @include('livewire.recurring-bills._row', ['bill' => $bill])
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-6 text-center text-ink-soft">Nenhuma conta recorrente cadastrada.</td>
                        </tr>
                    @endforelse
                </tbody>
            @endif
        </table>
    </div>

    <div class="mt-4">{{ $groupByCategory ? '' : $recurringBills->links() }}</div>

    <div x-data="{ open: @entangle('showCreateModal') }" x-show="open" x-transition.opacity.duration.350ms style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 px-4" x-on:keydown.escape.window="$wire.closeModal()">
        <div x-show="open" x-transition:enter="transition ease-out duration-350" x-transition:enter-start="scale-95 opacity-0" x-transition:enter-end="scale-100 opacity-100" x-transition:leave="transition ease-in duration-250" x-transition:leave-start="scale-100 opacity-100" x-transition:leave-end="scale-95 opacity-0" class="w-full max-w-lg rounded-lg border border-rule bg-surface p-6 shadow-lg">
            <h2 class="mb-4 flex items-center gap-2 font-serif text-xl text-ink"><x-icon name="plus" class="h-5 w-5" />Nova conta recorrente</h2>
            @if ($showCreateModal)
                <livewire:recurring-bills.create :modal="true" wire:key="create-recurring-bill-modal" />
            @endif
        </div>
    </div>

    <div x-data="{ open: @entangle('editingRecurringBillId') }" x-show="open" x-transition.opacity.duration.350ms style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 px-4" x-on:keydown.escape.window="$wire.closeModal()">
        <div x-show="open" x-transition:enter="transition ease-out duration-350" x-transition:enter-start="scale-95 opacity-0" x-transition:enter-end="scale-100 opacity-100" x-transition:leave="transition ease-in duration-250" x-transition:leave-start="scale-100 opacity-100" x-transition:leave-end="scale-95 opacity-0" class="w-full max-w-lg rounded-lg border border-rule bg-surface p-6 shadow-lg">
            <h2 class="mb-4 flex items-center gap-2 font-serif text-xl text-ink"><x-icon name="pencil-square" class="h-5 w-5" />Editar conta recorrente</h2>
            @if ($editingRecurringBill)
                <livewire:recurring-bills.edit :recurring-bill="$editingRecurringBill" :modal="true" wire:key="edit-recurring-bill-modal-{{ $editingRecurringBill->id }}" />
            @endif
        </div>
    </div>

    <div x-data="{ open: @entangle('launchingRecurringBillId') }" x-show="open" x-transition.opacity.duration.350ms style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 px-4" x-on:keydown.escape.window="$wire.closeLaunchModal()">
        <div x-show="open" x-transition:enter="transition ease-out duration-350" x-transition:enter-start="scale-95 opacity-0" x-transition:enter-end="scale-100 opacity-100" x-transition:leave="transition ease-in duration-250" x-transition:leave-start="scale-100 opacity-100" x-transition:leave-end="scale-95 opacity-0" class="w-full max-w-2xl rounded-lg border border-rule bg-surface p-6 shadow-lg">
            <h2 class="mb-4 flex items-center gap-2 font-serif text-xl text-ink"><x-icon name="plus" class="h-5 w-5" />Lançar este mês</h2>
            @if ($launchingRecurringBill)
                <livewire:transactions.create :modal="true" :recurring-bill-id="$launchingRecurringBill->id" wire:key="launch-recurring-bill-modal-{{ $launchingRecurringBill->id }}" />
            @endif
        </div>
    </div>
</div>
