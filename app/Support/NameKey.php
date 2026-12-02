<?php

namespace App\Support;

/**
 * The names of genres, tags and presets are unique ignoring case and accents (SPEC §4):
 * "Halftime" and "halftime" are the same tag. PostgreSQL does that comparing, through the
 * und_ci_ai collation of their columns; here the name is only cleaned to be saved. The key is
 * for what is not a column of those: file names and settings keys, compared in PHP.
 */
final class NameKey
{
    public static function of(string $name): string
    {
        return mb_strtolower(LocalPath::nfc(self::clean($name)));
    }

    /** Trims and collapses inner whitespace, the form a name is saved in. */
    public static function clean(string $name): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $name));
    }
}
