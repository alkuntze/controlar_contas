<div>
    <h2 class="mb-6 text-xl font-semibold text-gray-800">Redefinir senha</h2>

    <form wire:submit="resetPassword" class="flex flex-col gap-4">
        <p class="-mt-1 text-xs text-gray-500">Campos marcados com <span class="text-red-600">*</span> são obrigatórios.</p>

        <div>
            <label class="block text-sm font-medium text-gray-700">E-mail <span class="text-red-600">*</span></label>
            <input type="email" wire:model="email" class="mt-1 w-full rounded border-gray-300 px-3 py-2 shadow-sm focus:border-gray-500 focus:ring-gray-500" autofocus>
            @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Nova senha <span class="text-red-600">*</span></label>
            <input type="password" wire:model="password" class="mt-1 w-full rounded border-gray-300 px-3 py-2 shadow-sm focus:border-gray-500 focus:ring-gray-500">
            @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Confirmar nova senha <span class="text-red-600">*</span></label>
            <input type="password" wire:model="password_confirmation" class="mt-1 w-full rounded border-gray-300 px-3 py-2 shadow-sm focus:border-gray-500 focus:ring-gray-500">
        </div>

        <button type="submit" class="rounded bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700">
            Redefinir senha
        </button>
    </form>
</div>
