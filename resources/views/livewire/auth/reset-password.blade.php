<div>
    <h2 class="mb-6 text-xl font-semibold text-gray-800">Redefinir senha</h2>

    <form wire:submit="resetPassword" class="flex flex-col gap-4">
        <div>
            <label class="block text-sm font-medium text-gray-700">E-mail</label>
            <input type="email" wire:model="email" class="mt-1 w-full rounded border-gray-300 shadow-sm" autofocus>
            @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Nova senha</label>
            <input type="password" wire:model="password" class="mt-1 w-full rounded border-gray-300 shadow-sm">
            @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Confirmar nova senha</label>
            <input type="password" wire:model="password_confirmation" class="mt-1 w-full rounded border-gray-300 shadow-sm">
        </div>

        <button type="submit" class="rounded bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700">
            Redefinir senha
        </button>
    </form>
</div>
