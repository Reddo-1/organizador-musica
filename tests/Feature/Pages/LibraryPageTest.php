<?php

use App\Enums\SetRole;
use App\Filament\Resources\Songs\Pages\EditSong;
use App\Filament\Resources\Songs\Pages\ListSongs;
use App\Filament\Resources\Songs\SongResource;
use App\Models\Song;
use App\Models\Tag;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

it('lists the library with its figures', function () {
    $songs = Song::factory()->count(3)->classified()->create();
    Song::factory()->missing()->create();
    $songs->first()->tags()->attach(Tag::findOrCreateNamed('percussion', 'Rolling'));

    Livewire::test(ListSongs::class)
        ->assertCanSeeTableRecords($songs)
        ->assertSeeInOrder(['4 temas', '3', 'con energía', '1', 'por clasificar', '1', 'no encontrado']);
});

it('edits energy and role right in the table', function () {
    $song = Song::factory()->create();

    Livewire::test(ListSongs::class)
        ->call('setEnergy', $song->id, 4)
        ->call('setRole', $song->id, 'weight');

    expect($song->fresh()->energy)->toBe(4)->and($song->fresh()->set_role)->toBe(SetRole::Weight);

    Livewire::test(ListSongs::class)->call('setEnergy', $song->id, null)->call('setRole', $song->id, '');

    expect($song->fresh()->energy)->toBeNull()->and($song->fresh()->set_role)->toBeNull();
});

it('ignores values out of range sent from the browser', function () {
    $song = Song::factory()->classified(2, SetRole::Body)->create();

    Livewire::test(ListSongs::class)->call('setEnergy', $song->id, 9)->call('setRole', $song->id, 'boss');

    expect($song->fresh()->energy)->toBe(2)->and($song->fresh()->set_role)->toBe(SetRole::Body);
});

it('adds a tag to ten songs at once from the bulk actions', function () {
    $songs = Song::factory()->count(10)->create();

    Livewire::test(ListSongs::class)
        ->selectTableRecords($songs->modelKeys())
        ->callAction(TestAction::make('addTags')->table()->bulk(), data: ['category' => 'percussion', 'names' => ['Rolling']])
        ->assertNotified('10 temas con etiquetas añadidas');

    expect(Tag::query()->where('name', 'Rolling')->sole()->songs()->count())->toBe(10);
});

it('sets energy for the selected songs', function () {
    $songs = Song::factory()->count(3)->create();

    Livewire::test(ListSongs::class)
        ->selectTableRecords($songs->modelKeys())
        ->callAction(TestAction::make('setEnergy')->table()->bulk(), data: ['energy' => 5]);

    expect(Song::query()->where('energy', 5)->count())->toBe(3);
});

it('filters by energy, including songs without it', function () {
    $low = Song::factory()->classified(1)->create();
    $high = Song::factory()->classified(5)->create();
    $none = Song::factory()->create();

    Livewire::test(ListSongs::class)
        ->filterTable('energy', ['5', 'none'])
        ->assertCanSeeTableRecords([$high, $none])
        ->assertCanNotSeeTableRecords([$low]);
});

it('saves the full card with the same form as Clasificar', function () {
    $song = Song::factory()->create();

    Livewire::test(EditSong::class, ['record' => $song->getRouteKey()])
        ->fillForm(['title' => 'Bajo Cero', 'energy' => 3, 'set_role' => 'breather', 'tags' => ['subgenre' => ['Deep'], 'percussion' => ['Stepper']]])
        ->call('save')
        ->assertHasNoFormErrors();

    $song->refresh();

    expect($song->title)->toBe('Bajo Cero')
        ->and($song->energy)->toBe(3)
        ->and($song->set_role)->toBe(SetRole::Breather)
        ->and($song->tags->pluck('name')->sort()->values()->all())->toBe(['Deep', 'Stepper']);
});

it('keeps what an import brought while the full card was open', function () {
    $song = Song::factory()->create(['bpm' => 172, 'bpm_source' => 'tags']);
    $page = Livewire::test(EditSong::class, ['record' => $song->getRouteKey()]);

    Song::query()->whereKey($song->id)->update(['bpm' => 174, 'bpm_source' => 'rekordbox']);

    $page->fillForm(['energy' => 4])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertSchemaStateSet(['bpm' => 174.0]);

    expect($song->fresh()->bpm)->toBe(174.0)->and($song->fresh()->bpm_source->value)->toBe('rekordbox');
});

it('validates the card', function () {
    $song = Song::factory()->create();

    Livewire::test(EditSong::class, ['record' => $song->getRouteKey()])
        ->fillForm(['title' => '', 'bpm' => 400, 'song_year' => 1900])
        ->call('save')
        ->assertHasFormErrors(['title' => 'required', 'bpm' => 'max', 'song_year' => 'min']);
});

it('searches the library without caring about accents or capitals', function () {
    $found = Song::factory()->create(['artist' => 'Rova', 'title' => 'Canción', 'path' => 'C:\DNB\01.mp3']);
    $other = Song::factory()->create(['artist' => 'Phibes', 'title' => 'Ruido', 'path' => 'C:\DNB\02.mp3']);

    Livewire::test(ListSongs::class)
        ->searchTable('cancion')
        ->assertCanSeeTableRecords([$found])
        ->assertCanNotSeeTableRecords([$other])
        ->searchTable('ROVA canción')
        ->assertCanSeeTableRecords([$found])
        ->assertCanNotSeeTableRecords([$other]);
});

it('searches from the top bar without caring about accents or capitals either', function () {
    Song::factory()->create(['artist' => 'Rova', 'title' => 'Canción']);
    Song::factory()->create(['artist' => 'Phibes', 'title' => 'Ruido']);

    expect(SongResource::getGlobalSearchResults('cancion')->map->title->all())->toBe(['Rova - Canción'])
        ->and(SongResource::getGlobalSearchResults('PHIBES ruído')->map->title->all())->toBe(['Phibes - Ruido'])
        ->and(SongResource::getGlobalSearchResults('nadie'))->toBeEmpty();
});

it('points to Escanear only when the library is empty', function () {
    Livewire::test(ListSongs::class)
        ->assertSee('Aún no hay temas')
        ->assertSee('Escanear carpeta');

    Song::factory()->create(['artist' => 'Kanine']);

    Livewire::test(ListSongs::class)
        ->searchTable('nadie')
        ->assertSee('Ningún tema coincide')
        ->assertDontSee('Escanear carpeta');
});

it('filters by the colour of rekordbox, including songs without one', function () {
    $pink = Song::factory()->create(['color' => 'pink']);
    $blue = Song::factory()->create(['color' => 'blue']);
    $none = Song::factory()->create();

    Livewire::test(ListSongs::class)
        ->assertSeeHtml('aria-label="Color rosa"')
        ->filterTable('color', ['pink', 'none'])
        ->assertCanSeeTableRecords([$pink, $none])
        ->assertCanNotSeeTableRecords([$blue]);
});

it('finds songs by their label', function () {
    $found = Song::factory()->create(['artist' => 'Rova', 'label' => 'Sello Inventado', 'path' => 'C:\DNB\01.mp3', 'musical_key' => '8A']);
    $other = Song::factory()->create(['artist' => 'Phibes', 'path' => 'C:\DNB\02.mp3', 'musical_key' => '8A']);

    Livewire::test(ListSongs::class)
        ->searchTable('inventado')
        ->assertCanSeeTableRecords([$found])
        ->assertCanNotSeeTableRecords([$other]);
});
