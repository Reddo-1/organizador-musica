<?php

use App\Filament\Pages\GeneratePlaylist;
use App\Models\FilterPreset;
use App\Models\Playlist;
use App\Models\Song;
use App\Models\Tag;
use App\Services\Settings;
use Livewire\Livewire;

beforeEach(function () {
    $this->neuro = Tag::findOrCreateNamed('subgenre', 'Neurofunk');
    Song::factory()->count(30)->create()->each(fn (Song $song, int $i) => $song->update(['energy' => ($i % 5) + 1]));
    Song::query()->orderBy('id')->limit(10)->get()->each(fn (Song $song) => $song->tags()->attach($this->neuro));

    $this->folder = temporaryFolder().DIRECTORY_SEPARATOR.'Playlists';
    app(Settings::class)->setPlaylistsFolder($this->folder);
});

it('opens at /generar and counts the songs that match, live', function () {
    $this->get('/generar')->assertOk()->assertSee('Generar playlist')->assertSee('temas cumplen los filtros');

    Livewire::test(GeneratePlaylist::class)
        ->assertSeeInOrder(['30', 'de', '30'])
        ->set('data.tags.subgenre.include', [$this->neuro->id])
        ->assertSeeInOrder(['10', 'de', '30'])
        ->set('data.energy', [5, 5])
        ->assertSeeInOrder(['2', 'de', '30']);
});

it('lists what the filters leave, by artist and title, and not the songs missing from disk', function () {
    Song::query()->delete();
    $song = fn (string $artist, string $title, array $attributes = []) => Song::factory()->create([
        'artist' => $artist,
        'title' => $title,
        'path' => "C:\\Música\\{$artist} - {$title}.mp3",
        ...$attributes,
    ]);
    $song('Rova', 'Sombra');
    $song('Kanine', 'Sundown');
    $song('Kanine', 'Alba');
    $song('Phibes', 'Perdido', ['missing' => true]);

    Livewire::test(GeneratePlaylist::class)
        ->assertSeeInOrder(['Alba', 'Sundown', 'Sombra'])
        ->assertDontSee('Perdido')
        ->assertSee('3 temas')
        ->set('data.include_missing', true)
        ->assertSee('Perdido')
        ->assertSee('4 temas');
});

it('shows the first songs only when there are many, and says the .m3u8 carries them all', function () {
    Song::factory()->count(GeneratePlaylist::SHOWN - 30 + 5)->create();

    Livewire::test(GeneratePlaylist::class)
        ->assertSee('Se muestran los primeros')
        ->assertSee('el .m3u8 lleva los');

    Song::query()->limit(10)->delete();

    Livewire::test(GeneratePlaylist::class)->assertDontSee('Se muestran los primeros');
});

it('points to Escanear while the library is empty', function () {
    Song::query()->delete();

    $this->get('/generar')->assertOk()->assertSee('Aún no hay temas en la biblioteca')->assertSee('Escanear carpeta');
});

it('says so when no song matches, and keeps nothing', function () {
    Livewire::test(GeneratePlaylist::class)
        ->set('data.roles', ['open'])
        ->assertSee('Ningún tema cumple los filtros')
        // The buttons are disabled; calling them anyway only warns.
        ->call('saveM3u8')
        ->assertNotified('Ningún tema cumple los filtros')
        ->call('downloadM3u8')
        ->assertNotified('Ningún tema cumple los filtros');

    expect(Playlist::count())->toBe(0)->and(is_dir($this->folder))->toBeFalse();
});

it('saves the .m3u8 with every song the filters leave, and keeps it in the history', function () {
    $page = Livewire::test(GeneratePlaylist::class)
        ->set('data.tags.subgenre.include', [$this->neuro->id])
        ->set('playlistName', 'Neurofunk')
        ->call('saveM3u8')
        ->assertNotified('Playlist guardada');

    $playlist = Playlist::sole();
    $file = $this->folder.DIRECTORY_SEPARATOR.'Neurofunk.m3u8';

    expect($playlist->name)->toBe('Neurofunk')
        ->and($playlist->songs()->count())->toBe(10)
        ->and(file_exists($file))->toBeTrue()
        ->and(substr_count(file_get_contents($file), '#EXTINF'))->toBe(10);

    $page->assertSee('Guardada en');
});

it('brings the history up to date when the same name is saved or downloaded again', function () {
    $page = Livewire::test(GeneratePlaylist::class)
        ->set('data.tags.subgenre.include', [$this->neuro->id])
        ->set('playlistName', 'Neurofunk')
        ->call('saveM3u8');

    $page->set('data.energy', [5, 5])
        ->set('playlistName', ' neurofunk ')
        ->call('downloadM3u8')
        ->assertFileDownloaded('neurofunk.m3u8');

    $playlist = Playlist::sole();

    expect($playlist->songs()->count())->toBe(2);
});

