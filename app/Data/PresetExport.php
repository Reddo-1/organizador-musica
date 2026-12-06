<?php

namespace App\Data;

/** What "Exportar todas" did (SPEC §5.7): the files it wrote, the presets it skipped and the ones that failed. */
final readonly class PresetExport
{
    /**
     * @param  string  $folder  Where the files went, as stored.
     * @param  list<array{preset: string, path: string, songs: int}>  $saved  Each preset and the file written for it.
     * @param  list<string>  $empty  Presets with no songs: no file is written for them.
     * @param  list<array{preset: string, message: string}>  $failed
     */
    public function __construct(
        public string $folder,
        public array $saved = [],
        public array $empty = [],
        public array $failed = [],
    ) {}
}
