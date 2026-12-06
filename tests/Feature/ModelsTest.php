<?php

use App\Models\Genre;
use App\Models\Playlist;
use App\Models\Song;
use App\Models\Tag;
use Illuminate\Database\QueryException;

it('keeps path_key in step with path', function () {
    $song = Song::factory()->create(['path' => 'C:/Users/Ricardo/MÚSICA/Ñandú.MP3']);

    expect($song->path_key)->toBe('c:\users\ricardo\música\ñandú.mp3');

    $song->update(['path' => 'D:\Otra\Ñandú.aiff']);

    expect($song->fresh()->path_key)->toBe('d:\otra\ñandú.aiff');
});

it('treats tag and genre names as unique ignoring case and accents', function () {
    $tag = Tag::findOrCreateNamed('subgenre', 'Neurofunk');
    $genre = Genre::findOrCreateNamed('Drum and Bass');

    expect(Tag::findOrCreateNamed('subgenre', ' neurofunk ')->is($tag))->toBeTrue()
        ->and(Tag::findOrCreateNamed('percussion', 'Neurofunk')->is($tag))->toBeFalse()
        ->and(Genre::findOrCreateNamed('DRUM AND BASS')->is($genre))->toBeTrue()
        ->and(Tag::findOrCreateNamed('subgenre', 'Canción')->is(Tag::findOrCreateNamed('subgenre', 'CANCION')))->toBeTrue()
        ->and(Genre::findOrCreateNamed('Música')->is(Genre::findOrCreateNamed('musica')))->toBeTrue()
        ->and(Tag::findOrCreateNamed('subgenre', 'Ñu')->is(Tag::findOrCreateNamed('subgenre', 'ñu')))->toBeTrue()
        // The same name typed with a combining accent (a Mac, a tag editor) is the same name.
        ->and(Tag::findOrCreateNamed('subgenre', "Canci\u{6F}\u{301}n")->is(Tag::findOrCreateNamed('subgenre', 'Canción')))->toBeTrue();
});

it('rejects a duplicate name in the database too', function () {
    Tag::create(['category' => 'subgenre', 'name' => 'Halftime']);
    Tag::create(['category' => 'subgenre', 'name' => 'halftime']);
})->throws(QueryException::class);

it('rejects a name that only differs in accents in the database', function () {
    Genre::create(['name' => 'Música']);
    Genre::create(['name' => 'MUSICA']);
})->throws(QueryException::class);

it('finds text in songs word by word, ignoring accents and capitals', function () {
    $song = Song::factory()->create(['artist' => 'Ñandú', 'title' => 'Canción de cuna', 'musical_key' => '8A', 'path' => 'C:\DNB\01.mp3']);
    Song::factory()->create(['artist' => 'Phibes', 'title' => 'Ruido', 'musical_key' => '1B', 'path' => 'C:\DNB\02.mp3']);
    $found = fn (string $text): array => Song::query()->matchingText($text)->pluck('id')->all();

    expect($found('cancion'))->toBe([$song->id])
        ->and($found('CANCIÓN'))->toBe([$song->id])
        // Each word can be in a different column.
        ->and($found('nandu cuna'))->toBe([$song->id])
        ->and($found('8a'))->toBe([$song->id])
        ->and($found('"de cuna"'))->toBe([$song->id])
        ->and($found('"cuna de"'))->toBe([])
        // Every word has to match.
        ->and($found('cancion ruido'))->toBe([])
        ->and($found('   '))->toHaveCount(2);
});

it('searches % and _ as the characters they are', function () {
    $literal = Song::factory()->create(['title' => '100% dub_plate', 'path' => 'C:\DNB\01.mp3']);
    Song::factory()->create(['title' => '1000 dubXplate', 'path' => 'C:\DNB\02.mp3']);
    $found = fn (string $text): array => Song::query()->matchingText($text)->pluck('id')->all();

    expect($found('100%'))->toBe([$literal->id])
        ->and($found('dub_plate'))->toBe([$literal->id]);
});

it('cleans up relations when a song or a genre goes', function () {
    $genre = Genre::factory()->create();
    $song = Song::factory()->for($genre)->create();
    $other = Song::factory()->for($genre)->create();
    $song->tags()->attach(Tag::factory()->create());
    $playlist = Playlist::factory()->create();
    $playlist->songs()->attach([$song->id => ['position' => 1], $other->id => ['position' => 2]]);

    $song->delete();
    $genre->delete();

    expect(DB::table('song_tag')->count())->toBe(0)
        ->and($playlist->songs()->pluck('songs.id')->all())->toBe([$other->id])
        ->and($other->fresh()->genre_id)->toBeNull();
});

it('lists a playlist in its order', function () {
    $playlist = Playlist::factory()->create();
    [$a, $b, $c] = Song::factory()->count(3)->create();
    $playlist->songs()->attach([$a->id => ['position' => 3], $b->id => ['position' => 1], $c->id => ['position' => 2]]);

    expect($playlist->songs->pluck('id')->all())->toBe([$b->id, $c->id, $a->id]);
});

it('names a song as the m3u8 does', function () {
    expect(Song::factory()->make(['artist' => 'Phibes', 'title' => 'Ruido'])->displayName())->toBe('Phibes - Ruido')
        ->and(Song::factory()->make(['artist' => null, 'title' => 'Ruido'])->displayName())->toBe('Ruido');
});
