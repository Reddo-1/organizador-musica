<?php

namespace App\Support;

use App\Models\Song;
use Illuminate\Support\Facades\File;

/**
 * Files derived from a song's audio, kept in storage/app/{folder}/{id}-{mtime}.{extension}. A new
 * version of the audio gets a new name, and the ones of the older versions are dropped.
 */
final class SongCache
{
    public function __construct(private readonly string $folder) {}

    /** The name the derived file of this version of the audio has, without the extension. */
    public function base(Song $song, string $source): string
    {
        return storage_path("app/{$this->folder}")."/{$song->id}-".filemtime($source);
    }

    /** Writes it whole or not at all, in place of whatever the song had before. */
    public function put(Song $song, string $target, string $contents): void
    {
        $directory = dirname($target);
        File::ensureDirectoryExists($directory);

        // This version's own files stay: another request may be writing the same one right now.
        $current = pathinfo($target, PATHINFO_FILENAME).'.';

        foreach (File::glob($directory."/{$song->id}-*") as $old) {
            if (! str_starts_with(basename($old), $current)) {
                File::delete($old);
            }
        }

        $temporary = $target.'.'.getmypid().'.part';
        File::put($temporary, $contents);
        File::move($temporary, $target);
    }
}
