<?php

namespace App\Services;

use App\Models\Playlist;
use App\Models\Song;
use App\Support\LocalPath;
use App\Support\NameKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The playlists the filters give (SPEC §5.7). There is no number of songs and no order to choose:
 * a playlist is every song the filters leave, by artist and then title, so what the page shows,
 * what "Guardar .m3u8" writes and what "Exportar todas" writes for a saved filter are the same.
 */
final class PlaylistGenerator
{
    public function __construct(private readonly SongFilter $filter) {}

    /**
     * The songs the filters leave, in playlist order: by artist, then title, ignoring case, and
     * songs without an artist last.
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<Song>
     */
    public function songs(array $filters): Builder
    {
        return $this->sorted($this->filter->apply($filters));
    }

    /**
     * What the results of the page show: the first $limit songs, and how many there are in all with
     * their length, counted in a single query.
     *
     * @param  array<string, mixed>  $filters
     * @return array{songs: Collection<int, Song>, total: int, seconds: float, unknown: int}
     */
    public function preview(array $filters, int $limit): array
    {
        $matching = $this->filter->apply($filters);

        $totals = (clone $matching)->toBase()
            ->selectRaw('count(*) as total, coalesce(sum(duration), 0) as seconds, count(*) filter (where duration is null) as unknown')
            ->first();

        return [
            'songs' => $this->sorted($matching)->limit($limit)->get(),
            'total' => (int) $totals->total,
            'seconds' => (float) $totals->seconds,
            'unknown' => (int) $totals->unknown,
        ];
    }

    /**
     * Saves the songs the filters leave in the history of playlists under that name. A playlist
     * with the same name, ignoring case, is brought up to date instead of repeated, as the .m3u8
     * of that name is: saving "Neurofunk" twice leaves one entry and one file.
     *
     * @param  array<string, mixed>  $filters
     */
    public function generate(string $name, array $filters): Playlist
    {
        $name = LocalPath::nfc(NameKey::clean($name));

        if ($name === '') {
            throw new InvalidArgumentException('La playlist necesita un nombre.');
        }

        $ids = $this->songs($filters)->pluck('id')->values();

        return DB::transaction(function () use ($name, $filters, $ids): Playlist {
            $playlist = Playlist::query()->whereRaw('lower(name) = lower(?)', [$name])->first() ?? new Playlist;
            $playlist->fill(['name' => $name, 'filters' => SongFilter::normalize($filters)])->save();
            // The same filters on the same songs would leave updated_at as it was: the history shows when it was saved.
            $playlist->touch();

            $playlist->songs()->detach();

            // In chunks, to stay under the parameter limit of one INSERT; the keys keep the position of each song.
            foreach ($ids->chunk(1000) as $chunk) {
                $playlist->songs()->attach($chunk->mapWithKeys(fn (int $id, int $index): array => [$id => ['position' => $index + 1]])->all());
            }

            return $playlist->refresh();
        });
    }

    /**
     * "Playlist 2026-12-02": the name a playlist has until it is given another. A name that is typed
     * brings the playlist of that name up to date, but one nobody chose must not replace the
     * playlist of the same day, so a taken one becomes "Playlist 2026-12-02 (2)", and so on.
     */
    public static function defaultName(): string
    {
        $base = 'Playlist '.now()->format('Y-m-d');
        $name = $base;

        for ($copy = 2; Playlist::query()->whereRaw('lower(name) = lower(?)', [$name])->exists(); $copy++) {
            $name = "{$base} ({$copy})";
        }

        return $name;
    }

    /**
     * @param  Builder<Song>  $query
     * @return Builder<Song>
     */
    private function sorted(Builder $query): Builder
    {
        return $query->orderByRaw('lower(artist) asc nulls last')->orderByRaw('lower(title) asc')->orderBy('id');
    }
}
