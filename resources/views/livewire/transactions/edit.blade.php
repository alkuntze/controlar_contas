<div class="max-w-lg">
    <form wire:submit="save" class="flex flex-col gap-4">
        <p class="-mt-1 text-xs text-ink-soft">Campos marcados com <span class="text-red-600">*</span> são obrigatórios.</p>

        <div>
            <label class="field-label">Tipo <span class="text-red-600">*</span></label>
            <select wire:model.live="type" class="field-input">
                <option value="income">Entrada</option>
                <option value="expense">Saída</option>
                <option value="transfer">Movimentação de conta</option>
            </select>
            @error('type') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        @if ($type === 'transfer')
            <p class="-mt-2 text-xs text-ink-soft">Transferência entre contas: tira o valor de uma conta e coloca em outra. Não afeta os totais de Entradas/Saídas, só o saldo de cada conta.</p>
        @endif

        <div>
            <label class="field-label">Descrição <span class="text-red-600">*</span></label>
            <input type="text" wire:model="description" class="field-input">
            @error('description') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        @unless ($type === 'transfer')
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
        @endunless

        <div>
            <label class="field-label">{{ $type === 'transfer' ? 'Conta origem' : 'Conta' }} <span class="text-red-600">*</span></label>
            <select wire:model="account_id" class="field-input">
                <option value="">Selecione</option>
                @foreach ($accounts as $account)
                    <option value="{{ $account->id }}">{{ $account->name }}</option>
                @endforeach
            </select>
            @error('account_id') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        @if ($type === 'transfer')
            <div>
                <label class="field-label">Conta destino <span class="text-red-600">*</span></label>
                <select wire:model="destination_account_id" class="field-input">
                    <option value="">Selecione</option>
                    @foreach ($accounts as $account)
                        <option value="{{ $account->id }}">{{ $account->name }}</option>
                    @endforeach
                </select>
                @error('destination_account_id') <p class="field-error">{{ $message }}</p> @enderror
            </div>
        @else
            <div>
                <label class="field-label">Categoria</label>
                <select wire:model="category_id" class="field-input">
                    <option value="">— Nenhuma —</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
                @error('category_id') <p class="field-error">{{ $message }}</p> @enderror
            </div>
        @endif

        <div>
            <label class="field-label">Valor <span class="text-red-600">*</span></label>
            <div class="field-money">
                <span class="pl-3 text-sm text-ink-soft">R$</span>
                <input type="text" inputmode="numeric" placeholder="0,00" value="{{ $amount }}"
                    x-on:input="$event.target.value = moneyMask($event.target.value); $wire.amount = $event.target.value"
                    class="w-full border-0 bg-transparent px-2 py-2 focus:ring-0">
            </div>
            @error('amount') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        @if ($type === 'transfer')
            <div>
                <label class="field-label">Competência <span class="text-red-600">*</span></label>
                <input type="date" wire:model="competency_date" class="field-input">
                @error('competency_date') <p class="field-error">{{ $message }}</p> @enderror
            </div>
        @else
            <div class="grid grid-cols-3 gap-4">
                <div>
                    <label class="field-label">Competência <span class="text-red-600">*</span></label>
                    <input type="date" wire:model="competency_date" class="field-input">
                    @error('competency_date') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="field-label">Vencimento</label>
                    <input type="date" wire:model="due_date" class="field-input">
                </div>
                <div>
                    <label class="field-label">Pagamento</label>
                    <input type="date" wire:model="paid_at" class="field-input">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="field-label">Parcela atual</label>
                    <input type="number" min="1" wire:model="installment_number" class="field-input">
                </div>
                <div>
                    <label class="field-label">Total de parcelas</label>
                    <input type="number" min="1" wire:model="installment_total" class="field-input">
                </div>
            </div>
        @endif

        <div>
            <label class="field-label">Observações</label>
            <textarea wire:model="notes" class="field-input"></textarea>
        </div>

        <div class="flex gap-3">
            <button type="submit" class="btn-primary"><x-icon name="check" class="h-4 w-4" />Salvar</button>
            @if ($modal)
                <button type="button" wire:click="$dispatch('close-transactions-modal')" class="btn-ghost"><x-icon name="x-mark" class="h-4 w-4" />Cancelar</button>
            @else
                <a href="{{ route('transactions.index') }}" class="btn-ghost"><x-icon name="x-mark" class="h-4 w-4" />Cancelar</a>
            @endif
        </div>
    </form>
</div>
