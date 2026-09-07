<div>
    <div class="mb-4 flex justify-end">
        @can('create_users')
            <a href="{{ route('users.create') }}" class="rounded bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700">
                Novo usuário
            </a>
        @endcan
    </div>

    <div class="overflow-hidden rounded border border-gray-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                <tr>
                    <th class="px-4 py-3">Nome</th>
                    <th class="px-4 py-3">E-mail</th>
                    <th class="px-4 py-3">Papéis</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($users as $user)
                    <tr>
                        <td class="px-4 py-3">{{ $user->name }}</td>
                        <td class="px-4 py-3">{{ $user->email }}</td>
                        <td class="px-4 py-3">{{ $user->roles->pluck('name')->implode(', ') }}</td>
                        <td class="px-4 py-3 text-right">
                            @can('update_users')
                                <a href="{{ route('users.edit', $user) }}" class="text-gray-600 hover:text-gray-900">Editar</a>
                            @endcan
                            @can('delete_users')
                                <button type="button" x-on:click="confirmAction('Excluir este usuário?', { confirmButtonText: 'Excluir' }).then((confirmed) => confirmed && $wire.delete({{ $user->id }}))" class="ml-3 text-red-600 hover:text-red-800">Excluir</button>
                            @endcan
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
