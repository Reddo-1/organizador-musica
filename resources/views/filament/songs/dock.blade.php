{{--
    Biblioteca's player: one song at a time, fixed at the bottom so the table stays usable while it
    plays. wire:ignore keeps the audio going when Livewire re-renders the table.
--}}
<div wire:ignore>
    <div
        class="app-dock"
        x-data="appPlayer({ compact: true })"
        x-on:app-dock-play.window="show($event.detail)"
        x-on:keydown.window="key($event)"
        x-on:keyup.window="keyup($event)"
        x-show="song !== null"
        x-cloak
        x-transition:enter="app-dock-enter"
        x-transition:enter-start="app-dock-from"
        x-transition:leave="app-dock-leave"
        x-transition:leave-end="app-dock-from"
        role="region"
        aria-label="Reproductor"
    >
        <div class="app-player-bg" aria-hidden="true">
            <template x-if="song && song.cover">
                <img x-bind:src="song.cover" alt="">
            </template>
        </div>

        @include('filament.songs.partials.play-button')

        <span class="app-dock-label" x-text="song?.label" x-bind:title="song?.label"></span>

        <div class="app-wavebox" x-show="! failed">
            <div class="app-wave" x-ref="wave"></div>

            @include('filament.songs.partials.cues', ['chips' => false])
        </div>

        <span class="app-dock-failed app-warning" role="alert" x-show="failed" x-cloak>No se puede reproducir</span>

        @include('filament.songs.partials.time')

        @include('filament.songs.partials.volume')

        <button type="button" class="app-dock-close" x-on:click="close()" aria-label="Cerrar el reproductor" title="Cerrar">
            <x-filament::icon icon="heroicon-m-x-mark" class="app-listen-icon" />
        </button>

        <audio x-ref="audio"></audio>
    </div>
</div>
