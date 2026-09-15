<div>
    <div class="mb-4 paper-panel p-4">
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
            <div>
                <label class="filter-label">Buscar</label>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Nome ou e-mail..." class="field-input-sm">
            </div>
            <div>
                <label class="filter-label">Papel</label>
                <select wire:model.live="filterRole" class="field-input-sm">
                    <option value="">Todos</option>
                    @foreach ($allRoles as $role)
                        <option value="{{ $role }}">{{ $role }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="mt-3">
            <button type="button" wire:click="clearFilters" class="text-sm text-ink-soft hover:text-ink">Limpar filtros</button>
        </div>
    </div>

    <div class="mb-4 flex justify-end">
        @can('create_users')
            <button type="button" wire:click="openCreate" class="btn-primary">
                <x-icon name="plus" class="h-4 w-4" />
                Novo usuário
            </button>
        @endcan
    </div>

    <div class="overflow-x-auto rounded-lg border border-rule bg-surface">
        <table class="ledger-table w-full text-left text-sm">
            <thead>
                <tr>
                    @foreach (['name' => 'Nome', 'email' => 'E-mail'] as $column => $label)
                        <th class="px-4 py-3">
                            <button type="button" wire:click="sort('{{ $column }}')" class="flex items-center gap-1 whitespace-nowrap hover:text-white">
                                {{ $label }}
                                @if ($sortBy === $column)
                                    <span>{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                                @endif
                            </button>
                        </th>
                    @endforeach
                    <th class="px-4 py-3">Papéis</th>
                    <th class="px-4 py-3 text-center">Ação</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td class="px-4 py-3">{{ $user->name }}</td>
                        <td class="px-4 py-3">{{ $user->email }}</td>
                        <td class="px-4 py-3">{{ $user->roles->pluck('name')->implode(', ') }}</td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-center gap-2">
                                @can('update_users')
                                    <button type="button" wire:click="openEdit({{ $user->id }})" class="btn-edit"><x-icon name="pencil-square" class="h-3.5 w-3.5" />Editar</button>
                                @endcan
                                @can('delete_users')
                                    <button type="button" x-on:click="confirmAction('Excluir este usuário?', { confirmButtonText: 'Excluir' }).then((confirmed) => confirmed && $wire.delete({{ $user->id }}))" class="btn-delete"><x-icon name="trash" class="h-3.5 w-3.5" />Excluir</button>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-6 text-center text-ink-soft">Nenhum usuário cadastrado.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $users->links() }}</div>

    <div x-data="{ open: @entangle('showCreateModal') }" x-show="open" x-transition.opacity.duration.350ms style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 px-4" x-on:keydown.escape.window="$wire.closeModal()">
        <div x-show="open" x-transition:enter="transition ease-out duration-350" x-transition:enter-start="scale-95 opacity-0" x-transition:enter-end="scale-100 opacity-100" x-transition:leave="transition ease-in duration-250" x-transition:leave-start="scale-100 opacity-100" x-transition:leave-end="scale-95 opacity-0" class="w-full max-w-lg rounded-lg border border-rule bg-surface p-6 shadow-lg">
            <h2 class="mb-4 flex items-center gap-2 font-serif text-xl text-ink"><x-icon name="plus" class="h-5 w-5" />Novo usuário</h2>
            @if ($showCreateModal)
                <livewire:users.create :modal="true" wire:key="create-user-modal" />
            @endif
        </div>
    </div>

    <div x-data="{ open: @entangle('editingUserId') }" x-show="open" x-transition.opacity.duration.350ms style="display: none;" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 px-4" x-on:keydown.escape.window="$wire.closeModal()">
        <div x-show="open" x-transition:enter="transition ease-out duration-350" x-transition:enter-start="scale-95 opacity-0" x-transition:enter-end="scale-100 opacity-100" x-transition:leave="transition ease-in duration-250" x-transition:leave-start="scale-100 opacity-100" x-transition:leave-end="scale-95 opacity-0" class="w-full max-w-lg rounded-lg border border-rule bg-surface p-6 shadow-lg">
            <h2 class="mb-4 flex items-center gap-2 font-serif text-xl text-ink"><x-icon name="pencil-square" class="h-5 w-5" />Editar usuário</h2>
            @if ($editingUser)
                <livewire:users.edit :user="$editingUser" :modal="true" wire:key="edit-user-modal-{{ $editingUser->id }}" />
            @endif
        </div>
    </div>
</div>
