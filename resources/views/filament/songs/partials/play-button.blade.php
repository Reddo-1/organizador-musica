<button
    type="button"
    class="app-play"
    title="Reproducir o pausar (Espacio)"
    aria-label="Reproducir"
    x-on:click="toggle()"
    x-bind:class="{ 'is-playing': playing }"
    x-bind:aria-label="playing ? 'Pausar' : 'Reproducir'"
>
    <x-filament::icon icon="heroicon-s-play" class="app-play-icon app-play-start" />
    <x-filament::icon icon="heroicon-s-pause" class="app-play-icon app-play-stop" />
</button>
