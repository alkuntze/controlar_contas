<div>
    <h2 class="mb-6 text-xl font-semibold text-gray-800">Criar conta</h2>

    <form wire:submit="register" class="flex flex-col gap-4">
        <div>
            <label class="block text-sm font-medium text-gray-700">Nome</label>
            <input type="text" wire:model="name" class="mt-1 w-full rounded border-gray-300 shadow-sm" autofocus>
            @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">E-mail</label>
            <input type="email" wire:model="email" class="mt-1 w-full rounded border-gray-300 shadow-sm">
            @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Senha</label>
            <input type="password" wire:model="password" class="mt-1 w-full rounded border-gray-300 shadow-sm">
            @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Confirmar senha</label>
            <input type="password" wire:model="password_confirmation" class="mt-1 w-full rounded border-gray-300 shadow-sm">
        </div>

        <button type="submit" class="rounded bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700">
            Cadastrar
        </button>

        <a href="{{ route('login') }}" class="text-center text-sm text-gray-600 hover:text-gray-900">
            Já tem conta? Entrar
        </a>
    </form>
</div>
