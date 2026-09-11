<div>
    <div class="mb-4 rounded border border-gray-200 bg-white p-4">
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
            <div>
                <label class="block text-xs font-medium text-gray-500">Buscar por descrição</label>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Descrição..." class="mt-1 w-full rounded border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-gray-500 focus:ring-gray-500">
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
                <label class="block text-xs font-medium text-gray-500">Conta</label>
                <select wire:model.live="filterAccount" class="mt-1 w-full rounded border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-gray-500 focus:ring-gray-500">
                    <option value="">Todas</option>
                    @foreach ($accounts as $account)
                        <option value="{{ $account->id }}">{{ $account->name }}</option>
                    @endforeach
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
                <label class="block text-xs font-medium text-gray-500">Ativa</label>
                <select wire:model.live="filterActive" class="mt-1 w-full rounded border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-gray-500 focus:ring-gray-500">
                    <option value="">Todas</option>
                    <option value="1">Sim</option>
                    <option value="0">Não</option>
                </select>
            </div>
        </div>
        <div class="mt-3">
            <button type="button" wire:click="clearFilters" class="text-sm text-gray-600 hover:text-gray-900">Limpar filtros</button>
        </div>
    </div>

    <div class="mb-4 flex justify-end">
        @can('create_recurring_bills')
            <button type="button" wire:click="openCreate" class="flex items-center gap-2 rounded bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700">
                <x-icon name="plus" class="h-4 w-4" />
                Nova conta recorrente
            </button>
        @endcan
    </div>

    <div class="overflow-x-auto rounded border border-gray-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-800 text-xs font-semibold uppercase tracking-wide text-gray-100">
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
            <tbody class="divide-y divide-gray-100">
                @forelse ($recurringBills as $bill)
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
                                <span class="text-xs text-gray-400">Inativa</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-center gap-2">
                                @can('update_recurring_bills')
                                    <button type="button" wire:click="openEdit({{ $bill->id }})" class="flex items-center gap-1 rounded bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700 hover:bg-gray-200"><x-icon name="pencil-square" class="h-3.5 w-3.5" />Editar</button>
                                @endcan
                                @can('delete_recurring_bills')
                                    <button type="button" x-on:click="confirmAction('Excluir esta conta recorrente?', { confirmButtonText: 'Excluir' }).then((confirmed) => confirmed && $wire.delete({{ $bill->id }}))" class="flex items-center gap-1 rounded bg-red-100 px-2.5 py-1 text-xs font-medium text-red-800 hover:bg-red-200"><x-icon name="trash" class="h-3.5 w-3.5" />Excluir</button>
                                @endcan
                            </div>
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

    <div x-data="{ open: @entangle('showCreateModal') }" x-show="open" x-transition.opacity.duration.350ms style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 px-4" x-on:keydown.escape.window="$wire.closeModal()">
        <div x-show="open" x-transition:enter="transition ease-out duration-350" x-transition:enter-start="scale-95 opacity-0" x-transition:enter-end="scale-100 opacity-100" x-transition:leave="transition ease-in duration-250" x-transition:leave-start="scale-100 opacity-100" x-transition:leave-end="scale-95 opacity-0" class="w-full max-w-lg rounded bg-white p-6 shadow-lg">
            <h2 class="mb-4 flex items-center gap-2 text-lg font-semibold text-gray-900"><x-icon name="plus" class="h-5 w-5" />Nova conta recorrente</h2>
            @if ($showCreateModal)
                <livewire:recurring-bills.create :modal="true" wire:key="create-recurring-bill-modal" />
            @endif
        </div>
    </div>

    <div x-data="{ open: @entangle('editingRecurringBillId') }" x-show="open" x-transition.opacity.duration.350ms style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 px-4" x-on:keydown.escape.window="$wire.closeModal()">
        <div x-show="open" x-transition:enter="transition ease-out duration-350" x-transition:enter-start="scale-95 opacity-0" x-transition:enter-end="scale-100 opacity-100" x-transition:leave="transition ease-in duration-250" x-transition:leave-start="scale-100 opacity-100" x-transition:leave-end="scale-95 opacity-0" class="w-full max-w-lg rounded bg-white p-6 shadow-lg">
            <h2 class="mb-4 flex items-center gap-2 text-lg font-semibold text-gray-900"><x-icon name="pencil-square" class="h-5 w-5" />Editar conta recorrente</h2>
            @if ($editingRecurringBill)
                <livewire:recurring-bills.edit :recurring-bill="$editingRecurringBill" :modal="true" wire:key="edit-recurring-bill-modal-{{ $editingRecurringBill->id }}" />
            @endif
        </div>
    </div>
</div>
