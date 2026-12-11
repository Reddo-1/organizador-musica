@php
    /** @var \App\Models\Song $song */
    $song = $getRecord();
@endphp

{{-- Narrow screens only: the title and, under it, the artist, in one cell. --}}
<div class="app-cell app-identity">
    <span class="app-identity-title">{{ \App\Support\ColorDot::render($song->color) }}{{ $song->title ?: '—' }} <span class="app-format">{{ strtoupper($song->extension()) }}</span></span>
    <span class="app-identity-artist">{{ $song->artist ?: '—' }}</span>
</div>
