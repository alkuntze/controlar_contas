<div class="max-w-lg">
    <form wire:submit="save" class="flex flex-col gap-4">
        <p class="-mt-1 text-xs text-ink-soft">Campos marcados com <span class="text-red-600">*</span> são obrigatórios.</p>

        <div>
            <label class="field-label">Nome <span class="text-red-600">*</span></label>
            <input type="text" wire:model="name" class="field-input">
            @error('name') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="field-label">E-mail <span class="text-red-600">*</span></label>
            <input type="email" wire:model="email" class="field-input">
            @error('email') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="field-label">Nova senha (deixe em branco para manter a atual)</label>
            <input type="password" wire:model="password" class="field-input">
            @error('password') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="field-label">Pessoa vinculada</label>
            <select wire:model="person_id" class="field-input">
                <option value="">— Nenhuma —</option>
                @foreach ($people as $person)
                    <option value="{{ $person->id }}">{{ $person->name }}</option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-ink-soft">Define quais dados financeiros este usuário verá no Dashboard quando não tiver o papel Administrador.</p>
            @error('person_id') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="field-label">Papéis</label>
            <div class="mt-1 flex flex-col gap-1">
                @foreach ($allRoles as $role)
                    <label class="flex items-center gap-2 text-sm text-ink-soft">
                        <input type="checkbox" wire:model="selectedRoles" value="{{ $role }}" class="rounded border-rule text-ink focus:ring-gold">
                        {{ $role }}
                    </label>
                @endforeach
            </div>
            @error('selectedRoles') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div class="flex gap-3">
            <button type="submit" class="btn-primary"><x-icon name="check" class="h-4 w-4" />Salvar</button>
            @if ($modal)
                <button type="button" wire:click="$dispatch('close-users-modal')" class="btn-ghost"><x-icon name="x-mark" class="h-4 w-4" />Cancelar</button>
            @else
                <a href="{{ route('users.index') }}" class="btn-ghost"><x-icon name="x-mark" class="h-4 w-4" />Cancelar</a>
            @endif
        </div>
    </form>
</div>
