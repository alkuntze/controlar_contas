<div class="max-w-lg">
    <form wire:submit="save" class="flex flex-col gap-4">
        <p class="-mt-1 text-xs text-ink-soft">Campos marcados com <span class="text-red-600">*</span> são obrigatórios.</p>

        <div>
            <label class="field-label">Nome <span class="text-red-600">*</span></label>
            <input type="text" wire:model="name" class="field-input">
            @error('name') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="field-label">Categoria pai</label>
            <select wire:model="parent_id" class="field-input">
                <option value="">— Nenhuma —</option>
                @foreach ($parentOptions as $option)
                    <option value="{{ $option->id }}">{{ $option->name }}</option>
                @endforeach
            </select>
            @error('parent_id') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <label class="flex items-center gap-2 text-sm text-ink-soft">
            <input type="checkbox" wire:model="active" class="rounded border-rule text-ink focus:ring-gold">
            Ativa
        </label>

        <div class="flex gap-3">
            <button type="submit" class="btn-primary"><x-icon name="check" class="h-4 w-4" />Salvar</button>
            @if ($modal)
                <button type="button" wire:click="$dispatch('close-categories-modal')" class="btn-ghost"><x-icon name="x-mark" class="h-4 w-4" />Cancelar</button>
            @else
                <a href="{{ route('categories.index') }}" class="btn-ghost"><x-icon name="x-mark" class="h-4 w-4" />Cancelar</a>
            @endif
        </div>
    </form>
</div>
