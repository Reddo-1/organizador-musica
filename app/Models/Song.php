<?php

namespace App\Models;

use App\Enums\RekordboxColor;
use App\Enums\SetRole;
use App\Enums\ValueSource;
use App\Support\LocalPath;
use Database\Factories\SongFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A track in the library. `path` is the file as Windows names it; the file itself is only ever
 * read (SPEC §1).
 */
#[Fillable([
    'path', 'title', 'artist', 'genre_id', 'song_year', 'discovered_year', 'energy', 'set_role',
    'bpm', 'musical_key', 'duration', 'notes', 'missing', 'bpm_source', 'key_source', 'label', 'color',
    'rekordbox_comment', 'rekordbox_added_on',
])]
class Song extends Model
{
    /** @use HasFactory<SongFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'song_year' => 'integer',
            'discovered_year' => 'integer',
            'energy' => 'integer',
            'set_role' => SetRole::class,
            'bpm' => 'float',
            'duration' => 'float',
            'missing' => 'boolean',
            'bpm_source' => ValueSource::class,
            'key_source' => ValueSource::class,
            'color' => RekordboxColor::class,
            'rekordbox_added_on' => 'date:Y-m-d',
        ];
    }

    protected static function booted(): void
    {
        // path_key always follows path (SPEC §4).
        static::saving(function (Song $song): void {
            $song->path_key = LocalPath::key($song->path);
        });
    }

    /** @return BelongsTo<Genre, $this> */
    public function genre(): BelongsTo
    {
        return $this->belongsTo(Genre::class);
    }

    /** @return BelongsToMany<Tag, $this> */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    /** @return BelongsToMany<Playlist, $this> */
    public function playlists(): BelongsToMany
    {
        return $this->belongsToMany(Playlist::class)->withPivot('position');
    }

    /** @return HasMany<Cue, $this> */
    public function cues(): HasMany
    {
        return $this->hasMany(Cue::class)->orderBy('start')->orderBy('hot_cue');
    }

    /** @return Collection<int, Tag> */
    public function tagsIn(string $category): Collection
    {
        return $this->tags
            ->where('category', $category)
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }

    public function fileName(): string
    {
        return LocalPath::fileName($this->path);
    }

    public function extension(): string
    {
        return LocalPath::extension($this->path);
    }

    /** Where PHP can open the file on this machine. */
    public function localPath(): string
    {
        return LocalPath::toLocal($this->path);
    }

    /** "Artist - Title", as the .m3u8 and rekordbox show it. */
    public function displayName(): string
    {
        return filled($this->artist) ? "{$this->artist} - {$this->title}" : (string) $this->title;
    }

    #[Scope]
    protected function present(Builder $query): void
    {
        $query->where('missing', false);
    }

    #[Scope]
    protected function missing(Builder $query): void
    {
        $query->where('missing', true);
    }

    /**
     * Songs where every word of the text is in one of the columns, ignoring case and accents:
     * "cancion" finds "Canción" (unaccent is a PostgreSQL extension, SPEC §8). A phrase between
     * quotes is one word, as in Filament's own search.
     *
     * @param  list<string>  $columns
     */
    #[Scope]
    protected function matchingText(Builder $query, string $text, array $columns = ['artist', 'title', 'musical_key', 'label', 'path']): void
    {
        $words = array_filter(str_getcsv((string) preg_replace('/\s+/u', ' ', $text), separator: ' ', escape: '\\'), filled(...));
        $grammar = $query->getQuery()->getGrammar();

        foreach ($words as $word) {
            $like = '%'.addcslashes($word, '\\%_').'%';

            $query->where(function (Builder $query) use ($columns, $grammar, $like): void {
                foreach ($columns as $column) {
                    $query->orWhereRaw('unaccent('.$grammar->wrap($column).') ilike unaccent(?)', [$like]);
                }
            });
        }
    }
}
