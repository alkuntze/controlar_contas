<div class="max-w-lg">
    <form wire:submit="save" class="flex flex-col gap-4">
        <p class="-mt-1 text-xs text-ink-soft">Campos marcados com <span class="text-red-600">*</span> são obrigatórios.</p>

        @if ($recurring_bill_id)
            <div class="rounded border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">
                Lançamento gerado a partir da conta recorrente <strong>{{ $description }}</strong>. Confira o valor e as datas antes de salvar.
            </div>
        @endif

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

        @if ($type === 'income')
            <div class="rounded-md border border-rule bg-paper p-4">
                <p class="mb-3 text-sm font-medium text-ink-soft">Dízimo e Oferta</p>

                <div class="flex items-center gap-2">
                    <input type="checkbox" id="wantsTithe" wire:model.live="wantsTithe" class="rounded border-rule text-ink focus:ring-gold">
                    <label for="wantsTithe" class="text-sm text-ink-soft">Dizimar (10% da entrada, sobre a conta e pessoa selecionadas)</label>
                </div>
                @if ($wantsTithe)
                    <p class="mt-1 ml-6 text-sm text-ink-soft">
                        Valor do dízimo: <strong>R$ {{ \App\Support\Money::format($this->titheAmount()) }}</strong>
                        <span class="text-xs text-ink-soft">({{ rtrim(rtrim(number_format($this->effectiveTithePercent(), 2, ',', '.'), '0'), ',') }}%)</span>
                    </p>
                @endif

                <div class="mt-3 flex items-center gap-2">
                    <input type="checkbox" id="wantsOffering" wire:model.live="wantsOffering" class="rounded border-rule text-ink focus:ring-gold">
                    <label for="wantsOffering" class="text-sm text-ink-soft">Ofertar</label>
                </div>
                @if ($wantsOffering)
                    <div class="mt-2 ml-6 space-y-2">
                        <div class="flex gap-4 text-sm text-ink-soft">
                            <label for="offeringModePercent" class="flex items-center gap-1">
                                <input type="radio" id="offeringModePercent" wire:model.live="offeringMode" value="percent"> Porcentagem
                            </label>
                            <label for="offeringModeValue" class="flex items-center gap-1">
                                <input type="radio" id="offeringModeValue" wire:model.live="offeringMode" value="value"> Valor fixo
                            </label>
                        </div>

                        {{-- Os dois campos ficam sempre no DOM (nunca inseridos/removidos via @if) e só
                             alternam de visibilidade por CSS — evita que o Livewire precise recriar o
                             <input> ao trocar de modo, o que quebrava o binding do x-on:input abaixo. --}}
                        <div class="max-w-40 {{ $offeringMode !== 'percent' ? 'hidden' : '' }}">
                            <label for="offeringPercent" class="sr-only">Porcentagem da oferta</label>
                            <input type="number" id="offeringPercent" step="0.01" min="0.01" max="100" wire:model.live="offeringPercent"
                                placeholder="{{ rtrim(rtrim(number_format($this->effectiveOfferingPercent(), 2, ',', '.'), '0'), ',') }}"
                                class="field-input-sm">
                            @error('offeringPercent') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="{{ $offeringMode !== 'value' ? 'hidden' : '' }}">
                            <div class="field-money max-w-50">
                                <span class="pl-3 text-sm text-ink-soft">R$</span>
                                <label for="offeringValue" class="sr-only">Valor da oferta</label>
                                <input type="text" id="offeringValue" inputmode="numeric" placeholder="0,00"
                                    x-on:input="$event.target.value = moneyMask($event.target.value)" wire:model.live.debounce.150ms="offeringValue"
                                    class="w-full border-0 bg-transparent px-2 py-2 text-sm focus:ring-0">
                            </div>
                            @error('offeringValue') <p class="field-error">{{ $message }}</p> @enderror
                        </div>

                        <p class="text-sm text-ink-soft">
                            Valor da oferta: <strong>R$ {{ \App\Support\Money::format($this->offeringAmount()) }}</strong>
                        </p>
                    </div>
                @endif
            </div>
        @endif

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
