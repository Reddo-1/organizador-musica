@php
    /** @var array{result: \App\Data\RekordboxImportResult, at: \Carbon\CarbonImmutable}|null $import */
    use App\Support\PathHtml;

    $figure = fn (int $number): string => number_format($number, 0, ',', '.');
@endphp

<div class="app-rekordbox">
    @if (! $import)
        <p class="app-empty-line">Aún no se ha importado nada.</p>
    @else
        @php $result = $import['result']; @endphp

        <p class="app-rekordbox-when">Última importación: <span class="app-num">{{ $import['at']->locale('es')->isoFormat('D [de] MMMM, HH:mm') }}</span></p>

        <dl class="app-facts">
            <div><dt>Pistas en el XML</dt><dd class="app-num">{{ $figure($result->tracks) }}</dd></div>
            <div><dt>Temas emparejados</dt><dd class="app-num">{{ $figure($result->matched) }}</dd></div>
            <div><dt>BPM cambiados</dt><dd class="app-num">{{ $figure($result->bpmReplaced) }}</dd></div>
            <div><dt>Keys cambiadas</dt><dd class="app-num">{{ $figure($result->keyReplaced) }}</dd></div>
            @if ($result->bpmKept || $result->keyKept)
                <div><dt>Corregidos a mano, sin cambiar</dt><dd class="app-num">{{ $figure($result->bpmKept) }} BPM · {{ $figure($result->keyKept) }} key</dd></div>
            @endif
            <div><dt>Cues</dt><dd class="app-num">{{ $figure($result->cues) }}</dd></div>
            <div><dt>Pistas que no están en la biblioteca</dt><dd class="app-num">{{ $figure($result->unmatched) }}</dd></div>
        </dl>

        @if ($result->unmatched > 0)
            <details class="app-disclosure">
                <summary class="app-block-title">Ver las que no están</summary>
                <ul class="app-list">
                    @foreach ($result->unmatchedExamples as $path)
                        <li>{!! PathHtml::render($path, 'app-path-block') !!}</li>
                    @endforeach
                    @if ($result->unmatched > count($result->unmatchedExamples))
                        <li class="app-empty-line">y {{ $figure($result->unmatched - count($result->unmatchedExamples)) }} más</li>
                    @endif
                </ul>
            </details>
        @endif
    @endif
</div>
