<div>
    <h2 class="mb-6 text-xl font-semibold text-ink">Recuperar senha</h2>

    @if ($status)
        <div class="mb-4 rounded bg-green-100 px-4 py-2 text-sm text-green-800">{{ $status }}</div>
    @endif

    <form wire:submit="sendResetLink" class="flex flex-col gap-4">
        <p class="-mt-1 text-xs text-ink-soft">Campos marcados com <span class="text-red-600">*</span> são obrigatórios.</p>

        <div>
            <label class="field-label">E-mail <span class="text-red-600">*</span></label>
            <input type="email" wire:model="email" class="field-input" autofocus>
            @error('email') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <button type="submit" class="btn-primary">
            Enviar link de recuperação
        </button>

        <a href="{{ route('login') }}" class="text-center text-sm text-ink-soft hover:text-ink">
            Voltar para o login
        </a>
    </form>
</div>
