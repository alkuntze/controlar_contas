<div>
    <h2 class="mb-6 text-xl font-semibold text-gray-800">Recuperar senha</h2>

    @if ($status)
        <div class="mb-4 rounded bg-green-100 px-4 py-2 text-sm text-green-800">{{ $status }}</div>
    @endif

    <form wire:submit="sendResetLink" class="flex flex-col gap-4">
        <p class="-mt-1 text-xs text-gray-500">Campos marcados com <span class="text-red-600">*</span> são obrigatórios.</p>

        <div>
            <label class="block text-sm font-medium text-gray-700">E-mail <span class="text-red-600">*</span></label>
            <input type="email" wire:model="email" class="mt-1 w-full rounded border-gray-300 px-3 py-2 shadow-sm focus:border-gray-500 focus:ring-gray-500" autofocus>
            @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <button type="submit" class="rounded bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700">
            Enviar link de recuperação
        </button>

        <a href="{{ route('login') }}" class="text-center text-sm text-gray-600 hover:text-gray-900">
            Voltar para o login
        </a>
    </form>
</div>
