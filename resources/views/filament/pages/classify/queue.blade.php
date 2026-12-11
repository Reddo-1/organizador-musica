@php
    /** @var \Illuminate\Support\Collection<int, \App\Models\Song> $songs */
    /** @var list<int> $remaining Songs of the queue that still belong to the view; the rest are done. */
    use App\Support\ColorDot;
    use App\Support\Palette;

    $pending = count($remaining);
@endphp

{{--
    From lg up the queue is a column beside the card. Below that it folds to its header
    ("Cola · 14 pendientes") so the song being classified is the first thing on screen.
--}}
<section
    class="app-panel app-queue"
    aria-label="Cola de temas"
    x-data="{ open: false, narrow: window.matchMedia('(max-width: 63.99rem)').matches }"
    x-on:resize.window.debounce.150ms="narrow = window.matchMedia('(max-width: 63.99rem)').matches"
    x-bind:class="{ 'is-open': open }"
>
    <header class="app-queue-head">
        {{-- Below lg it is the fold's button; from lg up it is only a heading, so it leaves the tab order and has no aria-expanded. --}}
        <button
            type="button"
            class="app-queue-toggle"
            x-on:click="open = ! open"
            x-bind:tabindex="narrow ? 0 : -1"
            x-effect="narrow ? $el.setAttribute('aria-expanded', open ? 'true' : 'false') : $el.removeAttribute('aria-expanded')"
        >
            <span class="app-panel-title">Cola</span>
            <span class="app-panel-meta app-num">{{ $pending === 1 ? '1 pendiente' : number_format($pending, 0, ',', '.').' pendientes' }}<span class="app-queue-of"> de {{ number_format($songs->count(), 0, ',', '.') }}</span></span>
            <x-filament::icon icon="heroicon-m-chevron-down" class="app-queue-chevron" x-bind:class="{ 'is-open': open }" />
        </button>
    </header>

    @if ($songs->isEmpty())
        <p class="app-empty-line">La cola está vacía.</p>
    @else
        <ol
            class="app-queue-list"
            x-on:click="if ($event.target.closest('.app-queue-item')) open = false"
        >
            @foreach ($songs as $index => $song)
                @php $isCurrent = $song->id === $this->songId; @endphp
                <li wire:key="queue-{{ $song->id }}-{{ $isCurrent ? 'current' : 'rest' }}">
                    <button
                        type="button"
                        wire:click="selectSong({{ $song->id }})"
                        @if ($isCurrent)
                            aria-current="true"
                            x-init="$el.scrollIntoView({ block: 'nearest' })"
                        @endif
                        @class(['app-queue-item', 'is-current' => $isCurrent, 'is-done' => ! in_array($song->id, $remaining, true)])
                    >
                        <span class="app-queue-index app-num">{{ $index + 1 }}</span>
                        <span class="app-queue-text">
                            <span class="app-queue-title">{{ ColorDot::render($song->color) }}{{ $song->title }}</span>
                            <span class="app-queue-artist">{{ $song->artist ?? '—' }}</span>
                        </span>
                        @if ($song->energy)
                            <span class="app-queue-energy fi-color fi-color-{{ Palette::energy($song->energy) }} app-num" title="Energía {{ $song->energy }}">{{ $song->energy }}</span>
                        @endif
                    </button>
                </li>
            @endforeach
        </ol>
    @endif
</section>
