<div>
    <h2 class="mb-6 text-xl font-semibold text-ink">Entrar</h2>

    <form wire:submit="login" class="flex flex-col gap-4">
        <p class="-mt-1 text-xs text-ink-soft">Campos marcados com <span class="text-red-600">*</span> são obrigatórios.</p>

        <div>
            <label class="field-label">E-mail <span class="text-red-600">*</span></label>
            <input type="email" wire:model="email" class="field-input" autofocus>
            @error('email') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="field-label">Senha <span class="text-red-600">*</span></label>
            <input type="password" wire:model="password" class="field-input">
            @error('password') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <label class="flex items-center gap-2 text-sm text-ink-soft">
            <input type="checkbox" wire:model="remember" class="rounded border-rule text-ink focus:ring-gold">
            Lembrar de mim
        </label>

        <button type="submit" class="btn-primary">
            Entrar
        </button>

        <a href="{{ route('password.request') }}" class="text-center text-sm text-ink-soft hover:text-ink">
            Esqueceu a senha?
        </a>
    </form>
</div>
