<?php

namespace App\Services;

use App\Exceptions\AudioNotPlayable;
use App\Models\Song;
use App\Support\SongCache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

/**
 * The heights of a song's waveform (SPEC §8, phase 11): ffmpeg decodes the file, AIFF included, and
 * the loudest sample of each slice is kept. Computed the first time and then read from
 * storage/app/peaks/{id}-{mtime}.json. The original file is only read.
 */
final class WaveformPeaks
{
    public const BUCKETS = 1000;

    private const SAMPLE_RATE = 8000;

    public function __construct(private readonly AudioPreview $preview) {}

    /**
     * Each peak goes from 0 (silence) to 255 (full scale).
     *
     * @return array{duration: float, peaks: list<int>}
     */
    public function peaks(Song $song): array
    {
        $source = $song->localPath();

        if (! is_file($source)) {
            throw AudioNotPlayable::missing($song);
        }

        $cache = new SongCache('peaks');
        $target = $cache->base($song, $source).'.json';

        if (is_file($target)) {
            $stored = json_decode(File::get($target), true);

            if (isset($stored['duration'], $stored['peaks'])) {
                return $stored;
            }
        }

        if (! $this->preview->hasFfmpeg()) {
            throw AudioNotPlayable::needsFfmpeg($song);
        }

        $data = $this->measure($song, $source);
        $cache->put($song, $target, json_encode($data));

        return $data;
    }

    /** @return array{duration: float, peaks: list<int>} */
    private function measure(Song $song, string $source): array
    {
        // The raw samples go to a file, not to memory: a one-hour mix is tens of megabytes.
        $samplesFile = tempnam(sys_get_temp_dir(), 'peaks');

        @set_time_limit(0);

        try {
            $result = Process::timeout(600)->run([
                config('music.ffmpeg'), '-nostdin', '-hide_banner', '-loglevel', 'error', '-y',
                '-i', $source, '-vn', '-ac', '1', '-ar', (string) self::SAMPLE_RATE,
                '-codec:a', 'pcm_s16le', '-f', 's16le', $samplesFile,
            ]);

            clearstatcache(true, $samplesFile);
            $samples = intdiv((int) filesize($samplesFile), 2);

            if (! $result->successful() || $samples === 0) {
                throw AudioNotPlayable::peaksFailed($song, trim($result->errorOutput()));
            }

            return [
                'duration' => round($samples / self::SAMPLE_RATE, 3),
                'peaks' => $this->loudest($samplesFile, $samples),
            ];
        } finally {
            File::delete($samplesFile);
        }
    }

    /** @return list<int> */
    private function loudest(string $samplesFile, int $samples): array
    {
        $buckets = min(self::BUCKETS, $samples);
        $stream = fopen($samplesFile, 'rb');
        $peaks = [];

        for ($i = 0; $i < $buckets; $i++) {
            $length = intdiv(($i + 1) * $samples, $buckets) - intdiv($i * $samples, $buckets);
            $slice = unpack('s*', fread($stream, $length * 2));
            $peak = max(max($slice), -min($slice));
            $peaks[] = (int) round($peak / 32768 * 255);
        }

        fclose($stream);

        return $peaks;
    }
}
