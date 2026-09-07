<div>
    <div class="mb-4 flex justify-end">
        @can('create_permissions')
            <a href="{{ route('permissions.create') }}" class="rounded bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700">
                Nova permissão
            </a>
        @endcan
    </div>

    <div class="overflow-hidden rounded border border-gray-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                <tr>
                    <th class="px-4 py-3">Nome</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($permissions as $permission)
                    <tr>
                        <td class="px-4 py-3">{{ $permission->name }}</td>
                        <td class="px-4 py-3 text-right">
                            @can('update_permissions')
                                <a href="{{ route('permissions.edit', $permission) }}" class="text-gray-600 hover:text-gray-900">Editar</a>
                            @endcan
                            @can('delete_permissions')
                                <button type="button" x-on:click="confirmAction('Excluir esta permissão?', { confirmButtonText: 'Excluir' }).then((confirmed) => confirmed && $wire.delete({{ $permission->id }}))" class="ml-3 text-red-600 hover:text-red-800">Excluir</button>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="2" class="px-4 py-6 text-center text-gray-500">Nenhuma permissão cadastrada.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $permissions->links() }}</div>
</div>
