<div>
    <div class="mb-4 flex justify-end">
        @can('create_people')
            <a href="{{ route('people.create') }}" class="rounded bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700">
                Nova pessoa
            </a>
        @endcan
    </div>

    <div class="overflow-hidden rounded border border-gray-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                <tr>
                    <th class="px-4 py-3">Nome</th>
                    <th class="px-4 py-3">Ativo</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($people as $person)
                    <tr>
                        <td class="px-4 py-3">{{ $person->name }}</td>
                        <td class="px-4 py-3">{{ $person->active ? 'Sim' : 'Não' }}</td>
                        <td class="px-4 py-3 text-right">
                            @can('update_people')
                                <a href="{{ route('people.edit', $person) }}" class="text-gray-600 hover:text-gray-900">Editar</a>
                            @endcan
                            @can('delete_people')
                                <button type="button" x-on:click="confirmAction('Excluir esta pessoa?', { confirmButtonText: 'Excluir' }).then((confirmed) => confirmed && $wire.delete({{ $person->id }}))" class="ml-3 text-red-600 hover:text-red-800">Excluir</button>
                            @endcan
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
</div>
