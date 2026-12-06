@php
    /** @var \App\Models\Playlist $playlist */
    /** @var \Illuminate\Support\Collection<int, \App\Models\Song> $songs  The first ones of the playlist. */
    /** @var int $total */
    /** @var float $seconds */
    /** @var int $unknown */
    /** @var int $shown */
    use App\Support\Duration;
    use App\Support\Plural;
@endphp

{{-- A playlist of the history: the songs the .m3u8 lists, read only. --}}
<section class="app-panel app-results" aria-label="Temas de la playlist">
    <header class="app-results-head">
        <p class="app-panel-meta">
            <span class="app-num">{{ Plural::of($total, 'tema', 'temas') }}</span>
            @if ($total > 0)
                <span>·</span>
                <span class="app-num">{{ Duration::human($seconds) }}</span>
                @if ($unknown > 0)
                    <span>({{ Plural::of($unknown, 'tema', 'temas') }} sin duración)</span>
                @endif
            @endif
            <span>·</span>
            <span>Guardada el <span class="app-num">{{ $playlist->updated_at->format('d/m/Y H:i') }}</span></span>
        </p>
    </header>

    <div class="app-results-body">
        @if ($total === 0)
            <p class="app-empty-line">Esta playlist está vacía.</p>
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
</section>
