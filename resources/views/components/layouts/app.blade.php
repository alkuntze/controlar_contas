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
    <div class="flex min-h-screen"
        x-data="{ collapsed: JSON.parse(localStorage.getItem('sidebar-collapsed') || 'false') }"
        x-init="$watch('collapsed', value => localStorage.setItem('sidebar-collapsed', value))">
        <aside :class="collapsed ? 'w-16' : 'w-64'" class="flex shrink-0 flex-col bg-gray-900 text-gray-200 transition-all duration-200">
            <div class="flex items-center justify-between px-4 py-5">
                <div class="flex items-center gap-2 overflow-hidden" :class="collapsed ? 'w-0' : 'w-full'">
                    <x-icon name="banknotes" class="h-6 w-6 shrink-0 text-white" />
                    <span x-show="!collapsed" x-transition.opacity class="truncate text-lg font-semibold text-white">Controlar Contas</span>
                </div>
                <button type="button" x-on:click="collapsed = !collapsed" class="shrink-0 rounded p-1.5 text-gray-400 hover:bg-gray-800 hover:text-white" :aria-label="collapsed ? 'Expandir menu' : 'Recolher menu'">
                    <template x-if="!collapsed">
                        <x-icon name="chevron-double-left" class="h-4 w-4" />
                    </template>
                    <template x-if="collapsed">
                        <x-icon name="chevron-double-right" class="h-4 w-4" />
                    </template>
                </button>
            </div>
            @php
                $navLink = fn (string $pattern) => \Illuminate\Support\Str::is($pattern, request()->route()?->getName() ?? '')
                    ? 'bg-gray-800 font-semibold text-white'
                    : 'text-gray-200 hover:bg-gray-800';

                $mainNav = [
                    ['abilities' => ['view_any_transactions'], 'route' => 'transactions.index', 'pattern' => 'transactions.*', 'icon' => 'banknotes', 'label' => 'Lançamentos'],
                    ['abilities' => ['view_any_accounts'], 'route' => 'accounts.index', 'pattern' => 'accounts.*', 'icon' => 'building-library', 'label' => 'Contas'],
                    ['abilities' => ['view_any_categories'], 'route' => 'categories.index', 'pattern' => 'categories.*', 'icon' => 'tag', 'label' => 'Categorias'],
                    ['abilities' => ['view_any_recurring_bills'], 'route' => 'recurring-bills.index', 'pattern' => 'recurring-bills.*', 'icon' => 'arrow-path', 'label' => 'Contas Recorrentes'],
                    ['abilities' => ['view_any_people'], 'route' => 'people.index', 'pattern' => 'people.*', 'icon' => 'users', 'label' => 'Pessoas'],
                ];

                $adminNav = [
                    ['abilities' => ['view_any_users'], 'route' => 'users.index', 'pattern' => 'users.*', 'icon' => 'user-circle', 'label' => 'Usuários'],
                    ['abilities' => ['view_any_roles'], 'route' => 'roles.index', 'pattern' => 'roles.*', 'icon' => 'shield-check', 'label' => 'Papéis'],
                    ['abilities' => ['view_any_permissions'], 'route' => 'permissions.index', 'pattern' => 'permissions.*', 'icon' => 'key', 'label' => 'Permissões'],
                    ['abilities' => ['view_any_audit_logs'], 'route' => 'audit-logs.index', 'pattern' => 'audit-logs.*', 'icon' => 'clipboard-document-list', 'label' => 'Auditoria'],
                ];
            @endphp
            <nav aria-label="Navegação principal" class="mt-2 flex flex-col gap-1 px-3 text-sm">
                @foreach ($mainNav as $item)
                    @canany($item['abilities'])
                        <a href="{{ route($item['route']) }}" :class="collapsed ? 'justify-center' : ''" :title="collapsed ? '{{ $item['label'] }}' : null" @class(['flex items-center gap-3 rounded px-3 py-2', $navLink($item['pattern'])])>
                            <x-icon :name="$item['icon']" class="h-5 w-5 shrink-0" />
                            <span x-show="!collapsed" x-transition.opacity class="truncate">{{ $item['label'] }}</span>
                        </a>
                    @endcanany
                @endforeach

                @canany(['view_any_users', 'view_any_roles', 'view_any_permissions', 'view_any_audit_logs'])
                    <div x-show="!collapsed" x-transition.opacity class="mt-4 px-3 text-xs font-semibold uppercase tracking-wide text-gray-500">Administração</div>
                    <div x-show="collapsed" class="my-2 border-t border-gray-800"></div>
                @endcanany
                @foreach ($adminNav as $item)
                    @canany($item['abilities'])
                        <a href="{{ route($item['route']) }}" :class="collapsed ? 'justify-center' : ''" :title="collapsed ? '{{ $item['label'] }}' : null" @class(['flex items-center gap-3 rounded px-3 py-2', $navLink($item['pattern'])])>
                            <x-icon :name="$item['icon']" class="h-5 w-5 shrink-0" />
                            <span x-show="!collapsed" x-transition.opacity class="truncate">{{ $item['label'] }}</span>
                        </a>
                    @endcanany
                @endforeach
            </nav>
        </aside>

        <div class="flex-1">
            <header class="flex items-center justify-between border-b border-gray-200 bg-white px-6 py-4">
                <nav aria-label="Breadcrumb">
                    <ol class="flex items-center gap-1.5 text-sm">
                        <li>
                            <a href="{{ route('dashboard') }}" class="flex items-center gap-1.5 text-gray-500 hover:text-gray-700">
                                <x-icon name="home" class="h-4 w-4" />
                                Início
                            </a>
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
                    <button type="submit" class="flex items-center gap-1.5 text-sm text-gray-600 hover:text-gray-900">
                        <x-icon name="arrow-right-on-rectangle" class="h-4 w-4" />
                        Sair ({{ auth()->user()->name }})
                    </button>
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
