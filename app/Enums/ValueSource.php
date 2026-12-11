<?php

namespace App\Enums;

/** Where a song's BPM or key comes from: rekordbox replaces the tags', never a correction by hand. */
enum ValueSource: string
{
    case Tags = 'tags';
    case Rekordbox = 'rekordbox';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Tags => 'etiquetas',
            self::Rekordbox => 'rekordbox',
            self::Manual => 'a mano',
        };
    }
}
