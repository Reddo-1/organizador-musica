<?php

namespace App\Data;

/** One POSITION_MARK of a rekordbox track. */
final readonly class RekordboxCue
{
    public function __construct(
        public ?int $hotCue,
        public string $type,
        public ?string $name,
        public float $start,
        public ?float $end,
        public ?string $color,
    ) {}
}
