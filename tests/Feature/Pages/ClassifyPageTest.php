<?php

use App\Filament\Pages\Classify;
use App\Models\Song;
use Livewire\Livewire;

beforeEach(function () {
    $this->songs = collect(['A', 'B', 'C', 'D', 'E', 'F'])
        ->map(fn (string $title) => Song::factory()->create(['artist' => 'Kanine', 'title' => $title]));
    Song::factory()->classified(5)->create(['artist' => 'Aaa', 'title' => 'Ya clasificada']);
});

it('opens on the first song without energy, with the progress', function () {
    Livewire::test(Classify::class)
        ->assertSet('songId', $this->songs[0]->id)
        ->assertSee('temas con energía')
        ->assertSeeInOrder(['1', 'de', '7'])
        ->assertSchemaStateSet(['title' => 'A']);
});

it('classifies five songs in a row with 1-5 and Ctrl+Enter', function () {
    $page = Livewire::test(Classify::class);

    foreach ([4, 3, 5, 2, 4] as $index => $energy) {
        $page->assertSet('songId', $this->songs[$index]->id)
            ->call('setEnergy', $energy)
            ->assertSchemaStateSet(['energy' => $energy])
            ->call('saveAndNext');

        expect($this->songs[$index]->fresh()->energy)->toBe($energy);
    }

    $page->assertSet('songId', $this->songs[5]->id)->assertSeeInOrder(['6', 'de', '7']);
});

it('binds Ctrl+Enter to "Guardar y siguiente" and listens to 1-5 outside text fields', function () {
    Livewire::test(Classify::class)
        ->assertSeeHtml('mod-enter')
        ->assertSee('Guardar y siguiente')
        ->assertSeeHtml('$wire.setEnergy(Number($event.key))');
});

it('ignores an energy out of 1-5', function () {
    Livewire::test(Classify::class)->call('setEnergy', 7)->assertSchemaStateSet(['energy' => null]);
});

it('moves back and forth without saving', function () {
    Livewire::test(Classify::class)
        ->call('setEnergy', 3)
        ->call('next')
        ->assertSet('songId', $this->songs[1]->id)
        ->call('previous')
        ->assertSet('songId', $this->songs[0]->id);

    expect($this->songs[0]->fresh()->energy)->toBeNull();
});

it('switches views and searches', function () {
    Livewire::test(Classify::class)
        ->set('queueView', 'todas')
        ->assertSet('songId', Song::query()->where('title', 'Ya clasificada')->value('id'))
        ->tap(fn () => $this->songs[3]->update(['title' => 'Dubplate Zeta']))
        ->set('search', 'zeta')
        ->assertSet('queue', [$this->songs[3]->id])
        ->assertSet('songId', $this->songs[3]->id);
});

it('opens the song given in the address even if it is out of the view', function () {
    $classified = Song::query()->where('title', 'Ya clasificada')->sole();

    Livewire::withQueryParams(['tema' => $classified->id])
        ->test(Classify::class)
        ->assertSet('songId', $classified->id)
        ->call('next')
        ->assertSet('songId', $this->songs[0]->id);
});

it('says when nothing is left in the view', function () {
    Song::query()->update(['energy' => 3]);

    Livewire::test(Classify::class)
        ->assertSet('songId', null)
        ->assertSee('Todos los temas tienen energía.');
});

it('points to Escanear when the library is empty, whatever the view', function () {
    Song::query()->delete();

    Livewire::test(Classify::class)
        ->assertSee('Aún no hay temas.')
        ->assertSee('Escanear carpeta')
        ->assertDontSee('Todos los temas tienen energía.');
});

