@php
    /** @var \Illuminate\Support\Collection<int, \App\Models\Song> $songs */
    use App\Filament\Resources\Songs\Tables\SongsTable;
    use App\Support\ColorDot;
    use App\Support\Duration;
    use App\Support\Palette;
@endphp

{{-- Songs as read-only rows, in the order of the .m3u8: the result of Generar playlist and a playlist of the history. --}}
<ul class="app-songlist">
    @foreach ($songs as $song)
        <li class="app-songlist-item" wire:key="song-{{ $song->id }}">
            <span class="app-songlist-text">
                <span class="app-songlist-title">{{ ColorDot::render($song->color) }}<span class="app-songlist-name">{{ $song->title }}</span><span class="app-format">{{ strtoupper($song->extension()) }}</span></span>
                <span class="app-songlist-artist">{{ $song->artist ?? '—' }}</span>
            </span>
            <span class="app-songlist-meta">
                <span class="app-songlist-energy">
                    @if ($song->energy)
                        <span class="app-queue-energy fi-color fi-color-{{ Palette::energy($song->energy) }} app-num" title="Energía {{ $song->energy }}">{{ $song->energy }}</span>
                    @endif
                </span>
                <span class="app-songlist-role">{{ $song->set_role?->getLabel() }}</span>
                <span class="app-num app-songlist-figure">{{ $song->bpm ? SongsTable::bpm($song->bpm) : '—' }}</span>
                <span class="app-key app-songlist-figure">{{ $song->musical_key ?? '—' }}</span>
                <span class="app-num app-songlist-figure">{{ Duration::clock($song->duration) }}</span>
            </span>
        </li>
    @endforeach
</ul>
