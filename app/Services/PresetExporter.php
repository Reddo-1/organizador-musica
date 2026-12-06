<?php

namespace App\Services;

use App\Data\PresetExport;
use App\Models\FilterPreset;
use App\Support\NameKey;
use RuntimeException;

/**
 * "Exportar todas" (SPEC §5.7): one .m3u8 for each saved filter, named after it ("Neurofunk · 2step"),
 * so rekordbox gets the whole organisation of the library in one go.
 */
final class PresetExporter
{
    public function __construct(
        private readonly PlaylistGenerator $generator,
        private readonly M3u8Exporter $exporter,
        private readonly Settings $settings,
    ) {}

    /**
     * Writes into the playlists folder (the one from Ajustes, or $folder) a file per preset with
     * every song its filters leave now, replacing the file an earlier export left under the same
     * name. It never deletes anything: files of other names stay, and the history of Playlists is not touched.
     *
     * - A preset that leaves no songs gets no file: an empty playlist would only replace a good one.
     * - Names that end up as the same file (the characters Windows forbids are dropped, so "A/B" and
     *   "AB" clash, and Windows ignores case) do not overwrite each other: the later one gets " (2)".
     * - A file that cannot be written is reported and the rest are still exported.
     */
    public function exportAll(?string $folder = null): PresetExport
    {
        $folder ??= $this->settings->playlistsFolder();
        $saved = $empty = $failed = [];
        $written = [];

        foreach (FilterPreset::query()->orderBy('name')->get() as $preset) {
            $songs = $this->generator->songs($preset->filters ?? [])->get();

            if ($songs->isEmpty()) {
                $empty[] = $preset->name;

                continue;
            }

            try {
                $path = $this->exporter->save($this->freeName($preset->name, $written), $songs, $folder);
            } catch (RuntimeException $exception) {
                $failed[] = ['preset' => $preset->name, 'message' => $exception->getMessage()];

                continue;
            }

            $saved[] = ['preset' => $preset->name, 'path' => $path, 'songs' => $songs->count()];
        }

        return new PresetExport(rtrim($folder, '\\/'), $saved, $empty, $failed);
    }

    /**
     * The name to save the preset under so its file is not one already written in this export.
     *
     * @param  array<string, true>  $written  The files of this export, by lowercase name; this adds the new one.
     */
    private function freeName(string $name, array &$written): string
    {
        $candidate = $name;

        for ($n = 2; isset($written[NameKey::of(M3u8Exporter::fileName($candidate))]); $n++) {
            $candidate = "{$name} ({$n})";
        }

        $written[NameKey::of(M3u8Exporter::fileName($candidate))] = true;

        return $candidate;
    }
}
