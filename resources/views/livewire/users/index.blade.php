<div>
    <div class="mb-4 rounded border border-gray-200 bg-white p-4">
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
            <div>
                <label class="block text-xs font-medium text-gray-500">Buscar</label>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Nome ou e-mail..." class="mt-1 w-full rounded border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-gray-500 focus:ring-gray-500">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500">Papel</label>
                <select wire:model.live="filterRole" class="mt-1 w-full rounded border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-gray-500 focus:ring-gray-500">
                    <option value="">Todos</option>
                    @foreach ($allRoles as $role)
                        <option value="{{ $role }}">{{ $role }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="mt-3">
            <button type="button" wire:click="clearFilters" class="text-sm text-gray-600 hover:text-gray-900">Limpar filtros</button>
        </div>
    </div>

    <div class="mb-4 flex justify-end">
        @can('create_users')
            <a href="{{ route('users.create') }}" class="rounded bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700">
                Novo usuário
            </a>
        @endcan
    </div>

    <div class="overflow-x-auto rounded border border-gray-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-800 text-xs font-semibold uppercase tracking-wide text-gray-100">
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
            <tbody class="divide-y divide-gray-100">
                @forelse ($users as $user)
                    <tr>
                        <td class="px-4 py-3">{{ $user->name }}</td>
                        <td class="px-4 py-3">{{ $user->email }}</td>
                        <td class="px-4 py-3">{{ $user->roles->pluck('name')->implode(', ') }}</td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-center gap-2">
                                @can('update_users')
                                    <a href="{{ route('users.edit', $user) }}" class="rounded bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700 hover:bg-gray-200">Editar</a>
                                @endcan
                                @can('delete_users')
                                    <button type="button" x-on:click="confirmAction('Excluir este usuário?', { confirmButtonText: 'Excluir' }).then((confirmed) => confirmed && $wire.delete({{ $user->id }}))" class="rounded bg-red-100 px-2.5 py-1 text-xs font-medium text-red-800 hover:bg-red-200">Excluir</button>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-6 text-center text-gray-500">Nenhum usuário cadastrado.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $users->links() }}</div>
</div>
