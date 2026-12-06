<?php

namespace App\Services;

use App\Models\Playlist;
use App\Models\Song;
use Illuminate\Support\Collection;

/**
 * What the history of playlists does with one (SPEC §5.7): its length, and its .m3u8 for
 * rekordbox, saved in the playlists folder or rendered to download. A playlist is no longer
 * shaped by hand (songs out, dragged into place, renamed): it is saved again from Generar playlist.
 */
final class PlaylistEditor
{
    public function __construct(private readonly M3u8Exporter $exporter) {}

    /** @return array{seconds: float, unknown: int} Total length, and how many songs have none. */
    public function duration(Playlist $playlist): array
    {
        $durations = $playlist->songs()->pluck('duration');

        return [
            'seconds' => (float) $durations->sum(),
            'unknown' => $durations->filter(fn ($duration): bool => $duration === null)->count(),
        ];
    }

    /** Saves the .m3u8 in the playlists folder and returns where it went. */
    public function export(Playlist $playlist, ?string $folder = null): string
    {
        return $this->exporter->save($playlist->name, $this->songs($playlist), $folder);
    }

    public function m3u8(Playlist $playlist): string
    {
        return $this->exporter->render($this->songs($playlist));
    }

    /** @return Collection<int, Song> */
    public function songs(Playlist $playlist): Collection
    {
        return $playlist->songs()->get();
    }
}
