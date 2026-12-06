@php
    /** @var \App\Models\Song $song */
    $song = $getRecord();
@endphp

<div class="app-cell" data-song="{{ $song->id }}">
    @include('filament.tables.partials.role-select', ['song' => $song])
</div>
