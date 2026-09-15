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
    <div class="flex min-h-screen flex-col items-center justify-center px-4 py-12">
        <div class="mb-8 flex items-center gap-2">
            <x-icon name="banknotes" class="h-6 w-6 text-gold" />
            <span class="font-serif text-2xl italic text-ink">Controlar Contas</span>
        </div>
        <div class="w-full max-w-sm rounded-lg border border-rule bg-surface p-8 shadow-sm">
            {{ $slot }}
        </div>
    </div>
    @livewireScripts
</body>
</html>
