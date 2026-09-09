<div class="max-w-lg">
    <form wire:submit="save" class="flex flex-col gap-4">
        <p class="-mt-1 text-xs text-gray-500">Campos marcados com <span class="text-red-600">*</span> são obrigatórios.</p>

        <div>
            <label class="block text-sm font-medium text-gray-700">Nome <span class="text-red-600">*</span></label>
            <input type="text" wire:model="name" class="mt-1 w-full rounded border-gray-300 px-3 py-2 shadow-sm focus:border-gray-500 focus:ring-gray-500">
            @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="flex gap-3">
            <button type="submit" class="rounded bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700">Salvar</button>
            @if ($modal)
                <button type="button" wire:click="$dispatch('close-permissions-modal')" class="rounded px-4 py-2 text-sm text-gray-600 hover:text-gray-900">Cancelar</button>
            @else
                <a href="{{ route('permissions.index') }}" class="rounded px-4 py-2 text-sm text-gray-600 hover:text-gray-900">Cancelar</a>
            @endif
        </div>
    </form>
</div>
