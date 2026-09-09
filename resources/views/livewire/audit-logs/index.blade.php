<div>
    <div class="mb-4 rounded border border-gray-200 bg-white p-4">
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
            <div>
                <label class="block text-xs font-medium text-gray-500">Buscar na descrição</label>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Descrição..." class="mt-1 w-full rounded border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-gray-500 focus:ring-gray-500">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500">Evento</label>
                <select wire:model.live="filterEvent" class="mt-1 w-full rounded border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-gray-500 focus:ring-gray-500">
                    <option value="">Todos</option>
                    @foreach ($events as $event)
                        <option value="{{ $event }}">{{ \App\Models\AuditLog::EVENT_LABELS[$event] ?? $event }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500">Usuário</label>
                <select wire:model.live="filterUser" class="mt-1 w-full rounded border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-gray-500 focus:ring-gray-500">
                    <option value="">Todos</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500">Data</label>
                <input type="date" wire:model.live="filterDate" class="mt-1 w-full rounded border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-gray-500 focus:ring-gray-500">
            </div>
        </div>
        <div class="mt-3">
            <button type="button" wire:click="clearFilters" class="text-sm text-gray-600 hover:text-gray-900">Limpar filtros</button>
        </div>
    </div>

    <div class="overflow-x-auto rounded border border-gray-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-800 text-xs font-semibold uppercase tracking-wide text-gray-100">
                <tr>
                    <th class="px-4 py-3">Data/Hora</th>
                    <th class="px-4 py-3">Usuário</th>
                    <th class="px-4 py-3">Evento</th>
                    <th class="px-4 py-3">Descrição</th>
                    <th class="px-4 py-3">Registro</th>
                    <th class="px-4 py-3">IP</th>
                    <th class="px-4 py-3 text-center">Ação</th>
                </tr>
            </thead>
            @forelse ($logs as $log)
                <tbody class="divide-y divide-gray-100" x-data="{ open: false }">
                    <tr>
                        <td class="whitespace-nowrap px-4 py-3">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $log->user?->name ?? '—' }}</td>
                        <td class="whitespace-nowrap px-4 py-3">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $log->eventBadgeClass() }}">
                                {{ $log->eventLabel() }}
                            </span>
                        </td>
                        <td class="px-4 py-3">{{ $log->description }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-gray-500">{{ $log->auditableLabel() ?? '—' }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-gray-500">{{ $log->ip_address ?? '—' }}</td>
                        <td class="whitespace-nowrap px-4 py-3">
                            @if ($log->changes)
                                <div class="flex items-center justify-center">
                                    <button type="button" x-on:click="open = !open" class="rounded bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700 hover:bg-gray-200" x-text="open ? 'Ocultar' : 'Detalhes'"></button>
                                </div>
                            @endif
                        </td>
                    </tr>
                    @if ($log->changes)
                        <tr x-show="open" style="display: none;">
                            <td colspan="7" class="bg-gray-50 px-4 py-3">
                                <pre class="overflow-x-auto text-xs text-gray-700">{{ json_encode($log->changes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                            </td>
                        </tr>
                    @endif
                </tbody>
            @empty
                <tbody>
                    <tr>
                        <td colspan="7" class="px-4 py-6 text-center text-gray-500">Nenhum registro de auditoria encontrado.</td>
                    </tr>
                </tbody>
            @endforelse
        </table>
    </div>

    <div class="mt-4">{{ $logs->links() }}</div>
</div>
