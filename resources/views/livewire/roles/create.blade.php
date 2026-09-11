<div class="max-w-lg">
    <form wire:submit="save" class="flex flex-col gap-4">
        <p class="-mt-1 text-xs text-gray-500">Campos marcados com <span class="text-red-600">*</span> são obrigatórios.</p>

        <div>
            <label class="block text-sm font-medium text-gray-700">Nome <span class="text-red-600">*</span></label>
            <input type="text" wire:model="name" class="mt-1 w-full rounded border-gray-300 px-3 py-2 shadow-sm focus:border-gray-500 focus:ring-gray-500">
            @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Permissões</label>
            <div class="mt-1 grid max-h-80 grid-cols-2 gap-1 overflow-y-auto">
                @foreach ($allPermissions as $permission)
                    <label class="flex items-center gap-2 text-sm text-gray-700">
                        <input type="checkbox" wire:model="selectedPermissions" value="{{ $permission }}" class="rounded border-gray-300">
                        {{ $permission }}
                    </label>
                @endforeach
            </div>
            @error('selectedPermissions') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="flex gap-3">
            <button type="submit" class="flex items-center gap-1.5 rounded bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700"><x-icon name="check" class="h-4 w-4" />Salvar</button>
            @if ($modal)
                <button type="button" wire:click="$dispatch('close-roles-modal')" class="flex items-center gap-1.5 rounded px-4 py-2 text-sm text-gray-600 hover:text-gray-900"><x-icon name="x-mark" class="h-4 w-4" />Cancelar</button>
            @else
                <a href="{{ route('roles.index') }}" class="flex items-center gap-1.5 rounded px-4 py-2 text-sm text-gray-600 hover:text-gray-900"><x-icon name="x-mark" class="h-4 w-4" />Cancelar</a>
            @endif
        </div>
    </form>
</div>
