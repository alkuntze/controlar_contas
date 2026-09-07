<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Controlar Contas' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-gray-100 antialiased">
    <div class="flex min-h-screen">
        <aside class="w-64 shrink-0 bg-gray-900 text-gray-200">
            <div class="px-6 py-5 text-lg font-semibold text-white">Controlar Contas</div>
            @php
                $navLink = fn (string $pattern) => \Illuminate\Support\Str::is($pattern, request()->route()?->getName() ?? '')
                    ? 'bg-gray-800 font-semibold text-white'
                    : 'text-gray-200 hover:bg-gray-800';
            @endphp
            <nav aria-label="Navegação principal" class="mt-4 flex flex-col gap-1 px-3 text-sm">
                @canany(['view_any_transactions'])
                    <a href="{{ route('transactions.index') }}" @class(['rounded px-3 py-2', $navLink('transactions.*')])>Lançamentos</a>
                @endcanany
                @canany(['view_any_accounts'])
                    <a href="{{ route('accounts.index') }}" @class(['rounded px-3 py-2', $navLink('accounts.*')])>Contas</a>
                @endcanany
                @canany(['view_any_categories'])
                    <a href="{{ route('categories.index') }}" @class(['rounded px-3 py-2', $navLink('categories.*')])>Categorias</a>
                @endcanany
                @canany(['view_any_recurring_bills'])
                    <a href="{{ route('recurring-bills.index') }}" @class(['rounded px-3 py-2', $navLink('recurring-bills.*')])>Contas Recorrentes</a>
                @endcanany
                @canany(['view_any_people'])
                    <a href="{{ route('people.index') }}" @class(['rounded px-3 py-2', $navLink('people.*')])>Pessoas</a>
                @endcanany

                @canany(['view_any_users', 'view_any_roles', 'view_any_permissions'])
                    <div class="mt-4 px-3 text-xs font-semibold uppercase tracking-wide text-gray-500">Administração</div>
                @endcanany
                @canany(['view_any_users'])
                    <a href="{{ route('users.index') }}" @class(['rounded px-3 py-2', $navLink('users.*')])>Usuários</a>
                @endcanany
                @canany(['view_any_roles'])
                    <a href="{{ route('roles.index') }}" @class(['rounded px-3 py-2', $navLink('roles.*')])>Papéis</a>
                @endcanany
                @canany(['view_any_permissions'])
                    <a href="{{ route('permissions.index') }}" @class(['rounded px-3 py-2', $navLink('permissions.*')])>Permissões</a>
                @endcanany
                @canany(['view_any_audit_logs'])
                    <a href="{{ route('audit-logs.index') }}" @class(['rounded px-3 py-2', $navLink('audit-logs.*')])>Auditoria</a>
                @endcanany
            </nav>
        </aside>

        <div class="flex-1">
            <header class="flex items-center justify-between border-b border-gray-200 bg-white px-6 py-4">
                <nav aria-label="Breadcrumb">
                    <ol class="flex items-center gap-1.5 text-sm">
                        <li>
                            <a href="{{ route('dashboard') }}" class="text-gray-500 hover:text-gray-700">Início</a>
                        </li>
                        @foreach (($breadcrumbs ?? []) as $crumb)
                            <li class="flex items-center gap-1.5">
                                <span class="text-gray-300">/</span>
                                @if (! $loop->last && isset($crumb['url']))
                                    <a href="{{ $crumb['url'] }}" class="text-gray-500 hover:text-gray-700">{{ $crumb['label'] }}</a>
                                @else
                                    <span class="font-semibold text-gray-800">{{ $crumb['label'] }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </nav>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-sm text-gray-600 hover:text-gray-900">Sair ({{ auth()->user()->name }})</button>
                </form>
            </header>

            <main class="p-6">
                @if (session('message'))
                    <script>
                        document.addEventListener('DOMContentLoaded', () => window.flashToast(@json(session('message'))));
                    </script>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>
    @livewireScripts
</body>
</html>