it('lets the player start by itself only right after moving to another song', function () {
    Livewire::test(Classify::class)
        ->assertSeeHtml('data-autoplay="0"')
        ->call('next')
        ->assertSeeHtml('data-autoplay="1"')
        // Any other round trip keeps the song, and must not restart it.
        ->call('setEnergy', 2)
        ->assertSeeHtml('data-autoplay="0"')
        ->call('previous')
        ->assertSeeHtml('data-autoplay="1"')
        ->call('selectSong', $this->songs[3]->id)
        ->assertSeeHtml('data-autoplay="1"')
        ->call('setEnergy', 4)
        ->call('saveAndNext')
        ->assertSet('songId', $this->songs[4]->id)
        ->assertSeeHtml('data-autoplay="1"')
        ->set('queueView', 'todas')
        ->assertSeeHtml('data-autoplay="0"')
        ->set('search', 'kanine')
        ->assertSeeHtml('data-autoplay="0"');
});

it('shows «Sin energía» on the player when the energy is cleared with «–»', function () {
    Livewire::test(Classify::class)
        ->call('setEnergy', 3)
        ->assertSee('Energía 3')
        ->fillForm(['energy' => 0])
        ->assertSee('Sin energía')
        ->assertDontSee('Energía 0');
});

it('shows the player with the shortcuts, and the autoplay switch only here', function () {
    $this->songs[0]->update(['path' => putTrack(temporaryFolder(), 'a.mp3'), 'bpm' => 174]);

    Livewire::test(Classify::class)
        ->assertSeeHtml('x-data="appPlayer()"')
        ->assertSeeHtml('data-skip="22.07"')
        ->assertSee('16 compases (22 s)')
        ->assertSeeHtml('role="switch"');

    $this->get("/biblioteca/{$this->songs[0]->id}/edit")
        ->assertSee('16 compases (22 s)')
        ->assertDontSee('role="switch"', escape: false);
});

it('shows what came from rekordbox on the card and in the queue', function () {
    $song = $this->songs[0];
    $song->update([
        'path' => putTrack(temporaryFolder(), 'a.mp3'), 'color' => 'pink', 'label' => 'Sello Inventado',
        'rekordbox_added_on' => '2021-03-14', 'rekordbox_comment' => 'Para abrir', 'bpm' => 174, 'bpm_source' => 'rekordbox',
    ]);
    $song->cues()->create(['hot_cue' => 0, 'type' => 'cue', 'start' => 45]);

    Livewire::test(Classify::class)
        ->assertSeeHtml('aria-label="Color rosa"')
        ->assertSee('Sello Inventado · En rekordbox desde 14 mar. 2021')
        ->assertSee('Comentario de rekordbox')
        ->assertSee('Para abrir')
        ->assertSee('rekordbox')
        ->assertSee('Mayús')
        ->assertSeeHtml('app-wavebox has-cues');

    Livewire::test(Classify::class)
        ->call('next')
        ->assertDontSee('Comentario de rekordbox')
        ->assertDontSee('En rekordbox desde')
        ->assertDontSee('Mayús');
});

it('says that a figure corrected on the card was corrected by hand', function () {
    $this->songs[0]->update(['bpm' => 174, 'bpm_source' => 'tags', 'musical_key' => '8A', 'key_source' => 'rekordbox']);

    Livewire::test(Classify::class)
        ->assertSee('etiquetas')
        ->assertDontSee('a mano')
        ->fillForm(['bpm' => 172])
        ->call('save')
        ->assertSee('a mano')
        ->assertDontSee('etiquetas');

    expect($this->songs[0]->fresh()->bpm_source->value)->toBe('manual')
        ->and($this->songs[0]->fresh()->key_source->value)->toBe('rekordbox');
});

it('keeps what an import brought while the card was open', function () {
    $song = $this->songs[0];
    $song->update(['bpm' => 172, 'bpm_source' => 'tags']);
    $page = Livewire::test(Classify::class);

    Song::query()->whereKey($song->id)->update(['bpm' => 174, 'bpm_source' => 'rekordbox']);

    $page->fillForm(['energy' => 4])
        ->call('save')
        ->assertSchemaStateSet(['bpm' => 174.0]);

    expect($song->fresh()->bpm)->toBe(174.0)->and($song->fresh()->bpm_source->value)->toBe('rekordbox');
});
