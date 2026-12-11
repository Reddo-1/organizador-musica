@php
    /** @var bool $chips Whether the cues are buttons (the song card) or only marks (Biblioteca's dock). */
@endphp

{{--
    The cues of rekordbox over the waveform (SPEC §5.12): hot cues are lettered, memory cues a small
    mark and loops a band. Positions are shares of the song's length, which is the width of the wave.
--}}
<div class="app-cues" x-show="length > 0 && ! failed" x-cloak>
    <template x-for="(cue, index) in song?.cues ?? []" x-bind:key="`${song.id}-${index}`">
        <div class="app-cue" x-bind:class="{ 'is-hot': cue.hot, 'is-loop': cue.end }" x-bind:style="cueStyle(cue)">
            <span class="app-cue-span" aria-hidden="true" x-show="cue.end"></span>
            <span class="app-cue-line" aria-hidden="true"></span>
            @if ($chips)
                <button
                    type="button"
                    class="app-cue-mark"
                    x-on:click="seek(cue.at)"
                    x-on:pointerup="$el.blur()"
                    x-bind:aria-label="cue.label"
                    x-bind:title="cue.label"
                >
                    <span class="app-cue-chip" aria-hidden="true" x-show="cue.hot" x-text="cue.hot"></span>
                </button>
            @endif
        </div>
    </template>
</div>
