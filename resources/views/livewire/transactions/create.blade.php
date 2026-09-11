<div class="max-w-lg">
    <form wire:submit="save" class="flex flex-col gap-4">
        <p class="-mt-1 text-xs text-gray-500">Campos marcados com <span class="text-red-600">*</span> são obrigatórios.</p>

        @if ($recurring_bill_id)
            <div class="rounded border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">
                Lançamento gerado a partir da conta recorrente <strong>{{ $description }}</strong>. Confira o valor e as datas antes de salvar.
            </div>
        @endif

        <div>
            <label class="block text-sm font-medium text-gray-700">Tipo <span class="text-red-600">*</span></label>
            <select wire:model.live="type" class="mt-1 w-full rounded border-gray-300 px-3 py-2 shadow-sm focus:border-gray-500 focus:ring-gray-500">
                <option value="income">Entrada</option>
                <option value="expense">Saída</option>
            </select>
            @error('type') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Descrição <span class="text-red-600">*</span></label>
            <input type="text" wire:model="description" class="mt-1 w-full rounded border-gray-300 px-3 py-2 shadow-sm focus:border-gray-500 focus:ring-gray-500">
            @error('description') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Pessoa</label>
            <select wire:model="person_id" class="mt-1 w-full rounded border-gray-300 px-3 py-2 shadow-sm focus:border-gray-500 focus:ring-gray-500">
                <option value="">— Nenhuma —</option>
                @foreach ($people as $person)
                    <option value="{{ $person->id }}">{{ $person->name }}</option>
                @endforeach
            </select>
            @error('person_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Conta <span class="text-red-600">*</span></label>
            <select wire:model="account_id" class="mt-1 w-full rounded border-gray-300 px-3 py-2 shadow-sm focus:border-gray-500 focus:ring-gray-500">
                <option value="">Selecione</option>
                @foreach ($accounts as $account)
                    <option value="{{ $account->id }}">{{ $account->name }}</option>
                @endforeach
            </select>
            @error('account_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Categoria</label>
            <select wire:model="category_id" class="mt-1 w-full rounded border-gray-300 px-3 py-2 shadow-sm focus:border-gray-500 focus:ring-gray-500">
                <option value="">— Nenhuma —</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                @endforeach
            </select>
            @error('category_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Valor <span class="text-red-600">*</span></label>
            <div class="mt-1 flex items-center rounded border border-gray-300 shadow-sm focus-within:border-gray-500 focus-within:ring-1 focus-within:ring-gray-500">
                <span class="pl-3 text-sm text-gray-500">R$</span>
                <input type="text" inputmode="numeric" placeholder="0,00" value="{{ $amount }}"
                    x-on:input="$event.target.value = moneyMask($event.target.value); $wire.amount = $event.target.value"
                    class="w-full border-0 bg-transparent px-2 py-2 focus:ring-0">
            </div>
            @error('amount') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        @if ($type === 'income')
            <div class="rounded border border-gray-200 bg-gray-50 p-4">
                <p class="mb-3 text-sm font-medium text-gray-700">Dízimo e Oferta</p>

                <div class="flex items-center gap-2">
                    <input type="checkbox" id="wantsTithe" wire:model.live="wantsTithe" class="rounded border-gray-300">
                    <label for="wantsTithe" class="text-sm text-gray-700">Dizimar (10% da entrada, sobre a conta e pessoa selecionadas)</label>
                </div>
                @if ($wantsTithe)
                    <p class="mt-1 ml-6 text-sm text-gray-600">
                        Valor do dízimo: <strong>R$ {{ \App\Support\Money::format($this->titheAmount()) }}</strong>
                        <span class="text-xs text-gray-500">({{ rtrim(rtrim(number_format($this->effectiveTithePercent(), 2, ',', '.'), '0'), ',') }}%)</span>
                    </p>
                @endif

                <div class="mt-3 flex items-center gap-2">
                    <input type="checkbox" id="wantsOffering" wire:model.live="wantsOffering" class="rounded border-gray-300">
                    <label for="wantsOffering" class="text-sm text-gray-700">Ofertar</label>
                </div>
                @if ($wantsOffering)
                    <div class="mt-2 ml-6 space-y-2">
                        <div class="flex gap-4 text-sm text-gray-700">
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
                                class="w-full rounded border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-gray-500 focus:ring-gray-500">
                            @error('offeringPercent') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div class="{{ $offeringMode !== 'value' ? 'hidden' : '' }}">
                            <div class="flex max-w-50 items-center rounded border border-gray-300 shadow-sm focus-within:border-gray-500 focus-within:ring-1 focus-within:ring-gray-500">
                                <span class="pl-3 text-sm text-gray-500">R$</span>
                                <label for="offeringValue" class="sr-only">Valor da oferta</label>
                                <input type="text" id="offeringValue" inputmode="numeric" placeholder="0,00"
                                    x-on:input="$event.target.value = moneyMask($event.target.value)" wire:model.live.debounce.150ms="offeringValue"
                                    class="w-full border-0 bg-transparent px-2 py-2 text-sm focus:ring-0">
                            </div>
                            @error('offeringValue') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <p class="text-sm text-gray-600">
                            Valor da oferta: <strong>R$ {{ \App\Support\Money::format($this->offeringAmount()) }}</strong>
                        </p>
                    </div>
                @endif
            </div>
        @endif

        <div class="grid grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700">Competência <span class="text-red-600">*</span></label>
                <input type="date" wire:model="competency_date" class="mt-1 w-full rounded border-gray-300 px-3 py-2 shadow-sm focus:border-gray-500 focus:ring-gray-500">
                @error('competency_date') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Vencimento</label>
                <input type="date" wire:model="due_date" class="mt-1 w-full rounded border-gray-300 px-3 py-2 shadow-sm focus:border-gray-500 focus:ring-gray-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Pagamento</label>
                <input type="date" wire:model="paid_at" class="mt-1 w-full rounded border-gray-300 px-3 py-2 shadow-sm focus:border-gray-500 focus:ring-gray-500">
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700">Parcela atual</label>
                <input type="number" min="1" wire:model="installment_number" class="mt-1 w-full rounded border-gray-300 px-3 py-2 shadow-sm focus:border-gray-500 focus:ring-gray-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Total de parcelas</label>
                <input type="number" min="1" wire:model="installment_total" class="mt-1 w-full rounded border-gray-300 px-3 py-2 shadow-sm focus:border-gray-500 focus:ring-gray-500">
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Observações</label>
            <textarea wire:model="notes" class="mt-1 w-full rounded border-gray-300 px-3 py-2 shadow-sm focus:border-gray-500 focus:ring-gray-500"></textarea>
        </div>

        <div class="flex gap-3">
            <button type="submit" class="flex items-center gap-1.5 rounded bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700"><x-icon name="check" class="h-4 w-4" />Salvar</button>
            @if ($modal)
                <button type="button" wire:click="$dispatch('close-transactions-modal')" class="flex items-center gap-1.5 rounded px-4 py-2 text-sm text-gray-600 hover:text-gray-900"><x-icon name="x-mark" class="h-4 w-4" />Cancelar</button>
            @else
                <a href="{{ route('transactions.index') }}" class="flex items-center gap-1.5 rounded px-4 py-2 text-sm text-gray-600 hover:text-gray-900"><x-icon name="x-mark" class="h-4 w-4" />Cancelar</a>
            @endif
        </div>
    </form>
</div>
