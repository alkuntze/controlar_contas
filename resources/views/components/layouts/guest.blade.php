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
    <div class="flex min-h-screen flex-col items-center justify-center px-4 py-12">
        <div class="mb-8 text-2xl font-semibold text-gray-800">Controlar Contas</div>
        <div class="w-full max-w-sm rounded-lg bg-white p-8 shadow">
            {{ $slot }}
        </div>
    </div>
    @livewireScripts
</body>
</html>
