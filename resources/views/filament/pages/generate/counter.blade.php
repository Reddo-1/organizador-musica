@php
    /** @var int $matching */
    /** @var int $total */
    $number = fn (int $value): string => number_format($value, 0, ',', '.');
@endphp

{{-- The answer of the screen: how many songs the filters leave (SPEC §5.7), updated live. --}}
<div class="app-counter" aria-live="polite">
    <p>
        {{-- The key makes the figure a new element on every change, so it fades in (Livewire morphs by key). --}}
        <strong wire:key="counter-{{ $matching }}" @class(['app-num', 'app-counter-figure', 'app-warning' => $matching === 0])>{{ $number($matching) }}</strong>
        de <span class="app-num">{{ $number($total) }}</span> temas cumplen los filtros
    </p>
</div>

{{-- On a phone the result is far below the filters: this bar keeps the figure in view and leads to it. --}}
<div
    class="app-counter-bar"
    x-data="{ seen: false }"
    x-init="
        const target = document.getElementById('resultado')
        if (target) {
            new IntersectionObserver(([entry]) => (seen = entry.isIntersecting), { threshold: 0.15 }).observe(target)
        }
    "
    x-bind:class="{ 'is-hidden': seen }"
    x-bind:inert="seen"
>
    <span class="app-counter-bar-text"><strong class="app-num">{{ $number($matching) }}</strong> {{ $matching === 1 ? 'tema' : 'temas' }}</span>
    <x-filament::button tag="a" href="#resultado" size="sm">Ver resultados</x-filament::button>
</div>
