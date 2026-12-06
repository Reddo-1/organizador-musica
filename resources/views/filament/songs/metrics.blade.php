@php
    use App\Filament\Pages\Classify;
    use App\Filament\Resources\Songs\SongResource;
    use App\Support\Plural;

    /** @var array{total: int, withEnergy: int, withPercussion: int, missing: int} $stats */
    $pending = $stats['total'] - $stats['withEnergy'];
@endphp

{{--
    The library in one calm line instead of four figures: how many songs, how many have energy, and
    what is left to classify (a way into Clasificar). "No encontrados" only shows when there are some.
    The same element listens for a saved row (setEnergy / setRole) and flashes it for 600 ms.
--}}
<p
    class="app-libline"
    aria-label="Resumen de la biblioteca"
    x-data
    x-on:app-row-saved.window="
        const song = $event.detail.song
        setTimeout(() => {
            const row = document.querySelector(`.fi-ta-row:has([data-song='${song}'])`)
            if (! row) return
            row.classList.remove('app-flash')
            void row.offsetWidth
            row.classList.add('app-flash')
        }, 40)
    "
>
    <span><strong class="app-num">{{ Plural::of($stats['total'], 'tema', 'temas') }}</strong></span>
    <span class="app-libline-sep" aria-hidden="true">·</span>
    <span><span class="app-num">{{ number_format($stats['withEnergy'], 0, ',', '.') }}</span> con energía</span>
    <span class="app-libline-sep" aria-hidden="true">·</span>
    @if ($pending > 0)
        <a class="app-libline-link" href="{{ Classify::getUrl() }}"><span class="app-num">{{ number_format($pending, 0, ',', '.') }}</span> por clasificar <span aria-hidden="true">→</span></a>
    @else
        <span>Todo clasificado</span>
    @endif
    @if ($stats['missing'] > 0)
        <span class="app-libline-sep" aria-hidden="true">·</span>
        <a class="app-libline-link app-warning" href="{{ SongResource::getUrl('index', ['filters' => ['missing' => ['value' => 1]]]) }}"><span class="app-num">{{ number_format($stats['missing'], 0, ',', '.') }}</span> no {{ $stats['missing'] === 1 ? 'encontrado' : 'encontrados' }}</a>
    @endif
</p>
