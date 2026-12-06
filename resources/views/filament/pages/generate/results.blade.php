@php
    /** @var \Illuminate\Support\Collection<int, \App\Models\Song> $songs  The first ones the filters leave. */
    /** @var int $total  How many songs the filters leave. */
    /** @var float $seconds */
    /** @var int $unknown  Songs of the result without a duration. */
    /** @var int $library  Songs in the whole library. */
    /** @var int $shown  How many rows the list shows at most. */
    /** @var string $defaultName */
    /** @var ?string $savedPath */
    use App\Filament\Pages\Scan;
    use App\Support\Duration;
    use App\Support\PathHtml;
    use App\Support\Plural;
@endphp

{{-- What the filters leave (SPEC §5.7): the songs in the order of the .m3u8 and the way to export them. --}}
<section id="resultado" class="app-panel app-results app-results-sticky" aria-label="Resultado de los filtros">
    <header class="app-results-head">
        <div class="app-results-name">
            <label class="app-presets-label" for="playlist-name">Nombre de la playlist</label>
            <x-filament::input.wrapper>
                <x-filament::input
                    id="playlist-name"
                    type="text"
                    wire:model="playlistName"
                    :placeholder="$defaultName"
                    maxlength="120"
                    autocomplete="off"
                    spellcheck="false"
                />
            </x-filament::input.wrapper>
            <p class="app-help">Es el nombre del .m3u8. Si ya hay una playlist con este nombre, se sustituye.</p>
        </div>

        {{-- The way out stays at the top: the first thing in reach, whatever the height of the window. --}}
        <div class="app-results-bar">
            <div class="app-results-actions">
                <x-filament::button wire:click="saveM3u8" :disabled="$total === 0">Guardar .m3u8</x-filament::button>
                <x-filament::button color="gray" wire:click="downloadM3u8" :disabled="$total === 0">Descargar .m3u8</x-filament::button>
            </div>
            <p class="app-panel-meta" aria-live="polite">
                <span class="app-num">{{ Plural::of($total, 'tema', 'temas') }}</span>
                @if ($total > 0)
                    <span>·</span>
                    <span class="app-num">{{ Duration::human($seconds) }}</span>
                    @if ($unknown > 0)
                        <span>({{ Plural::of($unknown, 'tema', 'temas') }} sin duración)</span>
                    @endif
                @endif
            </p>
        </div>

        @if ($savedPath)
            <p class="app-results-saved">Guardada en {!! PathHtml::render($savedPath) !!}</p>
        @endif
    </header>

    <div class="app-results-body">
        @if ($library === 0)
            <p class="app-empty-line">Aún no hay temas en la biblioteca. Escanea tu carpeta de música para darlos de alta y clasificarlos; después podrás exportar playlists desde aquí.</p>
            <div class="app-empty-action">
                <x-filament::button tag="a" :href="Scan::getUrl()" icon="heroicon-o-folder-open">Escanear carpeta</x-filament::button>
            </div>
        @elseif ($total === 0)
            <p class="app-empty-line">Ningún tema cumple los filtros. Quita alguno para ver resultados.</p>
        @else
            @include('filament.songs.list', ['songs' => $songs])

            @if ($total > $shown)
                <p class="app-results-more">
                    Se muestran los primeros <span class="app-num">{{ number_format($shown, 0, ',', '.') }}</span>:
                    el .m3u8 lleva los <span class="app-num">{{ number_format($total, 0, ',', '.') }}</span>.
                </p>
            @endif
        @endif
    </div>

    <footer>
        <p class="app-help">Arrastra el .m3u8 a <em>Playlists</em> en rekordbox (o <em>Archivo → Importar → Importar playlist</em>).</p>
    </footer>
</section>
