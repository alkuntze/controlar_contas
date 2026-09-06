<div class="max-w-lg">
    <form wire:submit="save" class="flex flex-col gap-4">
        <div>
            <label class="block text-sm font-medium text-gray-700">Nome</label>
            <input type="text" wire:model="name" class="mt-1 w-full rounded border-gray-300 shadow-sm">
            @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">E-mail</label>
            <input type="email" wire:model="email" class="mt-1 w-full rounded border-gray-300 shadow-sm">
            @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Nova senha (deixe em branco para manter a atual)</label>
            <input type="password" wire:model="password" class="mt-1 w-full rounded border-gray-300 shadow-sm">
            @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Papéis</label>
            <div class="mt-1 flex flex-col gap-1">
                @foreach ($allRoles as $role)
                    <label class="flex items-center gap-2 text-sm text-gray-700">
                        <input type="checkbox" wire:model="selectedRoles" value="{{ $role }}" class="rounded border-gray-300">
                        {{ $role }}
                    </label>
                @endforeach
            </div>
            @error('selectedRoles') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="flex gap-3">
            <button type="submit" class="rounded bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700">Salvar</button>
            <a href="{{ route('users.index') }}" class="rounded px-4 py-2 text-sm text-gray-600 hover:text-gray-900">Cancelar</a>
        </div>
    </form>
</div>
