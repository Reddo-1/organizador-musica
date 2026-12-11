<?php

namespace App\Support;

/** Turns the keys rekordbox writes ("Am", "F#m", "Db") into Camelot notation ("8A", "11A", "3B"). */
final class Camelot
{
    /** Semitone above C of each note name. */
    private const NOTES = ['c' => 0, 'd' => 2, 'e' => 4, 'f' => 5, 'g' => 7, 'a' => 9, 'b' => 11];

    /** Camelot number of the major key on each semitone; its relative minor shares it. */
    private const MAJOR = [8, 3, 10, 5, 12, 7, 2, 9, 4, 11, 6, 1];

    /** The Camelot key, the value itself when it is not one this knows, or null when empty. */
    public static function from(?string $key): ?string
    {
        $key = trim((string) $key);

        if ($key === '') {
            return null;
        }

        if (preg_match('/^0?(1[0-2]|[1-9])\s?([AB])$/i', $key, $match)) {
            return $match[1].strtoupper($match[2]);
        }

        if (! preg_match('/^([A-G])\s?(#|♯|b|♭)?\s?(m|min|minor|maj|major)?$/iu', $key, $match)) {
            return $key;
        }

        $semitone = self::NOTES[strtolower($match[1])] + match ($match[2] ?? '') {
            '#', '♯' => 1,
            'b', 'B', '♭' => -1,
            default => 0,
        };

        // "M" alone would be major in some notations: only a lower case "m" or "min" is minor.
        $suffix = $match[3] ?? '';
        $minor = $suffix === 'm' || str_starts_with(strtolower($suffix), 'min');

        // The relative major of a minor key is three semitones up.
        $number = self::MAJOR[($semitone + ($minor ? 3 : 0) + 12) % 12];

        return $number.($minor ? 'A' : 'B');
    }
}