it('downloads the .m3u8 without writing it to the playlists folder', function () {
    Livewire::test(GeneratePlaylist::class)
        ->set('playlistName', 'Todo')
        ->call('downloadM3u8')
        ->assertFileDownloaded('Todo.m3u8', contentType: 'audio/x-mpegurl; charset=UTF-8');

    expect(Playlist::sole()->songs()->count())->toBe(30)->and(is_dir($this->folder))->toBeFalse();
});

it('names the playlist after the day when no name is given', function () {
    $this->travelTo('2026-12-02 10:00');

    Livewire::test(GeneratePlaylist::class)
        ->assertSeeHtml('placeholder="Playlist 2026-12-02"')
        ->set('playlistName', '   ')
        ->call('saveM3u8');

    expect(Playlist::sole()->name)->toBe('Playlist 2026-12-02')
        ->and(file_exists($this->folder.DIRECTORY_SEPARATOR.'Playlist 2026-12-02.m3u8'))->toBeTrue();
});

it('does not replace the playlist of the day when a second one is saved without a name', function () {
    $this->travelTo('2026-12-02 10:00');

    Livewire::test(GeneratePlaylist::class)
        ->set('playlistName', '')
        ->call('saveM3u8')
        ->assertSeeHtml('placeholder="Playlist 2026-12-02 (2)"')
        ->set('data.energy', [5, 5])
        ->call('saveM3u8');

    expect(Playlist::orderBy('id')->pluck('name')->all())->toBe(['Playlist 2026-12-02', 'Playlist 2026-12-02 (2)'])
        ->and(file_exists($this->folder.DIRECTORY_SEPARATOR.'Playlist 2026-12-02 (2).m3u8'))->toBeTrue();
});

it('says so when the .m3u8 cannot be written, and keeps the playlist in the history', function () {
    // A folder where the file should go: the same case as a file the user cannot write to.
    mkdir($this->folder.DIRECTORY_SEPARATOR.'Bloqueada.m3u8', recursive: true);

    $page = Livewire::test(GeneratePlaylist::class)
        ->set('playlistName', 'Bloqueada')
        ->call('saveM3u8')
        ->assertNotified('No se pudo guardar el .m3u8')
        ->assertDontSee('Guardada en');

    expect($page->get('savedPath'))->toBeNull()->and(Playlist::count())->toBe(1);
});

it('forgets where it saved when the filters change', function () {
    $page = Livewire::test(GeneratePlaylist::class)
        ->set('playlistName', 'Todo')
        ->call('saveM3u8')
        ->assertSee('Guardada en')
        ->set('data.energy', [3, 5])
        ->assertDontSee('Guardada en');

    expect($page->get('savedPath'))->toBeNull();
});

it('saves, loads and deletes presets', function () {
    $page = Livewire::test(GeneratePlaylist::class)
        ->set('data.energy', [4, 5])
        ->set('data.tags.subgenre.include', [$this->neuro->id])
        ->callAction('savePreset', data: ['name' => 'Pico neuro'])
        ->assertNotified('Preset guardado');

    $preset = FilterPreset::sole();

    expect($preset->filters['energy'])->toBe([4, 5])
        ->and($preset->filters['tags']['subgenre']['include'])->toBe([$this->neuro->id]);

    $page->set('data.energy', [1, 5])
        ->set('data.tags.subgenre.include', [])
        ->set('preset', $preset->id)
        ->assertSet('data.energy', [4, 5])
        ->assertSet('data.tags.subgenre.include', [$this->neuro->id])
        ->callAction('deletePreset')
        ->assertNotified('Preset borrado');

    expect(FilterPreset::count())->toBe(0);
});

it('gives the .m3u8 the name of the preset that is loaded', function () {
    $preset = FilterPreset::create(['name' => 'Neurofunk · 2step', 'filters' => ['energy' => [4, 5]]]);

    Livewire::test(GeneratePlaylist::class)
        ->set('playlistName', 'Otro nombre')
        ->set('preset', $preset->id)
        ->assertSet('playlistName', 'Neurofunk · 2step')
        ->call('saveM3u8');

    expect(Playlist::sole()->name)->toBe('Neurofunk · 2step')
        ->and(file_exists($this->folder.DIRECTORY_SEPARATOR.'Neurofunk · 2step.m3u8'))->toBeTrue();
});

