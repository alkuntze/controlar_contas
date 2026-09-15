<div>
    <h2 class="mb-6 text-xl font-semibold text-ink">Criar conta</h2>

    <form wire:submit="register" class="flex flex-col gap-4">
        <p class="-mt-1 text-xs text-ink-soft">Campos marcados com <span class="text-red-600">*</span> são obrigatórios.</p>

        <div>
            <label class="field-label">Nome <span class="text-red-600">*</span></label>
            <input type="text" wire:model="name" class="field-input" autofocus>
            @error('name') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="field-label">E-mail <span class="text-red-600">*</span></label>
            <input type="email" wire:model="email" class="field-input">
            @error('email') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="field-label">Senha <span class="text-red-600">*</span></label>
            <input type="password" wire:model="password" class="field-input">
            @error('password') <p class="field-error">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="field-label">Confirmar senha <span class="text-red-600">*</span></label>
            <input type="password" wire:model="password_confirmation" class="field-input">
        </div>

        <button type="submit" class="btn-primary">
            Cadastrar
        </button>

        <a href="{{ route('login') }}" class="text-center text-sm text-ink-soft hover:text-ink">
            Já tem conta? Entrar
        </a>
    </form>
</div>
