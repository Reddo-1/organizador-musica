<?php

namespace App\Data;

use App\Enums\RekordboxColor;

/** What the rekordbox XML says about one track. */
final readonly class RekordboxTrack
{
    /** @param  list<RekordboxCue>  $cues */
    public function __construct(
        public string $path,
        public ?float $bpm,
        public ?string $musicalKey,
        public ?string $label,
        public ?string $comment,
        public ?string $addedOn,
        public ?RekordboxColor $color,
        public array $cues,
    ) {}
}
