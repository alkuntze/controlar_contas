<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
    <a href="{{ route('reports.income-expense') }}" class="paper-panel flex items-start gap-3 p-5 transition-colors hover:border-gold">
        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-md bg-ink/5 text-ink">
            <x-icon name="banknotes" class="h-5 w-5" />
        </div>
        <div class="min-w-0">
            <p class="font-serif text-lg text-ink">Entradas e Saídas</p>
            <p class="mt-1 text-sm text-ink-soft">Listagem de lançamentos por período, com totais e exportação em PDF ou Excel.</p>
        </div>
    </a>
</div>
