<?php

use App\Filament\Pages\Settings as SettingsPage;
use App\Models\Song;
use App\Services\Settings;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Livewire\Livewire;

it('shows the current settings', function () {
    Livewire::test(SettingsPage::class)
        ->assertSchemaStateSet([
            'music_folder' => config('music.default_folder'),
            'default_genre' => 'Drum and Bass',
            'subfolder_as_subgenre' => true,
            'playlists_folder' => config('music.playlists_folder'),
        ]);
});

it('saves the settings from the Guardar button in the header', function () {
    $folder = temporaryFolder();

    Livewire::test(SettingsPage::class)
        ->fillForm([
            'music_folder' => $folder,
            'default_genre' => 'Neurofunk',
            'subfolder_as_subgenre' => true,
            'playlists_folder' => $folder.DIRECTORY_SEPARATOR.'Playlists',
        ])
        ->assertActionVisible('saveSettings')
        ->callAction('saveSettings')
        ->assertNotified('Ajustes guardados');

    expect(app(Settings::class)->defaultGenre())->toBe('Neurofunk');
});

it('saves the settings', function () {
    $folder = temporaryFolder();

    Livewire::test(SettingsPage::class)
        ->fillForm([
            'music_folder' => $folder,
            'default_genre' => 'Neurofunk',
            'subfolder_as_subgenre' => false,
            'playlists_folder' => $folder.DIRECTORY_SEPARATOR.'Playlists',
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified('Ajustes guardados');

    $settings = app(Settings::class);

    expect($settings->musicFolder())->toBe(Settings::folder($folder))
        ->and($settings->defaultGenre())->toBe('Neurofunk')
        ->and($settings->subfolderAsSubgenre())->toBeFalse()
        ->and($settings->playlistsFolder())->toBe(Settings::folder($folder.DIRECTORY_SEPARATOR.'Playlists'));
});

it('warns when the music folder is not on this computer, but keeps it', function () {
    Livewire::test(SettingsPage::class)
        ->fillForm(['music_folder' => 'Q:\No\Existe'])
        ->call('save')
        ->assertNotified('La carpeta de música no existe en este equipo');

    expect(app(Settings::class)->musicFolder())->toBe('Q:\No\Existe');
});

it('requires the music folder', function () {
    Livewire::test(SettingsPage::class)
        ->fillForm(['music_folder' => ''])
        ->call('save')
        ->assertHasFormErrors(['music_folder' => 'required']);
});

it('shows the copies and makes one when asked', function () {
    Process::fake(['*' => Process::result(output: '-- copia')]);
    $this->app->useStoragePath($storage = temporaryFolder());

    Livewire::test(SettingsPage::class)
        ->assertSee('Aún no hay copias')
        ->callAction(TestAction::make('backupNow')->schemaComponent('backups-actions', schema: 'content'))
        ->assertNotified('Copia hecha')
        ->assertSee('music_'.now()->format('Y-m-d_H'));

    expect(File::glob($storage.'/app/backups/music_*.sql'))->toHaveCount(1);
});

it('says why a copy could not be made', function () {
    Process::fake(['*' => Process::result(errorOutput: 'Cannot connect to the Docker daemon', exitCode: 1)]);
    $this->app->useStoragePath($storage = temporaryFolder());

    Livewire::test(SettingsPage::class)
        ->callAction(TestAction::make('backupNow')->schemaComponent('backups-actions', schema: 'content'))
        ->assertNotified('No se pudo hacer la copia: Cannot connect to the Docker daemon');

    expect(File::glob($storage.'/app/backups/music_*.sql'))->toBeEmpty();
});

it('moves the library to another folder', function () {
    $song = Song::factory()->create(['path' => 'D:\Musica\DNB\Neuro\Kanine - Sundown.mp3']);

    Livewire::test(SettingsPage::class)
        ->callAction(TestAction::make('relocateLibrary')->schemaComponent('relocate-actions', schema: 'content'), data: ['from' => 'D:\Musica\DNB', 'to' => 'E:\DNB'])
        ->assertNotified('1 tema con la ruta cambiada');

    expect($song->fresh()->path)->toBe('E:\DNB\Neuro\Kanine - Sundown.mp3');
});

it('imports the XML of rekordbox in the field and shows the summary', function () {
    $song = Song::factory()->create(['path' => 'C:\Music\Zorvak - Uno.mp3', 'bpm' => 170, 'bpm_source' => 'tags']);
    $file = rekordboxXml([['path' => 'C:\Music\Zorvak - Uno.mp3', 'AverageBpm' => '174.00'], ['path' => 'C:\Music\Meridia - Fuera.mp3']]);

    Livewire::test(SettingsPage::class)
        ->set('data.rekordbox_xml', $file)
        ->callAction(TestAction::make('importRekordbox')->schemaComponent('rekordbox-actions', schema: 'form'))
        ->assertNotified('Datos de rekordbox importados')
        ->assertSee('Última importación')
        ->assertSee('Pistas que no están en la biblioteca');

    expect($song->fresh()->bpm)->toBe(174.0)
        ->and(app(Settings::class)->rekordboxXml())->toBe($file);
});

it('says why the XML could not be imported, or that nothing matched', function () {
    $page = Livewire::test(SettingsPage::class);
    $import = TestAction::make('importRekordbox')->schemaComponent('rekordbox-actions', schema: 'form');

    $page->callAction($import)
        ->assertNotified('No hay ningún XML de rekordbox elegido. Ponlo en Ajustes.');

    $page->set('data.rekordbox_xml', rekordboxXml([['path' => 'C:\Otra\carpeta.mp3']]))
        ->callAction($import)
        ->assertNotified('Ninguna pista del XML coincide con tus temas');
});
