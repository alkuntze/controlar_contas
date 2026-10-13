<div class="flex flex-col gap-6">
    <div class="flex items-center justify-between gap-4">
        <div>
            <label for="dashboardCompetency" class="filter-label">Competência</label>
            <input type="month" id="dashboardCompetency" wire:model.live="competency" class="field-input-sm">
        </div>
    </div>

    @unless ($hasScope)
        <div class="rounded border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Sua conta ainda não está vinculada a uma pessoa cadastrada. Peça a um administrador para fazer essa associação, para que o Dashboard mostre seus dados financeiros.
        </div>
    @endunless

    {{-- KPIs --}}
    <div @class(['grid grid-cols-1 gap-4', 'lg:grid-cols-2' => $isAdmin])>
        <div class="paper-panel p-5">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-start">
                <div class="paper-panel min-w-0 flex-2 divide-y divide-rule">
                    <x-dashboard-kpi-row icon="arrow-trending-up" label="Entradas do mês" icon-class="bg-green-50 text-green-700" value-class="text-green-700">
                        R$ {{ \App\Support\Money::format($income) }}
                    </x-dashboard-kpi-row>
                    <x-dashboard-kpi-row icon="arrow-trending-down" label="Saídas do mês" icon-class="bg-red-50 text-red-700" value-class="text-red-700">
                        R$ -{{ \App\Support\Money::format($expense) }}
                    </x-dashboard-kpi-row>
                    <x-dashboard-kpi-row icon="scale" label="Saldo do mês" :icon-class="$balance >= 0 ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-700'" :value-class="$balance >= 0 ? 'text-green-700' : 'text-red-700'">
                        R$ {{ \App\Support\Money::format($balance) }}
                    </x-dashboard-kpi-row>
                    <x-dashboard-kpi-row icon="arrow-path" label="Previsão de saídas" icon-class="bg-red-50 text-red-700" value-class="text-red-700">
                        R$ -{{ \App\Support\Money::format($projectedExpense) }}
                    </x-dashboard-kpi-row>
                    <x-dashboard-kpi-row icon="scale" label="Saldo previsto" :icon-class="$projectedBalance >= 0 ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-700'" :value-class="$projectedBalance >= 0 ? 'text-green-700' : 'text-red-700'">
                        R$ {{ \App\Support\Money::format($projectedBalance) }}
                    </x-dashboard-kpi-row>
                    @if ($isAdmin)
                        <x-dashboard-kpi-row icon="building-library" label="Saldo total em contas" :icon-class="$totalBalance >= 0 ? 'bg-ink/5 text-ink' : 'bg-red-50 text-red-700'" :value-class="$totalBalance >= 0 ? 'text-ink' : 'text-red-700'">
                            R$ {{ \App\Support\Money::format($totalBalance) }}
                        </x-dashboard-kpi-row>
                    @endif
                </div>

                <div class="paper-panel min-w-0 flex-1 divide-y divide-rule">
                    <x-dashboard-kpi-row icon="gift" label="Dízimo do mês" icon-class="bg-gold-soft text-gold" value-class="text-red-700">
                        R$ -{{ \App\Support\Money::format($tithe) }}
                    </x-dashboard-kpi-row>
                    <x-dashboard-kpi-row icon="gift" label="Oferta do mês" icon-class="bg-gold-soft text-gold" value-class="text-red-700">
                        R$ -{{ \App\Support\Money::format($offering) }}
                    </x-dashboard-kpi-row>
                </div>
            </div>
            <p class="mt-3 text-xs text-ink-soft">"Previsão de saídas" soma os lançamentos de saída deste mês com status Pendente ou Atrasado (já lançados, ainda não pagos); "Saldo previsto" é o saldo do mês já descontando essa previsão.</p>
        </div>

        @if ($isAdmin)
            <div class="paper-panel p-5">
                <h2 class="mb-3 text-sm font-semibold text-ink-soft">Carteiras — entradas, saídas e saldo do mês</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-rule text-xs text-ink-soft">
                                <th class="py-2 font-medium">Conta</th>
                                <th class="py-2 text-right font-medium">Entradas</th>
                                <th class="py-2 text-right font-medium">Saídas</th>
                                <th class="py-2 text-right font-medium">Saldo</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($accountBalances as $account)
                                <tr class="border-b border-rule last:border-0">
                                    <td class="py-2">{{ $account['name'] }}</td>
                                    <td class="py-2 text-right {{ $account['monthlyIncome'] > 0 ? 'text-green-700' : 'text-ink-soft' }}">
                                        {{ $account['monthlyIncome'] > 0 ? \App\Support\Money::format($account['monthlyIncome']) : '0,00' }}
                                    </td>
                                    <td class="py-2 text-right {{ $account['monthlyExpense'] > 0 ? 'text-red-700' : 'text-ink-soft' }}">
                                        {{ $account['monthlyExpense'] > 0 ? '-'.\App\Support\Money::format($account['monthlyExpense']) : '0,00' }}
                                    </td>
                                    <td class="py-2 text-right font-medium {{ $account['monthlyBalance'] >= 0 ? 'text-ink' : 'text-red-700' }}">
                                        R$ {{ \App\Support\Money::format($account['monthlyBalance']) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-4 text-center text-ink-soft">Nenhuma conta cadastrada.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if ($accountBalances->isNotEmpty())
                            <tfoot>
                                {{-- Usa $income/$expense (mesmas KPIs do topo), não a soma das colunas por
                                     conta: essas colunas incluem movimentações entre contas (para mostrar
                                     o fluxo de cada carteira), que se contariam em dobro na soma total. --}}
                                <tr class="border-t border-ink font-semibold">
                                    <td class="py-2">Total</td>
                                    <td class="py-2 text-right text-green-700">{{ \App\Support\Money::format($income) }}</td>
                                    <td class="py-2 text-right text-red-700">-{{ \App\Support\Money::format($expense) }}</td>
                                    <td class="py-2 text-right {{ ($income - $expense) >= 0 ? 'text-ink' : 'text-red-700' }}">
                                        R$ {{ \App\Support\Money::format($income - $expense) }}
                                    </td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        @endif
    </div>

    {{-- Vencimentos --}}
    <div class="paper-panel p-5">
        <h2 class="mb-4 text-sm font-semibold text-ink-soft">Vencimentos</h2>
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            <div class="rounded border border-red-200 bg-red-50 p-4">
                <h3 class="mb-3 text-sm font-semibold text-red-800">Atrasadas ({{ $overdue->count() }})</h3>
                <ul class="flex flex-col gap-2 text-sm">
                    @forelse ($overdue as $transaction)
                        <li class="flex items-center justify-between border-b border-red-100 pb-2 text-red-900">
                            <span>{{ $transaction->description }} <span class="text-red-600">— {{ $transaction->account->name }}</span></span>
                            <span class="font-medium">{{ $transaction->due_date->format('d/m') }}</span>
                        </li>
                    @empty
                        <li class="text-red-700">Nenhuma conta atrasada.</li>
                    @endforelse
                </ul>
            </div>

            <div class="rounded border border-amber-200 bg-amber-50 p-4">
                <h3 class="mb-3 text-sm font-semibold text-amber-800">Vencem hoje ({{ $dueToday->count() }})</h3>
                <ul class="flex flex-col gap-2 text-sm">
                    @forelse ($dueToday as $transaction)
                        <li class="flex items-center justify-between border-b border-amber-100 pb-2 text-amber-900">
                            <span>{{ $transaction->description }} <span class="text-amber-600">— {{ $transaction->account->name }}</span></span>
                            <span class="font-medium {{ $transaction->amountColorClass() }}">{{ $transaction->formattedAmount() }}</span>
                        </li>
                    @empty
                        <li class="text-amber-700">Nenhuma conta vence hoje.</li>
                    @endforelse
                </ul>
            </div>

            <div class="rounded border border-green-200 bg-green-50 p-4">
                <h3 class="mb-3 text-sm font-semibold text-green-800">Próximos 30 dias ({{ $dueFuture->count() }})</h3>
                <ul class="flex flex-col gap-2 text-sm">
                    @forelse ($dueFuture as $transaction)
                        <li class="flex items-center justify-between border-b border-green-100 pb-2 text-green-900">
                            <span>{{ $transaction->description }} <span class="text-green-600">— {{ $transaction->account->name }}</span></span>
                            <span class="font-medium">{{ $transaction->due_date->format('d/m') }}</span>
                        </li>
                    @empty
                        <li class="text-green-700">Nenhum vencimento futuro nos próximos 30 dias.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>

    {{-- Gráficos --}}
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        <div class="paper-panel p-5">
            <h2 class="mb-2 text-sm font-semibold text-ink-soft">Entradas x Saídas — últimos 6 meses</h2>
            <div
                x-data
                x-init="new ApexCharts($el, {
                    chart: { type: 'area', height: 260, toolbar: { show: false } },
                    series: [
                        { name: 'Entradas', data: @js(collect($monthlyTrend)->pluck('income')) },
                        { name: 'Saídas', data: @js(collect($monthlyTrend)->pluck('expense')) },
                    ],
                    xaxis: { categories: @js(collect($monthlyTrend)->pluck('label')) },
                    colors: ['#15803d', '#b91c1c'],
                    stroke: { curve: 'smooth', width: 2 },
                    dataLabels: { enabled: false },
                    yaxis: { labels: { formatter: (v) => 'R$ ' + Number(v).toLocaleString('pt-BR', { minimumFractionDigits: 2 }) } },
                    tooltip: { y: { formatter: (v) => 'R$ ' + Number(v).toLocaleString('pt-BR', { minimumFractionDigits: 2 }) } },
                }).render()"
            ></div>
        </div>

        <div class="paper-panel p-5">
            <h2 class="mb-2 text-sm font-semibold text-ink-soft">Despesas por categoria — mês atual</h2>
            <div
                x-data
                x-init="new ApexCharts($el, {
                    chart: { type: 'donut', height: 260 },
                    series: @js($expensesByCategory->values()),
                    labels: @js($expensesByCategory->keys()),
                    legend: { position: 'bottom' },
                    tooltip: { y: { formatter: (v) => 'R$ ' + Number(v).toLocaleString('pt-BR', { minimumFractionDigits: 2 }) } },
                }).render()"
            ></div>
            @if ($expensesByCategory->isEmpty())
                <p class="text-center text-sm text-ink-soft">Nenhuma despesa lançada este mês.</p>
            @endif
        </div>

        @if ($isAdmin)
            <div class="paper-panel p-5">
                <h2 class="mb-2 text-sm font-semibold text-ink-soft">Saldo por conta</h2>
                <div
                    x-data
                    x-init="new ApexCharts($el, {
                        chart: { type: 'bar', height: 260, toolbar: { show: false } },
                        plotOptions: { bar: { horizontal: true } },
                        series: [{ name: 'Saldo', data: @js($accountBalances->pluck('balance')) }],
                        xaxis: {
                            categories: @js($accountBalances->pluck('name')),
                            labels: { formatter: (v) => 'R$ ' + Number(v).toLocaleString('pt-BR', { minimumFractionDigits: 2 }) },
                        },
                        colors: ['#1c2b3a'],
                        dataLabels: { enabled: false },
                        tooltip: { y: { formatter: (v) => 'R$ ' + Number(v).toLocaleString('pt-BR', { minimumFractionDigits: 2 }) } },
                    }).render()"
                ></div>
                @if ($accountBalances->isEmpty())
                    <p class="text-center text-sm text-ink-soft">Nenhuma conta cadastrada.</p>
                @endif
            </div>

            <div class="paper-panel p-5">
                <h2 class="mb-2 text-sm font-semibold text-ink-soft">Gastos por pessoa — mês atual</h2>
                <div
                    x-data
                    x-init="new ApexCharts($el, {
                        chart: { type: 'bar', height: 260, toolbar: { show: false } },
                        series: [{ name: 'Gasto', data: @js($expensesByPerson->values()) }],
                        xaxis: { categories: @js($expensesByPerson->keys()) },
                        yaxis: { labels: { formatter: (v) => 'R$ ' + Number(v).toLocaleString('pt-BR', { minimumFractionDigits: 2 }) } },
                        colors: ['#b91c1c'],
                        dataLabels: { enabled: false },
                        tooltip: { y: { formatter: (v) => 'R$ ' + Number(v).toLocaleString('pt-BR', { minimumFractionDigits: 2 }) } },
                    }).render()"
                ></div>
                @if ($expensesByPerson->isEmpty())
                    <p class="text-center text-sm text-ink-soft">Nenhuma despesa lançada este mês.</p>
                @endif
            </div>
        @endif
    </div>

    {{-- Contas recorrentes pendentes --}}
    <div class="paper-panel p-5">
        <h2 class="mb-3 text-sm font-semibold text-ink-soft">Contas recorrentes não lançadas este mês ({{ $pendingRecurringBills->count() }})</h2>
        <ul class="flex flex-col gap-2 text-sm">
            @forelse ($pendingRecurringBills as $bill)
                <li class="flex items-center justify-between border-b border-rule pb-2">
                    <span>{{ $bill->description }} <span class="text-ink-soft">— {{ $bill->category->name }}</span></span>
                    <span class="flex items-center gap-3">
                        <span class="font-medium text-ink-soft">dia {{ $bill->due_day }}</span>
                        @can('create_transactions')
                            <a href="{{ route('transactions.create', ['recurring_bill_id' => $bill->id]) }}" class="inline-flex rounded-full bg-blue-100 px-2.5 py-0.5 text-xs font-medium text-blue-800 hover:bg-blue-200">
                                Lançar
                            </a>
                        @endcan
                    </span>
                </li>
            @empty
                <li class="text-ink-soft">Todas as contas recorrentes já têm lançamento este mês.</li>
            @endforelse
        </ul>
    </div>

    {{-- Administração (dados sensíveis do sistema, somente Administrador) --}}
    @if ($isAdmin)
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <x-dashboard-kpi icon="user-circle" label="Usuários" icon-class="bg-ink/5 text-ink">{{ $usersCount }}</x-dashboard-kpi>
            <x-dashboard-kpi icon="shield-check" label="Papéis" icon-class="bg-ink/5 text-ink">{{ $rolesCount }}</x-dashboard-kpi>
            <x-dashboard-kpi icon="key" label="Permissões" icon-class="bg-ink/5 text-ink">{{ $permissionsCount }}</x-dashboard-kpi>
        </div>
    @endif
</div>
