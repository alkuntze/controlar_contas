<div>
    <h2 class="mb-6 text-xl font-semibold text-gray-800">Entrar</h2>

    <form wire:submit="login" class="flex flex-col gap-4">
        <p class="-mt-1 text-xs text-gray-500">Campos marcados com <span class="text-red-600">*</span> são obrigatórios.</p>

        <div>
            <label class="block text-sm font-medium text-gray-700">E-mail <span class="text-red-600">*</span></label>
            <input type="email" wire:model="email" class="mt-1 w-full rounded border-gray-300 px-3 py-2 shadow-sm focus:border-gray-500 focus:ring-gray-500" autofocus>
            @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Senha <span class="text-red-600">*</span></label>
            <input type="password" wire:model="password" class="mt-1 w-full rounded border-gray-300 px-3 py-2 shadow-sm focus:border-gray-500 focus:ring-gray-500">
            @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <label class="flex items-center gap-2 text-sm text-gray-600">
            <input type="checkbox" wire:model="remember" class="rounded border-gray-300">
            Lembrar de mim
        </label>

        <button type="submit" class="rounded bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700">
            Entrar
        </button>

        <a href="{{ route('password.request') }}" class="text-center text-sm text-gray-600 hover:text-gray-900">
            Esqueceu a senha?
        </a>
    </form>
</div>
