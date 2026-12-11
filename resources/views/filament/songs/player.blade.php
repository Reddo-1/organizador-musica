@php
    /** @var \App\Models\Song|null $song */
    use App\Filament\Pages\Classify;
    use App\Services\AudioPreview;
    use App\Services\SongPlayback;
    use App\Support\ColorDot;
    use App\Support\Palette;
    use App\Support\PathHtml;

    $player = $song ? app(SongPlayback::class)->for($song) : null;
    // $this is the page: only Clasificar moves from song to song, so only it has the autoplay switch.
    $classify = $this instanceof Classify ? $this : null;
    // The form's value, not the saved one: the badge follows the 1-5 keys before saving.
    // 0 is the «–» button: no energy.
    $energy = (int) ($this->data['energy'] ?? 0) ?: null;
    $energyClasses = collect(Palette::ENERGY)
        ->map(fn (string $color, int $level): string => "'fi-color-{$color}': \$wire.data.energy == {$level}")
        ->implode(', ');
@endphp

@if ($song)
    {{--
        The key starts a new player per song. The data attributes are read once, when it starts; they are
        not part of x-data so that a re-render of the form does not restart the audio.
    --}}
    <div
        class="app-player"
        wire:key="player-{{ $song->id }}"
        x-data="appPlayer()"
        data-song="{{ json_encode($player) }}"
        data-autoplay="{{ $classify?->startsPlaying() ? '1' : '0' }}"
        data-skip="{{ $player['skip'] }}"
        x-on:keydown.window="key($event)"
        x-on:keyup.window="keyup($event)"
    >
        <div class="app-player-bg" aria-hidden="true" wire:ignore>
            @if ($player['cover'])
                {{-- No cover answers with an empty page: an image without alt text then draws nothing. --}}
                <img src="{{ $player['cover'] }}" alt="">
            @endif
        </div>

        <div class="app-player-head">
            <div class="app-player-names">
                <p class="app-player-title">{{ ColorDot::render($song->color) }}{{ $song->title ?: '—' }}</p>
                <p class="app-player-artist">
                    <span>{{ $song->artist ?: '—' }}</span>
                    <span class="app-format">{{ strtoupper($song->extension()) }}</span>
                </p>
            </div>

            <span
                @class(['app-player-energy', 'fi-color', 'fi-color-'.Palette::energy($energy) => $energy !== null, 'is-empty' => $energy === null])
                x-bind:class="{ {{ $energyClasses }}, 'is-empty': ! Number($wire.data.energy) }"
                x-text="Number($wire.data.energy) ? 'Energía ' + $wire.data.energy : 'Sin energía'"
            >{{ $energy === null ? 'Sin energía' : "Energía {$energy}" }}</span>
        </div>

        @if ($player['status'] === AudioPreview::MISSING)
            <p class="app-player-notice app-warning">No se encuentra el archivo: reubícalo en Escanear.</p>
        @elseif ($player['status'] === AudioPreview::NEEDS_FFMPEG)
            <p class="app-player-notice">Configura ffmpeg para escucharlo aquí.</p>
        @else
            {{-- wire:ignore keeps the audio playing while the form re-renders. --}}
            <div class="app-player-body" wire:ignore>
                <div @class(['app-wavebox', 'has-cues' => $player['cues'] !== []])>
                    <div class="app-wave" x-ref="wave"></div>

                    @include('filament.songs.partials.cues', ['chips' => true])
                </div>

                <audio x-ref="audio"></audio>

                <p class="app-player-notice app-warning" role="alert" x-show="failed" x-cloak>No se puede reproducir este archivo.</p>

                <div class="app-player-controls">
                    @include('filament.songs.partials.play-button')

                    @include('filament.songs.partials.time')

                    @include('filament.songs.partials.volume')

                    @if ($classify)
                        <button
                            type="button"
                            role="switch"
                            class="app-autoplay"
                            title="Empezar a sonar al pasar a otro tema"
                            x-on:click="toggleAutoplay()"
                            x-on:pointerup="$el.blur()"
                            x-bind:aria-checked="autoplay ? 'true' : 'false'"
                        >
                            <span class="app-switch" aria-hidden="true"></span>
                            Autoplay
                        </button>
                    @endif
                </div>
            </div>
        @endif

        <div class="app-player-foot">
            @if ($player['status'] === AudioPreview::NATIVE || $player['status'] === AudioPreview::CONVERTED)
                <p class="app-player-keys">
                    <span><kbd>Espacio</kbd> pausa</span>
                    <span><kbd>←</kbd> <kbd>→</kbd> {{ $song->bpm > 0 ? SongPlayback::BARS.' compases ('.round($player['skip']).' s)' : round($player['skip']).' s' }}</span>
                    @if ($player['cues'] !== [])
                        <span><kbd>Mayús</kbd> + <kbd>←</kbd> <kbd>→</kbd> cues</span>
                    @endif
                </p>
            @endif

            @if ($song->label || $song->rekordbox_added_on)
                <p class="app-player-source">{{ implode(' · ', array_filter([$song->label, $song->rekordbox_added_on ? 'En rekordbox desde '.$song->rekordbox_added_on->translatedFormat('j M Y') : null])) }}</p>
            @endif

            <div class="app-player-meta">
                {!! PathHtml::render($song->path, 'app-path-block') !!}

                @if ($song->duration)
                    <span class="app-num app-player-duration">{{ gmdate($song->duration >= 3600 ? 'G:i:s' : 'i:s', (int) round($song->duration)) }}</span>
                @endif
            </div>
        </div>
    </div>
@endif
