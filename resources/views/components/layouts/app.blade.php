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
            <nav class="mt-4 flex flex-col gap-1 px-3 text-sm">
                @canany(['view_any_transactions'])
                    <a href="{{ route('transactions.index') }}" class="rounded px-3 py-2 hover:bg-gray-800">Lançamentos</a>
                @endcanany
                @canany(['view_any_accounts'])
                    <a href="{{ route('accounts.index') }}" class="rounded px-3 py-2 hover:bg-gray-800">Contas</a>
                @endcanany
                @canany(['view_any_categories'])
                    <a href="{{ route('categories.index') }}" class="rounded px-3 py-2 hover:bg-gray-800">Categorias</a>
                @endcanany
                @canany(['view_any_recurring_bills'])
                    <a href="{{ route('recurring-bills.index') }}" class="rounded px-3 py-2 hover:bg-gray-800">Contas Recorrentes</a>
                @endcanany
                @canany(['view_any_people'])
                    <a href="{{ route('people.index') }}" class="rounded px-3 py-2 hover:bg-gray-800">Pessoas</a>
                @endcanany

                @canany(['view_any_users', 'view_any_roles', 'view_any_permissions'])
                    <div class="mt-4 px-3 text-xs font-semibold uppercase tracking-wide text-gray-500">Administração</div>
                @endcanany
                @canany(['view_any_users'])
                    <a href="{{ route('users.index') }}" class="rounded px-3 py-2 hover:bg-gray-800">Usuários</a>
                @endcanany
                @canany(['view_any_roles'])
                    <a href="{{ route('roles.index') }}" class="rounded px-3 py-2 hover:bg-gray-800">Papéis</a>
                @endcanany
                @canany(['view_any_permissions'])
                    <a href="{{ route('permissions.index') }}" class="rounded px-3 py-2 hover:bg-gray-800">Permissões</a>
                @endcanany
            </nav>
        </aside>

        <div class="flex-1">
            <header class="flex items-center justify-between border-b border-gray-200 bg-white px-6 py-4">
                <h1 class="text-lg font-semibold text-gray-800">{{ $header ?? '' }}</h1>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-sm text-gray-600 hover:text-gray-900">Sair ({{ auth()->user()->name }})</button>
                </form>
            </header>

            <main class="p-6">
                @if (session('message'))
                    <div class="mb-4 rounded bg-green-100 px-4 py-2 text-sm text-green-800">{{ session('message') }}</div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>
    @livewireScripts
</body>
</html>
