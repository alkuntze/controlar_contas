<div>
    <div class="mb-4 paper-panel p-4">
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
            <div>
                <label class="filter-label">Buscar na descrição</label>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Descrição..." class="field-input-sm">
            </div>
            <div>
                <label class="filter-label">Evento</label>
                <select wire:model.live="filterEvent" class="field-input-sm">
                    <option value="">Todos</option>
                    @foreach ($events as $event)
                        <option value="{{ $event }}">{{ \App\Models\AuditLog::EVENT_LABELS[$event] ?? $event }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="filter-label">Usuário</label>
                <select wire:model.live="filterUser" class="field-input-sm">
                    <option value="">Todos</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="filter-label">Data</label>
                <input type="date" wire:model.live="filterDate" class="field-input-sm">
            </div>
        </div>
        <div class="mt-3">
            <button type="button" wire:click="clearFilters" class="text-sm text-ink-soft hover:text-ink">Limpar filtros</button>
        </div>
    </div>

    <div class="overflow-x-auto rounded-lg border border-rule bg-surface">
        <table class="ledger-table w-full text-left text-sm">
            <thead>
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
                <tbody class="divide-y divide-rule" x-data="{ open: false }">
                    <tr>
                        <td class="whitespace-nowrap px-4 py-3">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $log->user?->name ?? '—' }}</td>
                        <td class="whitespace-nowrap px-4 py-3">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $log->eventBadgeClass() }}">
                                {{ $log->eventLabel() }}
                            </span>
                        </td>
                        <td class="px-4 py-3">{{ $log->description }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-ink-soft">{{ $log->auditableLabel() ?? '—' }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-ink-soft">{{ $log->ip_address ?? '—' }}</td>
                        <td class="whitespace-nowrap px-4 py-3">
                            @if ($log->changes)
                                <div class="flex items-center justify-center">
                                    <button type="button" x-on:click="open = !open" class="btn-edit" x-text="open ? 'Ocultar' : 'Detalhes'"></button>
                                </div>
                            @endif
                        </td>
                    </tr>
                    @if ($log->changes)
                        <tr x-show="open" style="display: none;">
                            <td colspan="7" class="bg-paper px-4 py-3">
                                <pre class="overflow-x-auto text-xs text-ink-soft">{{ json_encode($log->changes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                            </td>
                        </tr>
                    @endif
                </tbody>
            @empty
                <tbody>
                    <tr>
                        <td colspan="7" class="px-4 py-6 text-center text-ink-soft">Nenhum registro de auditoria encontrado.</td>
                    </tr>
                </tbody>
            @endforelse
        </table>
    </div>

    <div class="mt-4">{{ $logs->links() }}</div>
</div>
