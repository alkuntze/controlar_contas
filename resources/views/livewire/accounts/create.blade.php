<div class="max-w-lg">
    <form wire:submit="save" class="flex flex-col gap-4">
        <p class="-mt-1 text-xs text-gray-500">Campos marcados com <span class="text-red-600">*</span> são obrigatórios.</p>

        <div>
            <label class="block text-sm font-medium text-gray-700">Nome <span class="text-red-600">*</span></label>
            <input type="text" wire:model="name" class="mt-1 w-full rounded border-gray-300 px-3 py-2 shadow-sm focus:border-gray-500 focus:ring-gray-500">
            @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Tipo <span class="text-red-600">*</span></label>
            <select wire:model="type" class="mt-1 w-full rounded border-gray-300 px-3 py-2 shadow-sm focus:border-gray-500 focus:ring-gray-500">
                @foreach ($types as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            @error('type') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Instituição</label>
            <input type="text" wire:model="institution" class="mt-1 w-full rounded border-gray-300 px-3 py-2 shadow-sm focus:border-gray-500 focus:ring-gray-500">
            @error('institution') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <label class="flex items-center gap-2 text-sm text-gray-700">
            <input type="checkbox" wire:model="active" class="rounded border-gray-300">
            Ativo
        </label>

        <div class="flex gap-3">
            <button type="submit" class="flex items-center gap-1.5 rounded bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700"><x-icon name="check" class="h-4 w-4" />Salvar</button>
            @if ($modal)
                <button type="button" wire:click="$dispatch('close-accounts-modal')" class="flex items-center gap-1.5 rounded px-4 py-2 text-sm text-gray-600 hover:text-gray-900"><x-icon name="x-mark" class="h-4 w-4" />Cancelar</button>
            @else
                <a href="{{ route('accounts.index') }}" class="flex items-center gap-1.5 rounded px-4 py-2 text-sm text-gray-600 hover:text-gray-900"><x-icon name="x-mark" class="h-4 w-4" />Cancelar</a>
            @endif
        </div>
    </form>
</div>
