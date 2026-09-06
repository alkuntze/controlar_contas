<div class="max-w-lg">
    <form wire:submit="save" class="flex flex-col gap-4">
        <div>
            <label class="block text-sm font-medium text-gray-700">Nome</label>
            <input type="text" wire:model="name" class="mt-1 w-full rounded border-gray-300 shadow-sm">
            @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Tipo</label>
            <select wire:model="type" class="mt-1 w-full rounded border-gray-300 shadow-sm">
                <option value="income">Entrada</option>
                <option value="expense">Saída</option>
            </select>
            @error('type') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Categoria pai</label>
            <select wire:model="parent_id" class="mt-1 w-full rounded border-gray-300 shadow-sm">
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
            <a href="{{ route('categories.index') }}" class="rounded px-4 py-2 text-sm text-gray-600 hover:text-gray-900">Cancelar</a>
        </div>
    </form>
</div>
