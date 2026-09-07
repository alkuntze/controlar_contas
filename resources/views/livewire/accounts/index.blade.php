<div>
    <div class="mb-4 flex justify-end">
        @can('create_accounts')
            <a href="{{ route('accounts.create') }}" class="rounded bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700">
                Nova conta
            </a>
        @endcan
    </div>

    <div class="overflow-hidden rounded border border-gray-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                <tr>
                    <th class="px-4 py-3">Nome</th>
                    <th class="px-4 py-3">Tipo</th>
                    <th class="px-4 py-3">Instituição</th>
                    <th class="px-4 py-3">Ativo</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($accounts as $account)
                    <tr>
                        <td class="px-4 py-3">{{ $account->name }}</td>
                        <td class="px-4 py-3">{{ $account->typeLabel() }}</td>
                        <td class="px-4 py-3">{{ $account->institution }}</td>
                        <td class="px-4 py-3">{{ $account->active ? 'Sim' : 'Não' }}</td>
                        <td class="px-4 py-3 text-right">
                            @can('update_accounts')
                                <a href="{{ route('accounts.edit', $account) }}" class="text-gray-600 hover:text-gray-900">Editar</a>
                            @endcan
                            @can('delete_accounts')
                                <button type="button" x-on:click="confirmAction('Excluir esta conta?', { confirmButtonText: 'Excluir' }).then((confirmed) => confirmed && $wire.delete({{ $account->id }}))" class="ml-3 text-red-600 hover:text-red-800">Excluir</button>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-6 text-center text-gray-500">Nenhuma conta cadastrada.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $accounts->links() }}</div>
</div>
