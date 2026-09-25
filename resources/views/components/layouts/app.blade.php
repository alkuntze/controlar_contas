<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Controlar Contas' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-paper text-ink antialiased">
    <div class="flex min-h-screen"
        x-data="{ collapsed: JSON.parse(localStorage.getItem('sidebar-collapsed') || 'false') }"
        x-init="$watch('collapsed', value => localStorage.setItem('sidebar-collapsed', value))">
        <aside :class="collapsed ? 'w-16' : 'w-60'" class="sticky top-0 flex h-screen shrink-0 flex-col bg-ink text-gray-300 transition-all duration-200">
            <div class="flex items-center gap-2 overflow-hidden px-5 py-6" :class="collapsed ? 'justify-center px-0' : ''">
                <x-icon name="banknotes" class="h-5 w-5 shrink-0 text-gold" />
                <span x-show="!collapsed" x-transition.opacity class="truncate font-serif text-xl italic text-white">Controlar Contas</span>
            </div>

            @php
                $navLink = fn (string $pattern) => \Illuminate\Support\Str::is($pattern, request()->route()?->getName() ?? '')
                    ? 'border-gold text-white'
                    : 'border-transparent text-gray-400 hover:border-gray-600 hover:text-gray-100';

                $mainNav = [
                    ['abilities' => ['view_any_transactions'], 'route' => 'transactions.index', 'pattern' => 'transactions.*', 'icon' => 'banknotes', 'label' => 'Lançamentos'],
                    ['abilities' => ['view_any_accounts'], 'route' => 'accounts.index', 'pattern' => 'accounts.*', 'icon' => 'building-library', 'label' => 'Contas'],
                    ['abilities' => ['view_any_categories'], 'route' => 'categories.index', 'pattern' => 'categories.*', 'icon' => 'tag', 'label' => 'Categorias'],
                    ['abilities' => ['view_any_recurring_bills'], 'route' => 'recurring-bills.index', 'pattern' => 'recurring-bills.*', 'icon' => 'arrow-path', 'label' => 'Contas Recorrentes'],
                    ['abilities' => ['view_any_people'], 'route' => 'people.index', 'pattern' => 'people.*', 'icon' => 'users', 'label' => 'Pessoas'],
                    ['abilities' => ['view_any_reports'], 'route' => 'reports.index', 'pattern' => 'reports.*', 'icon' => 'chart-bar', 'label' => 'Relatórios'],
                ];

                $adminNav = [
                    ['abilities' => ['view_any_users'], 'route' => 'users.index', 'pattern' => 'users.*', 'icon' => 'user-circle', 'label' => 'Usuários'],
                    ['abilities' => ['view_any_roles'], 'route' => 'roles.index', 'pattern' => 'roles.*', 'icon' => 'shield-check', 'label' => 'Papéis'],
                    ['abilities' => ['view_any_permissions'], 'route' => 'permissions.index', 'pattern' => 'permissions.*', 'icon' => 'key', 'label' => 'Permissões'],
                    ['abilities' => ['view_any_audit_logs'], 'route' => 'audit-logs.index', 'pattern' => 'audit-logs.*', 'icon' => 'clipboard-document-list', 'label' => 'Auditoria'],
                ];
            @endphp

            <nav aria-label="Navegação principal" class="flex flex-1 flex-col gap-0.5 overflow-y-auto px-3 text-sm">
                <a href="{{ route('dashboard') }}" :class="collapsed ? 'justify-center' : ''" :title="collapsed ? 'Dashboard' : null" @class(['flex items-center gap-3 border-l-2 py-2 pl-3 pr-2 transition-colors', $navLink('dashboard')])>
                    <x-icon name="home" class="h-4.5 w-4.5 shrink-0" />
                    <span x-show="!collapsed" x-transition.opacity class="truncate">Dashboard</span>
                </a>
                @foreach ($mainNav as $item)
                    @canany($item['abilities'])
                        <a href="{{ route($item['route']) }}" :class="collapsed ? 'justify-center' : ''" :title="collapsed ? '{{ $item['label'] }}' : null" @class(['flex items-center gap-3 border-l-2 py-2 pl-3 pr-2 transition-colors', $navLink($item['pattern'])])>
                            <x-icon :name="$item['icon']" class="h-4.5 w-4.5 shrink-0" />
                            <span x-show="!collapsed" x-transition.opacity class="truncate">{{ $item['label'] }}</span>
                        </a>
                    @endcanany
                @endforeach

                @canany(['view_any_users', 'view_any_roles', 'view_any_permissions', 'view_any_audit_logs'])
                    <div x-show="!collapsed" x-transition.opacity class="mb-1 mt-5 px-4 text-xs text-gray-500">Administração</div>
                    <div x-show="collapsed" class="my-2 border-t border-gray-700"></div>
                @endcanany
                @foreach ($adminNav as $item)
                    @canany($item['abilities'])
                        <a href="{{ route($item['route']) }}" :class="collapsed ? 'justify-center' : ''" :title="collapsed ? '{{ $item['label'] }}' : null" @class(['flex items-center gap-3 border-l-2 py-2 pl-3 pr-2 transition-colors', $navLink($item['pattern'])])>
                            <x-icon :name="$item['icon']" class="h-4.5 w-4.5 shrink-0" />
                            <span x-show="!collapsed" x-transition.opacity class="truncate">{{ $item['label'] }}</span>
                        </a>
                    @endcanany
                @endforeach
            </nav>

            <button type="button" x-on:click="collapsed = !collapsed" class="flex shrink-0 items-center gap-3 border-t border-gray-800 px-5 py-4 text-gray-400 transition-colors hover:bg-gray-800 hover:text-white" :class="collapsed ? 'justify-center px-0' : ''" :aria-label="collapsed ? 'Expandir menu' : 'Recolher menu'">
                <template x-if="!collapsed">
                    <x-icon name="chevron-double-left" class="h-4 w-4 shrink-0" />
                </template>
                <template x-if="collapsed">
                    <x-icon name="chevron-double-right" class="h-4 w-4 shrink-0" />
                </template>
                <span x-show="!collapsed" x-transition.opacity class="text-sm">Recolher</span>
            </button>
        </aside>

        <div class="flex-1">
            <header class="border-b border-rule bg-surface px-8 py-5">
                <nav aria-label="Breadcrumb">
                    <ol class="flex items-center gap-1.5 text-xs text-ink-soft">
                        <li>
                            <a href="{{ route('dashboard') }}" class="hover:text-ink">Início</a>
                        </li>
                        @foreach (($breadcrumbs ?? []) as $crumb)
                            <li class="flex items-center gap-1.5">
                                <span class="text-rule">/</span>
                                @if (! $loop->last && isset($crumb['url']))
                                    <a href="{{ $crumb['url'] }}" class="hover:text-ink">{{ $crumb['label'] }}</a>
                                @else
                                    <span>{{ $crumb['label'] }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </nav>

                <div class="mt-1 flex items-center justify-between">
                    <h1 class="font-serif text-2xl text-ink">{{ collect($breadcrumbs ?? [])->last()['label'] ?? 'Início' }}</h1>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="flex items-center gap-1.5 text-sm text-ink-soft hover:text-ink">
                            <x-icon name="arrow-right-on-rectangle" class="h-4 w-4" />
                            Sair ({{ auth()->user()->name }})
                        </button>
                    </form>
                </div>
            </header>

            <main class="p-8">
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
