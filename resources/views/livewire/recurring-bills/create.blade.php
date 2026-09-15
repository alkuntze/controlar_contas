<div class="max-w-lg">
    <form wire:submit="save" class="flex flex-col gap-4">
        <p class="-mt-1 text-xs text-ink-soft">Campos marcados com <span class="text-red-600">*</span> são obrigatórios.</p>

        <div>
            <label class="field-label">Descrição <span class="text-red-600">*</span></label>
            <input type="text" wire:model="description" class="field-input">
            @error('description') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="field-label">Categoria <span class="text-red-600">*</span></label>
            <select wire:model="category_id" class="field-input">
                <option value="">Selecione</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                @endforeach
            </select>
            @error('category_id') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="field-label">Conta de pagamento</label>
            <select wire:model="account_id" class="field-input">
                <option value="">— Nenhuma —</option>
                @foreach ($accounts as $account)
                    <option value="{{ $account->id }}">{{ $account->name }}</option>
                @endforeach
            </select>
            @error('account_id') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="field-label">Pessoa</label>
            <select wire:model="person_id" class="field-input">
                <option value="">— Nenhuma —</option>
                @foreach ($people as $person)
                    <option value="{{ $person->id }}">{{ $person->name }}</option>
                @endforeach
            </select>
            @error('person_id') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="field-label">Valor padrão</label>
            <div class="field-money">
                <span class="pl-3 text-sm text-ink-soft">R$</span>
                <input type="text" inputmode="numeric" placeholder="0,00" value="{{ $default_amount }}"
                    x-on:input="$event.target.value = moneyMask($event.target.value); $wire.default_amount = $event.target.value"
                    class="w-full border-0 bg-transparent px-2 py-2 focus:ring-0">
            </div>
            @error('default_amount') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="field-label">Dia de vencimento <span class="text-red-600">*</span></label>
            <input type="number" min="1" max="31" wire:model="due_day" class="field-input">
            @error('due_day') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="field-label">Parcela inicial</label>
                <input type="number" min="1" wire:model="installment_start" class="field-input">
            </div>
            <div>
                <label class="field-label">Total de parcelas</label>
                <input type="number" min="1" wire:model="installment_total" class="field-input">
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="field-label">Início <span class="text-red-600">*</span></label>
                <input type="date" wire:model="start_date" class="field-input">
                @error('start_date') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="field-label">Fim</label>
                <input type="date" wire:model="end_date" class="field-input">
                @error('end_date') <p class="field-error">{{ $message }}</p> @enderror
            </div>
        </div>

        <label class="flex items-center gap-2 text-sm text-ink-soft">
            <input type="checkbox" wire:model="active" class="rounded border-rule text-ink focus:ring-gold">
            Ativa
        </label>

        <div class="flex gap-3">
            <button type="submit" class="btn-primary"><x-icon name="check" class="h-4 w-4" />Salvar</button>
            @if ($modal)
                <button type="button" wire:click="$dispatch('close-recurring-bills-modal')" class="btn-ghost"><x-icon name="x-mark" class="h-4 w-4" />Cancelar</button>
            @else
                <a href="{{ route('recurring-bills.index') }}" class="btn-ghost"><x-icon name="x-mark" class="h-4 w-4" />Cancelar</a>
            @endif
        </div>
    </form>
</div>
