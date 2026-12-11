<?php

namespace App\Data;

/** The summary of an import of rekordbox's XML. Paths are as stored. */
final readonly class RekordboxImportResult
{
    /** @param  list<string>  $unmatchedExamples */
    public function __construct(
        public string $file,
        public int $tracks,
        public int $matched,
        public int $bpmReplaced,
        public int $keyReplaced,
        public int $bpmKept,
        public int $keyKept,
        public int $cues,
        public int $unmatched,
        public array $unmatchedExamples = [],
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return get_object_vars($this);
    }

    /** @param  array<string, mixed>  $data */
    public static function fromArray(array $data): self
    {
        return new self(...$data);
    }
}
