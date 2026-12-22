{{-- Rodapé de todas as telas: direitos reservados à ALLKByte e versão do sistema (arquivo VERSION). --}}
<footer {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center gap-x-2 gap-y-1 px-4 py-4 text-center text-xs text-ink-soft sm:flex-row']) }}>
    <span>
        © {{ now()->year }}
        <a href="https://allkbyte.com.br" target="_blank" rel="noopener noreferrer" class="font-medium underline-offset-4 hover:text-ink hover:underline">ALLKByte Digital Solution</a>.
        Todos os direitos reservados.
    </span>
    <span aria-hidden="true" class="hidden sm:inline">·</span>
    <span>Versão {{ config('app.version') }}</span>
</footer>
