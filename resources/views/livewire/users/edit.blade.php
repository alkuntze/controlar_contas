<div class="max-w-lg">
    <form wire:submit="save" class="flex flex-col gap-4">
        <p class="-mt-1 text-xs text-gray-500">Campos marcados com <span class="text-red-600">*</span> são obrigatórios.</p>

        <div>
            <label class="block text-sm font-medium text-gray-700">Nome <span class="text-red-600">*</span></label>
            <input type="text" wire:model="name" class="mt-1 w-full rounded border-gray-300 px-3 py-2 shadow-sm focus:border-gray-500 focus:ring-gray-500">
            @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">E-mail <span class="text-red-600">*</span></label>
            <input type="email" wire:model="email" class="mt-1 w-full rounded border-gray-300 px-3 py-2 shadow-sm focus:border-gray-500 focus:ring-gray-500">
            @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Nova senha (deixe em branco para manter a atual)</label>
            <input type="password" wire:model="password" class="mt-1 w-full rounded border-gray-300 px-3 py-2 shadow-sm focus:border-gray-500 focus:ring-gray-500">
            @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Pessoa vinculada</label>
            <select wire:model="person_id" class="mt-1 w-full rounded border-gray-300 px-3 py-2 shadow-sm focus:border-gray-500 focus:ring-gray-500">
                <option value="">— Nenhuma —</option>
                @foreach ($people as $person)
                    <option value="{{ $person->id }}">{{ $person->name }}</option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-gray-500">Define quais dados financeiros este usuário verá no Dashboard quando não tiver o papel Administrador.</p>
            @error('person_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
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
            <button type="submit" class="flex items-center gap-1.5 rounded bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700"><x-icon name="check" class="h-4 w-4" />Salvar</button>
            @if ($modal)
                <button type="button" wire:click="$dispatch('close-users-modal')" class="flex items-center gap-1.5 rounded px-4 py-2 text-sm text-gray-600 hover:text-gray-900"><x-icon name="x-mark" class="h-4 w-4" />Cancelar</button>
            @else
                <a href="{{ route('users.index') }}" class="flex items-center gap-1.5 rounded px-4 py-2 text-sm text-gray-600 hover:text-gray-900"><x-icon name="x-mark" class="h-4 w-4" />Cancelar</a>
            @endif
        </div>
    </form>
</div>
