<?php

namespace App\Services;

use App\Models\Cue;
use App\Models\Song;
use App\Support\Duration;

/**
 * What the player needs to know about a song: where its audio, waveform and cover come from, and
 * how far ← and → jump. The song card and Biblioteca's ▶ both take it from here.
 */
final class SongPlayback
{
    /** ← and → move this many bars of four beats… */
    public const BARS = 16;

    /** …or this many seconds when the song has no BPM. */
    public const SKIP_WITHOUT_BPM = 10.0;

    public function __construct(private readonly AudioPreview $preview) {}

    public static function skipSeconds(?float $bpm): float
    {
        return $bpm > 0 ? round(self::BARS * 4 * 60 / $bpm, 2) : self::SKIP_WITHOUT_BPM;
    }

    /**
     * @return array{id: int, label: string, status: string, src: string, retry: ?string, peaks: ?string, cover: ?string, duration: ?float, skip: float, cues: list<array{at: float, end: ?float, hot: ?string, label: string, color: ?string}>}
     */
    public function for(Song $song): array
    {
        $status = $this->preview->status($song);
        // The version in the address lets the browser keep the waveform and the cover until the file changes.
        $version = $status === AudioPreview::MISSING ? null : filemtime($song->localPath());

        return [
            'id' => $song->id,
            'label' => $song->displayName(),
            'status' => $status,
            'src' => route('songs.audio', $song),
            // A browser may know the container but not the codec (ALAC in .m4a): retry through ffmpeg.
            'retry' => $this->preview->hasFfmpeg() ? route('songs.audio', [$song, 'preview' => 1]) : null,
            'peaks' => $version === null ? null : route('songs.peaks', [$song, 'v' => $version]),
            'cover' => $version === null ? null : route('songs.cover', [$song, 'v' => $version]),
            'duration' => $song->duration,
            'skip' => self::skipSeconds($song->bpm),
            'cues' => $song->cues->map(fn (Cue $cue): array => [
                'at' => $cue->start,
                'end' => $cue->end,
                'hot' => $cue->letter(),
                // "Cue A · Drop · 0:45"
                'label' => implode(' · ', array_filter([
                    ($cue->type === 'loop' ? 'Loop' : 'Cue').($cue->letter() === null ? '' : " {$cue->letter()}"),
                    $cue->name,
                    // Cut, not rounded: the same figure the player shows when it gets there.
                    Duration::clock(floor($cue->start)),
                ])),
                'color' => $cue->color,
            ])->all(),
        ];
    }
}
