<div class="flex flex-col gap-6">
    @unless ($hasScope)
        <div class="rounded border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Sua conta ainda não está vinculada a uma pessoa cadastrada. Peça a um administrador para fazer essa associação, para que o Dashboard mostre seus dados financeiros.
        </div>
    @endunless

    {{-- KPIs --}}
    <div @class(['grid grid-cols-1 gap-4 sm:grid-cols-2', 'lg:grid-cols-6' => $isAdmin, 'lg:grid-cols-4' => ! $isAdmin])>
        <div class="rounded border border-gray-200 bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Entradas do mês</p>
            <p class="mt-2 text-2xl font-semibold text-green-700">R$ {{ \App\Support\Money::format($income) }}</p>
        </div>
        <div class="rounded border border-gray-200 bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Saídas do mês</p>
            <p class="mt-2 text-2xl font-semibold text-red-700">R$ -{{ \App\Support\Money::format($expense) }}</p>
        </div>
        <div class="rounded border border-gray-200 bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Saldo do mês</p>
            <p class="mt-2 text-2xl font-semibold {{ $balance >= 0 ? 'text-green-700' : 'text-red-700' }}">R$ {{ \App\Support\Money::format($balance) }}</p>
        </div>
        <div class="rounded border border-gray-200 bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Dízimo do mês</p>
            <p class="mt-2 text-2xl font-semibold text-red-700">R$ -{{ \App\Support\Money::format($tithe) }}</p>
        </div>
        <div class="rounded border border-gray-200 bg-white p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Oferta do mês</p>
            <p class="mt-2 text-2xl font-semibold text-red-700">R$ -{{ \App\Support\Money::format($offering) }}</p>
        </div>
        @if ($isAdmin)
            <div class="rounded border border-gray-200 bg-white p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Saldo total em contas</p>
                <p class="mt-2 text-2xl font-semibold {{ $totalBalance >= 0 ? 'text-gray-900' : 'text-red-700' }}">R$ {{ \App\Support\Money::format($totalBalance) }}</p>
            </div>
        @endif
    </div>

    {{-- Vencimentos --}}
    <div class="rounded border border-gray-200 bg-white p-5">
        <h2 class="mb-4 text-sm font-semibold text-gray-700">Vencimentos</h2>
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
        <div class="rounded border border-gray-200 bg-white p-5">
            <h2 class="mb-2 text-sm font-semibold text-gray-700">Entradas x Saídas — últimos 6 meses</h2>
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

        <div class="rounded border border-gray-200 bg-white p-5">
            <h2 class="mb-2 text-sm font-semibold text-gray-700">Despesas por categoria — mês atual</h2>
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
                <p class="text-center text-sm text-gray-500">Nenhuma despesa lançada este mês.</p>
            @endif
        </div>

        @if ($isAdmin)
            <div class="rounded border border-gray-200 bg-white p-5">
                <h2 class="mb-2 text-sm font-semibold text-gray-700">Saldo por conta</h2>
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
                        colors: ['#111827'],
                        dataLabels: { enabled: false },
                        tooltip: { y: { formatter: (v) => 'R$ ' + Number(v).toLocaleString('pt-BR', { minimumFractionDigits: 2 }) } },
                    }).render()"
                ></div>
                @if ($accountBalances->isEmpty())
                    <p class="text-center text-sm text-gray-500">Nenhuma conta cadastrada.</p>
                @endif
            </div>

            <div class="rounded border border-gray-200 bg-white p-5">
                <h2 class="mb-2 text-sm font-semibold text-gray-700">Gastos por pessoa — mês atual</h2>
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
                    <p class="text-center text-sm text-gray-500">Nenhuma despesa lançada este mês.</p>
                @endif
            </div>
        @endif
    </div>

    {{-- Contas recorrentes pendentes --}}
    <div class="rounded border border-gray-200 bg-white p-5">
        <h2 class="mb-3 text-sm font-semibold text-gray-700">Contas recorrentes não lançadas este mês ({{ $pendingRecurringBills->count() }})</h2>
        <ul class="flex flex-col gap-2 text-sm">
            @forelse ($pendingRecurringBills as $bill)
                <li class="flex items-center justify-between border-b border-gray-100 pb-2">
                    <span>{{ $bill->description }} <span class="text-gray-400">— {{ $bill->category->name }}</span></span>
                    <span class="flex items-center gap-3">
                        <span class="font-medium text-gray-700">dia {{ $bill->due_day }}</span>
                        @can('create_transactions')
                            <a href="{{ route('transactions.create', ['recurring_bill_id' => $bill->id]) }}" class="inline-flex rounded-full bg-blue-100 px-2.5 py-0.5 text-xs font-medium text-blue-800 hover:bg-blue-200">
                                Lançar
                            </a>
                        @endcan
                    </span>
                </li>
            @empty
                <li class="text-gray-500">Todas as contas recorrentes já têm lançamento este mês.</li>
            @endforelse
        </ul>
    </div>

    {{-- Administração (dados sensíveis do sistema, somente Administrador) --}}
    @if ($isAdmin)
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded border border-gray-200 bg-white p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Usuários</p>
                <p class="mt-2 text-2xl font-semibold text-gray-900">{{ $usersCount }}</p>
            </div>
            <div class="rounded border border-gray-200 bg-white p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Papéis</p>
                <p class="mt-2 text-2xl font-semibold text-gray-900">{{ $rolesCount }}</p>
            </div>
            <div class="rounded border border-gray-200 bg-white p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Permissões</p>
                <p class="mt-2 text-2xl font-semibold text-gray-900">{{ $permissionsCount }}</p>
            </div>
        </div>
    @endif
</div>
