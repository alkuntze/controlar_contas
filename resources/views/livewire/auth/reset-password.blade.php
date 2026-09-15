<div>
    <h2 class="mb-6 text-xl font-semibold text-ink">Redefinir senha</h2>

    <form wire:submit="resetPassword" class="flex flex-col gap-4">
        <p class="-mt-1 text-xs text-ink-soft">Campos marcados com <span class="text-red-600">*</span> são obrigatórios.</p>

        <div>
            <label class="field-label">E-mail <span class="text-red-600">*</span></label>
            <input type="email" wire:model="email" class="field-input" autofocus>
            @error('email') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="field-label">Nova senha <span class="text-red-600">*</span></label>
            <input type="password" wire:model="password" class="field-input">
            @error('password') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="field-label">Confirmar nova senha <span class="text-red-600">*</span></label>
            <input type="password" wire:model="password_confirmation" class="field-input">
        </div>

        <button type="submit" class="btn-primary">
            Redefinir senha
        </button>
    </form>
</div>
