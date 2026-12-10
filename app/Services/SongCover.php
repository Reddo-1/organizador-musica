<?php

namespace App\Services;

use App\Models\Song;
use App\Support\SongCache;
use getID3;
use getid3_lib;

/**
 * The cover art embedded in a song's tags, copied once to storage/app/covers/{id}-{mtime}.{jpg|…}.
 * A song without one leaves an empty ".none" file, so its tags are not read again. The audio file
 * is only read.
 */
final class SongCover
{
    /** Image types the browser shows, by the extension they are stored with. */
    private const TYPES = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif'];

    /** @return array{path: string, mime: string}|null */
    public function find(Song $song): ?array
    {
        $source = $song->localPath();

        if (! is_file($source)) {
            return null;
        }

        $cache = new SongCache('covers');
        $base = $cache->base($song, $source);

        foreach (self::TYPES as $extension => $mime) {
            if (is_file("{$base}.{$extension}")) {
                return ['path' => "{$base}.{$extension}", 'mime' => $mime];
            }
        }

        if (is_file("{$base}.none")) {
            return null;
        }

        $picture = $this->read($source);

        if ($picture === null) {
            $cache->put($song, "{$base}.none", '');

            return null;
        }

        $path = "{$base}.".array_search($picture['mime'], self::TYPES, true);
        $cache->put($song, $path, $picture['data']);

        return ['path' => $path, 'mime' => $picture['mime']];
    }

    /** @return array{data: string, mime: string}|null */
    private function read(string $source): ?array
    {
        $getId3 = new getID3;
        $getId3->setOption(['encoding' => 'UTF-8', 'option_md5_data' => false]);

        $info = $getId3->analyze($source);
        getid3_lib::CopyTagsToComments($info);

        foreach ($info['comments']['picture'] ?? [] as $picture) {
            $data = $picture['data'] ?? '';
            // What the bytes are, whatever the tag says they are.
            $mime = $data === '' ? null : (@getimagesizefromstring($data)['mime'] ?? null);

            if (in_array($mime, self::TYPES, true)) {
                return ['data' => $data, 'mime' => $mime];
            }
        }

        return null;
    }
}
