<?php

use App\Filament\Pages\GeneratePlaylist;
use App\Filament\Resources\Playlists\Pages\ListPlaylists;
use App\Filament\Resources\Playlists\Pages\ViewPlaylist;
use App\Filament\Resources\Playlists\PlaylistResource;
use App\Models\Playlist;
use App\Models\Song;
use App\Services\Settings;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

it('lists the generated playlists, newest first', function () {
    $old = Playlist::factory()->create(['name' => 'Viejo', 'updated_at' => now()->subWeek()]);
    $new = Playlist::factory()->create(['name' => 'Nuevo']);

    Livewire::test(ListPlaylists::class)->assertCanSeeTableRecords([$new, $old], inOrder: true);
});

it('exports again from the history and deletes', function () {
    $folder = temporaryFolder();
    app(Settings::class)->setPlaylistsFolder($folder);
    $playlist = Playlist::factory()->create(['name' => 'Set del sábado']);
    $playlist->songs()->attach(Song::factory()->create()->id, ['position' => 1]);

    Livewire::test(ListPlaylists::class)
        ->callAction(TestAction::make('save')->table($playlist))
        ->assertNotified('Playlist guardada')
        ->callAction(TestAction::make('delete')->table($playlist))
        ->assertNotified('Playlist borrada');

    expect(file_exists($folder.DIRECTORY_SEPARATOR.'Set del sábado.m3u8'))->toBeTrue()
        ->and(Playlist::count())->toBe(0)
        ->and(Song::count())->toBe(1);
});

describe('a playlist of the history', function () {
    beforeEach(function () {
        $this->folder = temporaryFolder();
        app(Settings::class)->setPlaylistsFolder($this->folder);

        $this->playlist = Playlist::factory()->create(['name' => 'Para abrir']);
        $songs = collect([['Rova', 'Sombra'], ['Kanine', 'Sundown']])->map(fn (array $song) => Song::factory()->create([
            'artist' => $song[0],
            'title' => $song[1],
            'path' => "C:\\Música\\{$song[0]} - {$song[1]}.mp3",
        ]));
        $this->playlist->songs()->attach($songs->mapWithKeys(fn (Song $song, int $i) => [$song->id => ['position' => $i + 1]])->all());
    });

    it('opens read only, with its songs in the order of the .m3u8', function () {
        $this->get("/playlists/{$this->playlist->id}")
            ->assertOk()
            ->assertSee('Para abrir', escape: false)
            ->assertSeeInOrder(['Sombra', 'Sundown'])
            ->assertSee('2 temas')
            ->assertSee('Guardada el');
    });

    it('lists the first songs only when there are many', function () {
        $this->playlist->songs()->attach(
            Song::factory()->count(GeneratePlaylist::SHOWN)->create()
                ->mapWithKeys(fn (Song $song, int $i) => [$song->id => ['position' => $i + 3]])->all(),
        );

        Livewire::test(ViewPlaylist::class, ['record' => $this->playlist->id])
            ->assertSee('Se muestran los primeros')
            ->assertSee('el .m3u8 lleva los');
    });

    it('writes the .m3u8 again, downloads it and deletes the playlist', function () {
        $page = Livewire::test(ViewPlaylist::class, ['record' => $this->playlist->id])
            ->callAction('save')
            ->assertNotified('Playlist guardada');

        $file = file_get_contents($this->folder.DIRECTORY_SEPARATOR.'Para abrir.m3u8');

        expect($file)->toContain('Rova - Sombra', 'Kanine - Sundown');

        $page->callAction('download')->assertFileDownloaded('Para abrir.m3u8');

        $page->callAction('delete')
            ->assertNotified('Playlist borrada')
            ->assertRedirect(PlaylistResource::getUrl('index'));

        expect(Playlist::count())->toBe(0)->and(Song::count())->toBe(2);
    });
});
