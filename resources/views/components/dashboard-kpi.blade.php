@props(['icon', 'label', 'iconClass' => 'bg-ink/5 text-ink', 'valueClass' => 'text-ink'])

<div class="paper-panel flex items-start gap-3 p-5">
    <div @class(['flex h-10 w-10 shrink-0 items-center justify-center rounded-md', $iconClass])>
        <x-icon :name="$icon" class="h-5 w-5" />
    </div>
    <div class="min-w-0">
        <p class="text-sm text-ink-soft">{{ $label }}</p>
        <p @class(['mt-0.5 truncate font-serif text-2xl font-medium', $valueClass])>{{ $slot }}</p>
    </div>
</div>
