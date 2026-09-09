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
                <option value="income">Entrada</option>
                <option value="expense">Saída</option>
            </select>
            @error('type') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Categoria pai</label>
            <select wire:model="parent_id" class="mt-1 w-full rounded border-gray-300 px-3 py-2 shadow-sm focus:border-gray-500 focus:ring-gray-500">
                <option value="">— Nenhuma —</option>
                @foreach ($parentOptions as $option)
                    <option value="{{ $option->id }}">{{ $option->name }}</option>
                @endforeach
            </select>
            @error('parent_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <label class="flex items-center gap-2 text-sm text-gray-700">
            <input type="checkbox" wire:model="active" class="rounded border-gray-300">
            Ativa
        </label>

        <div class="flex gap-3">
            <button type="submit" class="rounded bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700">Salvar</button>
            @if ($modal)
                <button type="button" wire:click="$dispatch('close-categories-modal')" class="rounded px-4 py-2 text-sm text-gray-600 hover:text-gray-900">Cancelar</button>
            @else
                <a href="{{ route('categories.index') }}" class="rounded px-4 py-2 text-sm text-gray-600 hover:text-gray-900">Cancelar</a>
            @endif
        </div>
    </form>
</div>
