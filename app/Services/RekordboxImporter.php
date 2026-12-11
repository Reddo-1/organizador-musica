<?php

namespace App\Services;

use App\Data\RekordboxImportResult;
use App\Data\RekordboxTrack;
use App\Enums\ValueSource;
use App\Models\Cue;
use App\Models\Song;
use App\Support\LocalPath;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Brings what rekordbox knows into the songs already in the library, matched by path (SPEC §5.12).
 * BPM and key replace the ones of the tags, never one corrected by hand; label, comment, colour,
 * date added and cues are rekordbox's and are copied as they are. It adds no song, and never
 * writes to the XML or to an audio file.
 */
final class RekordboxImporter
{
    /** How many tracks without a song the summary lists. */
    private const EXAMPLES = 10;

    public function __construct(
        private readonly RekordboxXml $xml,
        private readonly Settings $settings,
    ) {}

    /** @param  string|null  $file  The XML; the one in Ajustes when null. */
    public function import(?string $file = null): RekordboxImportResult
    {
        $file = trim($file ?? (string) $this->settings->rekordboxXml());

        if ($file === '') {
            throw new RuntimeException('No hay ningún XML de rekordbox elegido. Ponlo en Ajustes.');
        }

        // A collection of thousands of tracks takes a while.
        @set_time_limit(0);

        // All or nothing: an XML that turns out to be broken halfway changes no song.
        $result = DB::transaction(fn (): RekordboxImportResult => $this->apply($file));

        $this->settings->setLastRekordboxImport($result);

        return $result;
    }

    private function apply(string $file): RekordboxImportResult
    {
        $songs = Song::query()->get()->keyBy('path_key');
        $matched = [];
        $unmatched = [];
        $tracks = 0;
        $counts = ['bpmReplaced' => 0, 'keyReplaced' => 0, 'bpmKept' => 0, 'keyKept' => 0, 'cues' => 0];

        foreach ($this->xml->tracks($file) as $track) {
            $tracks++;
            $key = LocalPath::key($track->path);
            $song = $songs->get($key);

            if ($song === null) {
                $unmatched[$key] = $track->path;

                continue;
            }

            // The same file listed twice in the collection counts once, and the first one wins.
            if (isset($matched[$key])) {
                continue;
            }

            $matched[$key] = true;
            $this->update($song, $track, $counts);
        }

        return new RekordboxImportResult(
            file: $file,
            tracks: $tracks,
            matched: count($matched),
            unmatched: count($unmatched),
            unmatchedExamples: array_slice(array_values($unmatched), 0, self::EXAMPLES),
            bpmReplaced: $counts['bpmReplaced'],
            keyReplaced: $counts['keyReplaced'],
            bpmKept: $counts['bpmKept'],
            keyKept: $counts['keyKept'],
            cues: $counts['cues'],
        );
    }

    /** @param  array<string, int>  $counts */
    private function update(Song $song, RekordboxTrack $track, array &$counts): void
    {
        // A track rekordbox has not analysed (no BPM, no key) leaves what the song had.
        if ($track->bpm !== null) {
            $differs = $song->bpm === null || abs($song->bpm - $track->bpm) >= 0.005;

            if ($song->bpm_source === ValueSource::Manual) {
                $counts['bpmKept'] += (int) $differs;
            } else {
                $counts['bpmReplaced'] += (int) $differs;
                $song->bpm = $track->bpm;
                $song->bpm_source = ValueSource::Rekordbox;
            }
        }

        if ($track->musicalKey !== null) {
            $differs = $song->musical_key !== $track->musicalKey;

            if ($song->key_source === ValueSource::Manual) {
                $counts['keyKept'] += (int) $differs;
            } else {
                $counts['keyReplaced'] += (int) $differs;
                $song->musical_key = $track->musicalKey;
                $song->key_source = ValueSource::Rekordbox;
            }
        }

        $song->label = $track->label;
        $song->color = $track->color;
        $song->rekordbox_comment = $track->comment;
        $song->rekordbox_added_on = $track->addedOn;

        if ($song->discovered_year === null && $track->addedOn !== null) {
            $song->discovered_year = (int) substr($track->addedOn, 0, 4);
        }

        $song->save();

        Cue::query()->where('song_id', $song->id)->delete();

        if ($track->cues !== []) {
            Cue::query()->insert(array_map(fn ($cue): array => [
                'song_id' => $song->id,
                'hot_cue' => $cue->hotCue,
                'type' => $cue->type,
                'name' => $cue->name,
                'start' => $cue->start,
                'end' => $cue->end,
                'color' => $cue->color,
            ], $track->cues));
        }

        $counts['cues'] += count($track->cues);
    }
}
