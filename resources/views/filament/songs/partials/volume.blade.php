{{--
    The slider stores its position; what is heard is its square (see player.js). The mouse lets go of
    the focus, so that Space, ← → and 1-5 keep working; reached with Tab, the arrows move the volume.
--}}
<label class="app-volume">
    <x-filament::icon icon="heroicon-m-speaker-wave" class="app-listen-icon" />
    <input
        type="range"
        min="0"
        max="1"
        step="0.01"
        aria-label="Volumen"
        x-bind:value="volume"
        x-bind:style="{ '--fill': (volume * 100) + '%' }"
        x-bind:aria-valuetext="Math.round(volume * 100) + ' %'"
        x-on:input="setVolume($event.target.value)"
        x-on:pointerup="$el.blur()"
    >
</label>
