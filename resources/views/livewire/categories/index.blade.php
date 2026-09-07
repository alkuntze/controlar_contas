<div>
    <div class="mb-4 flex justify-end">
        @can('create_categories')
            <a href="{{ route('categories.create') }}" class="rounded bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700">
                Nova categoria
            </a>
        @endcan
    </div>

    <div class="overflow-hidden rounded border border-gray-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                <tr>
                    <th class="px-4 py-3">Nome</th>
                    <th class="px-4 py-3">Tipo</th>
                    <th class="px-4 py-3">Categoria pai</th>
                    <th class="px-4 py-3">Ativa</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($categories as $category)
                    <tr>
                        <td class="px-4 py-3">{{ $category->name }}</td>
                        <td class="px-4 py-3">{{ $category->type === 'income' ? 'Entrada' : 'Saída' }}</td>
                        <td class="px-4 py-3">{{ $category->parent?->name }}</td>
                        <td class="px-4 py-3">{{ $category->active ? 'Sim' : 'Não' }}</td>
                        <td class="px-4 py-3 text-right">
                            @can('update_categories')
                                <a href="{{ route('categories.edit', $category) }}" class="text-gray-600 hover:text-gray-900">Editar</a>
                            @endcan
                            @can('delete_categories')
                                <button type="button" x-on:click="confirmAction('Excluir esta categoria?', { confirmButtonText: 'Excluir' }).then((confirmed) => confirmed && $wire.delete({{ $category->id }}))" class="ml-3 text-red-600 hover:text-red-800">Excluir</button>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-6 text-center text-gray-500">Nenhuma categoria cadastrada.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $categories->links() }}</div>
</div>
