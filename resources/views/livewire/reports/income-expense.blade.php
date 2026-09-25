<div>
    <div class="mb-4 paper-panel p-4">
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
            <div>
                <label class="filter-label">Competência</label>
                <input type="month" wire:model.live="filterCompetency" class="field-input-sm">
            </div>
            <div>
                <label class="filter-label">Tipo</label>
                <select wire:model.live="filterType" class="field-input-sm">
                    <option value="">Todos</option>
                    <option value="income">Entrada</option>
                    <option value="expense">Saída</option>
                </select>
            </div>
            <div>
                <label class="filter-label">Pessoa</label>
                <select wire:model.live="filterPerson" class="field-input-sm">
                    <option value="">Todas</option>
                    @foreach ($people as $person)
                        <option value="{{ $person->id }}">{{ $person->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="filter-label">Conta</label>
                <select wire:model.live="filterAccount" class="field-input-sm">
                    <option value="">Todas</option>
                    @foreach ($accounts as $account)
                        <option value="{{ $account->id }}">{{ $account->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="filter-label">Categoria</label>
                <select wire:model.live="filterCategory" class="field-input-sm">
                    <option value="">Todas</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="mt-3">
            <button type="button" wire:click="clearFilters" class="text-sm text-ink-soft hover:text-ink">Limpar filtros</button>
        </div>
    </div>

    <div class="mb-4 flex items-center justify-between">
        <div class="flex gap-6 text-sm">
            <p class="text-ink-soft">Entradas <span class="font-serif text-base font-medium text-green-700">R$ {{ \App\Support\Money::format($income) }}</span></p>
            <p class="text-ink-soft">Saídas <span class="font-serif text-base font-medium text-red-700">R$ -{{ \App\Support\Money::format($expense) }}</span></p>
            <p class="text-ink-soft">Saldo <span class="font-serif text-base font-medium {{ ($income - $expense) >= 0 ? 'text-green-700' : 'text-red-700' }}">R$ {{ \App\Support\Money::format($income - $expense) }}</span></p>
        </div>
        <div class="flex gap-2">
            <button type="button" wire:click="exportPdf" class="btn-ghost border border-rule">
                <x-icon name="clipboard-document-list" class="h-4 w-4" />
                Exportar PDF
            </button>
            <button type="button" wire:click="exportExcel" class="btn-ghost border border-rule">
                <x-icon name="clipboard-document-list" class="h-4 w-4" />
                Exportar Excel
            </button>
        </div>
    </div>

    <div class="overflow-x-auto rounded-lg border border-rule bg-surface">
        <table class="ledger-table w-full text-left text-sm">
            <thead>
                <tr>
                    <th class="px-4 py-3">Competência</th>
                    <th class="px-4 py-3">Vencimento</th>
                    <th class="px-4 py-3">Pagamento</th>
                    <th class="px-4 py-3">Tipo</th>
                    <th class="px-4 py-3">Descrição</th>
                    <th class="px-4 py-3">Pessoa</th>
                    <th class="px-4 py-3">Conta</th>
                    <th class="px-4 py-3">Categoria</th>
                    <th class="px-4 py-3 text-right">Valor</th>
                    <th class="px-4 py-3">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($transactions as $transaction)
                    <tr>
                        <td class="whitespace-nowrap px-4 py-3">{{ $transaction->competency_date->format('m/Y') }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $transaction->due_date?->format('d/m/Y') ?? '—' }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $transaction->paid_at?->format('d/m/Y') ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $transaction->type === 'income' ? 'Entrada' : 'Saída' }}</td>
                        <td class="px-4 py-3">{{ $transaction->description }}</td>
                        <td class="px-4 py-3">{{ $transaction->person?->name }}</td>
                        <td class="px-4 py-3">{{ $transaction->account->name }}</td>
                        <td class="px-4 py-3">{{ $transaction->category?->name }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right {{ $transaction->amountColorClass() }}">
                            {{ $transaction->formattedAmount() }}
                        </td>
                        <td class="whitespace-nowrap px-4 py-3">
                            <span class="badge {{ $transaction->statusBadgeClass() }}">{{ $transaction->statusLabel() }}</span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="px-4 py-6 text-center text-ink-soft">Nenhum lançamento encontrado para os filtros selecionados.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
