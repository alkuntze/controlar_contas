<div>
    <div class="mb-4 rounded border border-gray-200 bg-white p-4">
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
            <div>
                <label class="block text-xs font-medium text-gray-500">Buscar por nome</label>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Nome..." class="mt-1 w-full rounded border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-gray-500 focus:ring-gray-500">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500">Ativo</label>
                <select wire:model.live="filterActive" class="mt-1 w-full rounded border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-gray-500 focus:ring-gray-500">
                    <option value="">Todos</option>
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
        @can('create_people')
            <button type="button" wire:click="openCreate" class="flex items-center gap-2 rounded bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700">
                <x-icon name="plus" class="h-4 w-4" />
                Nova pessoa
            </button>
        @endcan
    </div>

    <div class="overflow-x-auto rounded border border-gray-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-800 text-xs font-semibold uppercase tracking-wide text-gray-100">
                <tr>
                    @foreach (['name' => 'Nome', 'active' => 'Ativo'] as $column => $label)
                        <th class="px-4 py-3">
                            <button type="button" wire:click="sort('{{ $column }}')" class="flex items-center gap-1 whitespace-nowrap hover:text-white">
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
            <tbody class="divide-y divide-gray-100">
                @forelse ($people as $person)
                    <tr>
                        <td class="px-4 py-3">{{ $person->name }}</td>
                        <td class="px-4 py-3">{{ $person->active ? 'Sim' : 'Não' }}</td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-center gap-2">
                                @can('update_people')
                                    <button type="button" wire:click="openEdit({{ $person->id }})" class="flex items-center gap-1 rounded bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700 hover:bg-gray-200"><x-icon name="pencil-square" class="h-3.5 w-3.5" />Editar</button>
                                @endcan
                                @can('delete_people')
                                    <button type="button" x-on:click="confirmAction('Excluir esta pessoa?', { confirmButtonText: 'Excluir' }).then((confirmed) => confirmed && $wire.delete({{ $person->id }}))" class="flex items-center gap-1 rounded bg-red-100 px-2.5 py-1 text-xs font-medium text-red-800 hover:bg-red-200"><x-icon name="trash" class="h-3.5 w-3.5" />Excluir</button>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="px-4 py-6 text-center text-gray-500">Nenhuma pessoa cadastrada.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $people->links() }}</div>

    <div x-data="{ open: @entangle('showCreateModal') }" x-show="open" x-transition.opacity.duration.350ms style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 px-4" x-on:keydown.escape.window="$wire.closeModal()">
        <div x-show="open" x-transition:enter="transition ease-out duration-350" x-transition:enter-start="scale-95 opacity-0" x-transition:enter-end="scale-100 opacity-100" x-transition:leave="transition ease-in duration-250" x-transition:leave-start="scale-100 opacity-100" x-transition:leave-end="scale-95 opacity-0" class="w-full max-w-lg rounded bg-white p-6 shadow-lg">
            <h2 class="mb-4 flex items-center gap-2 text-lg font-semibold text-gray-900"><x-icon name="plus" class="h-5 w-5" />Nova pessoa</h2>
            @if ($showCreateModal)
                <livewire:people.create :modal="true" wire:key="create-person-modal" />
            @endif
        </div>
    </div>

    <div x-data="{ open: @entangle('editingPersonId') }" x-show="open" x-transition.opacity.duration.350ms style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 px-4" x-on:keydown.escape.window="$wire.closeModal()">
        <div x-show="open" x-transition:enter="transition ease-out duration-350" x-transition:enter-start="scale-95 opacity-0" x-transition:enter-end="scale-100 opacity-100" x-transition:leave="transition ease-in duration-250" x-transition:leave-start="scale-100 opacity-100" x-transition:leave-end="scale-95 opacity-0" class="w-full max-w-lg rounded bg-white p-6 shadow-lg">
            <h2 class="mb-4 flex items-center gap-2 text-lg font-semibold text-gray-900"><x-icon name="pencil-square" class="h-5 w-5" />Editar pessoa</h2>
            @if ($editingPerson)
                <livewire:people.edit :person="$editingPerson" :modal="true" wire:key="edit-person-modal-{{ $editingPerson->id }}" />
            @endif
        </div>
    </div>
</div>
