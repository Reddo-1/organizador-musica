<?php

use App\Models\Playlist;
use App\Models\Song;
use App\Services\PlaylistGenerator;

/** A song with a path of its own, so the artist and title given are the ones in the path. */
function track(string $artist, string $title, array $attributes = []): Song
{
    return Song::factory()->create([
        'artist' => $artist,
        'title' => $title,
        'path' => "C:\\Música\\{$artist} - {$title}.mp3",
        ...$attributes,
    ]);
}

it('gives every matching song by artist and then title, ignoring case, and songs without artist last', function () {
    track('rova', 'Sombra');
    track('Kanine', 'Sundown');
    track('Kanine', 'amanecer');
    track('Phibes', 'Canción');
    Song::factory()->create(['artist' => null, 'title' => 'Sin artista', 'path' => 'C:\Música\Sin artista.mp3']);
    track('Kanine', 'Perdido', ['missing' => true]);

    $titles = app(PlaylistGenerator::class)->songs([])->pluck('title')->all();

    // The one whose file is missing is left out, as everywhere else, unless the filters ask for it.
    expect($titles)->toBe(['amanecer', 'Sundown', 'Canción', 'Sombra', 'Sin artista'])
        ->and(app(PlaylistGenerator::class)->songs(['include_missing' => true])->count())->toBe(6);
});

it('previews the first songs with the total and the length of all of them', function () {
    track('Kanine', 'Uno', ['duration' => 100, 'energy' => 1]);
    track('Kanine', 'Dos', ['duration' => 200.5, 'energy' => 5]);
    track('Rova', 'Tres', ['duration' => null, 'energy' => 3]);
    track('Rova', 'Cuatro', ['duration' => 50, 'energy' => 3]);

    $all = app(PlaylistGenerator::class)->preview([], 2);

    expect($all['songs']->pluck('title')->all())->toBe(['Dos', 'Uno'])
        ->and($all['total'])->toBe(4)
        ->and($all['seconds'])->toBe(350.5)
        ->and($all['unknown'])->toBe(1);

    $some = app(PlaylistGenerator::class)->preview(['energy' => [3, 3]], 10);

    expect($some['songs']->pluck('title')->all())->toBe(['Cuatro', 'Tres'])
        ->and($some['total'])->toBe(2)
        ->and($some['seconds'])->toBe(50.0)
        ->and($some['unknown'])->toBe(1);
});

it('previews an empty result', function () {
    expect(app(PlaylistGenerator::class)->preview([], 5))->toMatchArray(['total' => 0, 'seconds' => 0.0, 'unknown' => 0])
        ->and(app(PlaylistGenerator::class)->preview([], 5)['songs'])->toBeEmpty();
});

it('saves the playlist in the history, with its filters and its songs in order', function () {
    $second = track('Rova', 'Sombra', ['energy' => 4]);
    $first = track('Kanine', 'Sundown', ['energy' => 5]);
    track('Kanine', 'Flojo', ['energy' => 1]);

    $playlist = app(PlaylistGenerator::class)->generate('  Neurofunk   2step ', ['energy' => [4, 5]]);

    expect($playlist->name)->toBe('Neurofunk 2step')
        ->and($playlist->songs()->pluck('songs.id')->all())->toBe([$first->id, $second->id])
        ->and($playlist->songs()->pluck('playlist_song.position')->all())->toBe([1, 2])
        ->and($playlist->filters['energy'])->toBe([4, 5])
        ->and($playlist->filters['genres'])->toBe([]);
});

it('brings up to date the playlist of the same name instead of repeating it', function () {
    $this->travelTo('2026-12-02 10:00');
    $kept = track('Kanine', 'Sundown', ['energy' => 5]);
    $left = track('Rova', 'Sombra', ['energy' => 2]);
    $generator = app(PlaylistGenerator::class);

    $playlist = $generator->generate('Neurofunk', []);
    $this->travelTo('2026-12-02 11:30');
    $again = $generator->generate('NEUROFUNK', ['energy' => [5, 5]]);

    expect($again->is($playlist))->toBeTrue()
        ->and(Playlist::count())->toBe(1)
        // The name takes the spelling of the last save, as the file does.
        ->and($again->name)->toBe('NEUROFUNK')
        ->and($again->songs()->pluck('songs.id')->all())->toBe([$kept->id])
        ->and($again->filters['energy'])->toBe([5, 5])
        ->and($again->updated_at->format('H:i'))->toBe('11:30');

    // Saving the very same thing again still says when it was saved.
    $this->travelTo('2026-12-02 12:45');
    $generator->generate('NEUROFUNK', ['energy' => [5, 5]]);

    expect(Playlist::sole()->updated_at->format('H:i'))->toBe('12:45')
        ->and($left->playlists()->count())->toBe(0);
});

it('keeps apart names that differ in more than case', function () {
    track('Kanine', 'Sundown');
    $generator = app(PlaylistGenerator::class);

    $generator->generate('Canción', []);
    $generator->generate('Cancion', []);
    $generator->generate('Canción 2', []);

    // Windows tells "Canción.m3u8" from "Cancion.m3u8": so does the history.
    expect(Playlist::count())->toBe(3);
});

it('continues the positions after the first batch of songs', function () {
    $songs = collect(range(1, 1001))->map(fn (int $n) => track('Kanine', sprintf('Tema %04d', $n)));

    $playlist = app(PlaylistGenerator::class)->generate('Muchos', []);

    expect($playlist->songs()->count())->toBe(1001)
        ->and($playlist->songs()->pluck('playlist_song.position')->all())->toBe(range(1, 1001))
        ->and($playlist->songs()->get()->last()->id)->toBe($songs->last()->id);
});

it('saves an empty playlist when no song matches', function () {
    track('Kanine', 'Sundown');

    $playlist = app(PlaylistGenerator::class)->generate('Vacía', ['roles' => ['open']]);

    expect($playlist->songs()->count())->toBe(0);
});

it('refuses a playlist without a name', function () {
    app(PlaylistGenerator::class)->generate('   ', []);
})->throws(InvalidArgumentException::class, 'La playlist necesita un nombre.');

it('names a playlist after the day until it is given another name', function () {
    $this->travelTo('2026-12-02 21:00');

    expect(PlaylistGenerator::defaultName())->toBe('Playlist 2026-12-02');
});

it('does not give a playlist the default name of another one of the same day', function () {
    $this->travelTo('2026-12-02 21:00');
    $generator = app(PlaylistGenerator::class);

    $generator->generate(PlaylistGenerator::defaultName(), []);
    expect(PlaylistGenerator::defaultName())->toBe('Playlist 2026-12-02 (2)');

    $generator->generate(PlaylistGenerator::defaultName(), []);
    $generator->generate('PLAYLIST 2026-12-02', []);

    expect(Playlist::count())->toBe(2)
        ->and(PlaylistGenerator::defaultName())->toBe('Playlist 2026-12-02 (3)');
});