it('lets go of the preset when a filter changes, so it can be loaded again', function () {
    $preset = FilterPreset::create(['name' => 'Pico', 'filters' => ['energy' => [4, 5]]]);

    Livewire::test(GeneratePlaylist::class)
        ->set('preset', $preset->id)
        ->set('data.include_missing', true)
        ->assertSet('preset', null)
        ->set('preset', $preset->id)
        ->assertSet('data.energy', [4, 5])
        ->set('data.energy', [3, 5])
        ->assertSet('preset', null)
        ->set('preset', $preset->id)
        ->assertSet('data.energy', [4, 5]);
});

it('fits stored ranges to the library as it is now', function () {
    Song::query()->update(['song_year' => 2010, 'bpm' => 174]);
    Song::query()->limit(1)->update(['song_year' => 2020, 'bpm' => 172]);

    // The session draft of a visit before the first scan, when no range had data yet.
    $name = Livewire::test(GeneratePlaylist::class)->instance()->getName();
    session()->put('lw'.crc32($name.'data'), ['song_year' => null, 'bpm' => null, 'energy' => [0, 9]]);

    Livewire::test(GeneratePlaylist::class)
        ->assertSet('data.song_year', [2010, 2020])
        ->assertSet('data.bpm', [172.0, 174.0])
        ->assertSet('data.energy', [1, 5]);

    $preset = FilterPreset::create(['name' => 'Viejo', 'filters' => ['song_year' => [2015, 2030], 'bpm' => null]]);

    Livewire::test(GeneratePlaylist::class)
        ->set('preset', $preset->id)
        ->assertSet('data.song_year', [2015, 2020])
        ->assertSet('data.bpm', [172.0, 174.0]);
});

describe('Exportar todas', function () {
    it('is only there once a filter has been saved', function () {
        Livewire::test(GeneratePlaylist::class)->assertActionHidden('exportAll');

        FilterPreset::create(['name' => 'Neurofunk', 'filters' => []]);

        Livewire::test(GeneratePlaylist::class)->assertActionVisible('exportAll');
    });

    it('writes one .m3u8 per saved filter and says where', function () {
        FilterPreset::create(['name' => 'Neurofunk', 'filters' => ['tags' => ['subgenre' => ['include' => [$this->neuro->id]]]]]);
        FilterPreset::create(['name' => 'Pico', 'filters' => ['energy' => [5, 5]]]);

        Livewire::test(GeneratePlaylist::class)
            ->mountAction('exportAll')
            ->assertMountedActionModalSee(['2 filtros', $this->folder])
            ->callMountedAction()
            ->assertNotified('2 playlists exportadas');

        expect(file_exists($this->folder.DIRECTORY_SEPARATOR.'Neurofunk.m3u8'))->toBeTrue()
            ->and(file_exists($this->folder.DIRECTORY_SEPARATOR.'Pico.m3u8'))->toBeTrue()
            ->and(Playlist::count())->toBe(0);
    });

    it('warns about the filters that leave no song, and writes nothing for them', function () {
        FilterPreset::create(['name' => 'Neurofunk', 'filters' => ['tags' => ['subgenre' => ['include' => [$this->neuro->id]]]]]);
        FilterPreset::create(['name' => 'Vacío', 'filters' => ['roles' => ['open']]]);

        Livewire::test(GeneratePlaylist::class)
            ->callAction('exportAll')
            ->assertNotified('1 playlist exportada');

        expect(file_exists($this->folder.DIRECTORY_SEPARATOR.'Neurofunk.m3u8'))->toBeTrue()
            ->and(file_exists($this->folder.DIRECTORY_SEPARATOR.'Vacío.m3u8'))->toBeFalse();
    });

    it('says when it wrote nothing', function () {
        FilterPreset::create(['name' => 'Vacío', 'filters' => ['roles' => ['open']]]);

        Livewire::test(GeneratePlaylist::class)
            ->callAction('exportAll')
            ->assertNotified('No se escribió ningún archivo');
    });
});

it('filters by the colour of rekordbox, and a preset keeps it', function () {
    Song::query()->orderBy('id')->limit(4)->get()->each(fn (Song $song) => $song->update(['color' => 'pink']));

    $page = Livewire::test(GeneratePlaylist::class)
        ->set('data.colors', ['pink'])
        ->assertSeeInOrder(['4', 'de', '30'])
        ->callAction('savePreset', data: ['name' => 'Rosas'])
        ->set('data.colors', ['none'])
        ->assertSeeInOrder(['26', 'de', '30']);

    $preset = FilterPreset::sole();

    expect($preset->filters['colors'])->toBe(['pink']);

    $page->set('preset', $preset->id)->assertSet('data.colors', ['pink']);
});
