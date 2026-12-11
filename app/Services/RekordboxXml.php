<?php

namespace App\Services;

use App\Data\RekordboxCue;
use App\Data\RekordboxTrack;
use App\Enums\RekordboxColor;
use App\Support\Camelot;
use App\Support\LocalPath;
use DateTimeImmutable;
use Generator;
use RuntimeException;
use SimpleXMLElement;
use XMLReader;

/**
 * Reads a collection exported by rekordbox ("Export Collection in xml format"). Read-only, and one
 * track at a time, so a collection of thousands of tracks is not loaded whole.
 */
final class RekordboxXml
{
    /** The Type of a POSITION_MARK. */
    private const TYPES = [0 => 'cue', 1 => 'fade_in', 2 => 'fade_out', 3 => 'load', 4 => 'loop'];

    /**
     * @param  string  $file  A path as the user writes it.
     * @return Generator<int, RekordboxTrack>
     */
    public function tracks(string $file): Generator
    {
        $local = LocalPath::toLocal(trim($file));

        if (! is_file($local) || ! is_readable($local)) {
            throw new RuntimeException("No se encuentra el XML: {$file}.");
        }

        $previous = libxml_use_internal_errors(true);
        libxml_clear_errors();
        $reader = new XMLReader;

        try {
            if (! $reader->open($local, null, LIBXML_NONET)) {
                throw new RuntimeException("No se puede abrir {$file}.");
            }

            $root = false;
            $collection = false;

            while ($reader->read()) {
                if ($reader->nodeType !== XMLReader::ELEMENT) {
                    continue;
                }

                if ($reader->depth === 0) {
                    $root = $reader->name === 'DJ_PLAYLISTS';

                    if (! $root) {
                        break;
                    }
                }

                if ($reader->depth !== 1 || $reader->name !== 'COLLECTION') {
                    continue;
                }

                $collection = true;

                // The tracks of the playlists further down are only references: stop at the end of COLLECTION.
                if ($reader->isEmptyElement) {
                    break;
                }

                while ($reader->read() && $reader->depth > 1) {
                    if ($reader->nodeType === XMLReader::ELEMENT && $reader->depth === 2 && $reader->name === 'TRACK') {
                        $node = simplexml_load_string($reader->readOuterXml());
                        $track = $node === false ? null : $this->track($node);

                        if ($track !== null) {
                            yield $track;
                        }
                    }
                }

                break;
            }

            if (libxml_get_errors() !== []) {
                throw new RuntimeException("{$file} está mal formado: no se puede leer como XML.");
            }

            if (! $root || ! $collection) {
                throw new RuntimeException("{$file} no es una colección exportada de rekordbox.");
            }
        } finally {
            $reader->close();
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    private function track(SimpleXMLElement $node): ?RekordboxTrack
    {
        $path = self::path((string) $node['Location']);

        if ($path === null) {
            return null;
        }

        $bpm = is_numeric((string) $node['AverageBpm']) ? round((float) $node['AverageBpm'], 2) : null;

        $cues = [];

        foreach ($node->POSITION_MARK as $mark) {
            $cue = $this->cue($mark);

            if ($cue !== null) {
                $cues[] = $cue;
            }
        }

        usort($cues, fn (RekordboxCue $a, RekordboxCue $b): int => [$a->start, $a->hotCue ?? 99] <=> [$b->start, $b->hotCue ?? 99]);

        return new RekordboxTrack(
            path: $path,
            bpm: $bpm !== null && $bpm >= 50 && $bpm <= 250 ? $bpm : null,
            // The key field of the song card takes 20 characters: more would block saving the song.
            musicalKey: self::text(Camelot::from((string) $node['Tonality']), 20),
            label: self::text((string) $node['Label']),
            comment: self::text((string) $node['Comments'], 5000),
            addedOn: self::date((string) $node['DateAdded']),
            color: RekordboxColor::fromXml((string) $node['Colour']),
            cues: $cues,
        );
    }

    private function cue(SimpleXMLElement $mark): ?RekordboxCue
    {
        if (! is_numeric((string) $mark['Start']) || (float) $mark['Start'] < 0) {
            return null;
        }

        $type = self::TYPES[(int) $mark['Type']] ?? 'cue';
        $number = is_numeric((string) $mark['Num']) ? (int) $mark['Num'] : -1;
        $start = round((float) $mark['Start'], 3);
        $end = is_numeric((string) $mark['End']) ? round((float) $mark['End'], 3) : null;
        $rgb = [(string) $mark['Red'], (string) $mark['Green'], (string) $mark['Blue']];

        return new RekordboxCue(
            hotCue: $number >= 0 && $number <= 7 ? $number : null,
            type: $type,
            name: self::text((string) $mark['Name'], 100),
            start: $start,
            end: $type === 'loop' && $end !== null && $end > $start ? $end : null,
            color: count(array_filter($rgb, 'is_numeric')) === 3
                ? sprintf('#%02X%02X%02X', ...array_map(fn (string $value): int => max(0, min(255, (int) $value)), $rgb))
                : null,
        );
    }

    /**
     * "file://localhost/C:/Music/Un%20tema.mp3" → "C:\Music\Un tema.mp3". A path of a Mac or Linux
     * stays as it is.
     */
    public static function path(string $location): ?string
    {
        if (! preg_match('#^file://(?:localhost)?(/.*)$#is', trim($location), $match)) {
            return null;
        }

        $path = LocalPath::nfc(rawurldecode($match[1]));

        if (preg_match('#^/([A-Za-z]:/.*)$#s', $path, $drive)) {
            return str_replace('/', '\\', ucfirst($drive[1]));
        }

        // A network share: file://localhost//server/share/…
        if (str_starts_with($path, '//')) {
            return str_replace('/', '\\', $path);
        }

        return $path;
    }

    private static function text(?string $value, int $limit = 255): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : mb_substr($value, 0, $limit);
    }

    private static function date(string $value): ?string
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', trim($value));

        return $date && $date->format('Y-m-d') === trim($value) && $date->format('Y') >= 1950 ? $date->format('Y-m-d') : null;
    }
}
