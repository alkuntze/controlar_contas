@props(['icon', 'label', 'iconClass' => 'bg-ink/5 text-ink', 'valueClass' => 'text-ink'])

<div class="flex items-center justify-between gap-4 px-5 py-3.5">
    <div class="flex min-w-0 items-center gap-3">
        <div @class(['flex h-8 w-8 shrink-0 items-center justify-center rounded-md', $iconClass])>
            <x-icon :name="$icon" class="h-4 w-4" />
        </div>
        <p class="truncate text-sm text-ink-soft">{{ $label }}</p>
    </div>
    <p @class(['shrink-0 font-serif text-xl font-medium', $valueClass])>{{ $slot }}</p>
</div>
