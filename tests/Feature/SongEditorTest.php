<?php

use App\Enums\SetRole;
use App\Enums\ValueSource;
use App\Models\Genre;
use App\Models\Song;
use App\Models\Tag;
use App\Services\SongEditor;

beforeEach(fn () => $this->editor = app(SongEditor::class));

it('gives the form state of a song, tags by category', function () {
    $song = Song::factory()->classified(4, SetRole::Weight)->create();
    $song->tags()->attach([
        Tag::findOrCreateNamed('subgenre', 'Neurofunk')->id,
        Tag::findOrCreateNamed('percussion', 'Rolling')->id,
    ]);

    $data = $this->editor->formData($song);

    expect($data['energy'])->toBe(4)
        ->and($data['set_role'])->toBe('weight')
        ->and($data['tags'])->toBe(['subgenre' => ['Neurofunk'], 'percussion' => ['Rolling']]);
});

it('saves the card, creating new tags by name and ignoring their case', function () {
    $song = Song::factory()->create();
    $existing = Tag::findOrCreateNamed('subgenre', 'Halftime');

    $this->editor->save($song, [
        'title' => 'Sombra', 'artist' => ' Kanine ', 'energy' => '5', 'set_role' => 'open',
        'bpm' => 174.5, 'musical_key' => '8A', 'notes' => '',
        'tags' => ['subgenre' => ['halftime', 'Deep'], 'percussion' => []],
    ]);

    $song->refresh();

    expect($song->artist)->toBe('Kanine')
        ->and($song->energy)->toBe(5)
        ->and($song->set_role)->toBe(SetRole::Open)
        ->and($song->notes)->toBeNull()
        ->and($song->tagsIn('subgenre')->pluck('name')->all())->toBe(['Deep', 'Halftime'])
        ->and($song->tags->pluck('id'))->toContain($existing->id)
        ->and(Tag::query()->where('category', 'subgenre')->count())->toBe(2);
});

it('clears energy and role with the "–" option', function () {
    $song = Song::factory()->classified(3, SetRole::Body)->create();

    $this->editor->save($song, ['energy' => 0, 'set_role' => '']);

    expect($song->fresh()->energy)->toBeNull()
        ->and($song->fresh()->set_role)->toBeNull();
});

it('marks a BPM or key as corrected by hand only when it changes', function () {
    $song = Song::factory()->create(['bpm' => 174, 'musical_key' => '8A', 'bpm_source' => 'rekordbox', 'key_source' => 'tags']);

    // The form hands the same values back, the BPM as a float and the key with spaces.
    $this->editor->save($song, ['bpm' => 174.0, 'musical_key' => ' 8A ', 'notes' => 'x']);

    expect($song->fresh()->bpm_source)->toBe(ValueSource::Rekordbox)
        ->and($song->fresh()->key_source)->toBe(ValueSource::Tags);

    $this->editor->save($song, ['bpm' => '87.004', 'musical_key' => '9A']);

    expect($song->fresh()->bpm)->toBe(87.0)
        ->and($song->fresh()->bpm_source)->toBe(ValueSource::Manual)
        ->and($song->fresh()->key_source)->toBe(ValueSource::Manual);
});

it('frees the field again when the BPM or key is emptied', function () {
    $song = Song::factory()->create(['bpm_source' => 'manual', 'key_source' => 'manual']);

    $this->editor->save($song, ['bpm' => null, 'musical_key' => '']);

    expect($song->fresh()->only(['bpm', 'musical_key', 'bpm_source', 'key_source']))
        ->toBe(['bpm' => null, 'musical_key' => null, 'bpm_source' => null, 'key_source' => null]);
});

it('refuses an energy out of 1-5', function () {
    $this->editor->setEnergy(Song::factory()->create()->id, 7);
})->throws(InvalidArgumentException::class);

it('changes energy, role and genre of many songs at once', function () {
    $songs = Song::factory()->count(3)->create();
    $genre = Genre::findOrCreateNamed('Techstep');

    $this->editor->setEnergy($songs->modelKeys(), 2);
    $this->editor->setRole($songs->modelKeys(), SetRole::Breather);
    $this->editor->setGenre($songs->modelKeys(), $genre->id);

    expect(Song::query()->where('energy', 2)->where('set_role', 'breather')->where('genre_id', $genre->id)->count())->toBe(3);
});

it('adds a tag to ten songs at once and removes it again', function () {
    $songs = Song::factory()->count(10)->create();

    expect($this->editor->addTags($songs->modelKeys(), 'percussion', ['Rolling', ' rolling ']))->toBe(10);

    $tag = Tag::query()->where('category', 'percussion')->sole();

    expect($tag->name)->toBe('Rolling')
        ->and($tag->songs()->count())->toBe(10);

    $this->editor->removeTags($songs->take(4)->modelKeys(), [$tag->id]);

    expect($tag->songs()->count())->toBe(6);
});

it('takes songs out of the app without touching their files', function () {
    $path = putTrack(temporaryFolder(), 'Kanine - Sombra.mp3');
    $song = Song::factory()->create(['path' => $path]);

    $this->editor->remove([$song->id]);

    expect(Song::count())->toBe(0)->and(file_exists($path))->toBeTrue();
});

it('does not undo an import that happened with the card already open', function () {
    $song = Song::factory()->create(['bpm' => 172, 'bpm_source' => 'tags', 'musical_key' => '8A', 'key_source' => 'tags', 'discovered_year' => null]);
    $shown = $this->editor->formData($song);

    // rekordbox is imported while the card is on screen.
    Song::query()->whereKey($song->id)->update([
        'bpm' => 174, 'bpm_source' => 'rekordbox', 'musical_key' => '6A', 'key_source' => 'rekordbox', 'discovered_year' => 2021,
    ]);

    // Only the energy was typed; the rest goes back as the card showed it, as the form sends it.
    $saved = $this->editor->save($song->refresh(), [...$shown, 'bpm' => '172', 'energy' => 4], $shown);

    expect($saved->energy)->toBe(4)
        ->and($saved->bpm)->toBe(174.0)
        ->and($saved->bpm_source)->toBe(ValueSource::Rekordbox)
        ->and($saved->musical_key)->toBe('6A')
        ->and($saved->discovered_year)->toBe(2021);

    // What is typed over the old figure is still a correction by hand.
    $saved = $this->editor->save($saved, [...$shown, 'bpm' => 173], $shown);

    expect($saved->bpm)->toBe(173.0)->and($saved->bpm_source)->toBe(ValueSource::Manual);
});
