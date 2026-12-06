<?php

use App\Models\FilterPreset;
use App\Models\Playlist;
use App\Models\Song;
use App\Models\Tag;
use App\Services\PresetExporter;
use App\Services\Settings;
use App\Support\LocalPath;

beforeEach(function () {
    $this->folder = temporaryFolder().DIRECTORY_SEPARATOR.'Playlists';
    app(Settings::class)->setPlaylistsFolder($this->folder);

    $neuro = Tag::findOrCreateNamed('subgenre', 'Neurofunk');
    $twoStep = Tag::findOrCreateNamed('percussion', '2step');

    $song = fn (string $artist, string $title, array $attributes = []): Song => Song::factory()->create([
        'artist' => $artist,
        'title' => $title,
        'path' => "C:\\Música\\{$artist} - {$title}.mp3",
        ...$attributes,
    ]);

    $sundown = $song('Kanine', 'Sundown');
    $sombra = $song('Rova', 'Sombra');
    $song('Phibes', 'Hielo');
    $perdido = $song('Kanine', 'Perdido', ['missing' => true]);

    foreach ([$sundown, $sombra, $perdido] as $tagged) {
        $tagged->tags()->attach($neuro);
    }

    foreach ([$sundown, $perdido] as $tagged) {
        $tagged->tags()->attach($twoStep);
    }

    $this->neurofunk = ['tags' => ['subgenre' => ['include' => [$neuro->id]]]];
    $this->neurofunk2step = ['tags' => ['subgenre' => ['include' => [$neuro->id]], 'percussion' => ['include' => [$twoStep->id]]]];

    /** The names of the files in the playlists folder, in a fixed order. */
    $this->files = fn (): array => collect(scandir($this->folder))
        ->reject(fn (string $name): bool => in_array($name, ['.', '..'], true))
        ->sort()
        ->values()
        ->all();

    /** The songs a file lists, as the .m3u8 labels them. */
    $this->songsIn = fn (string $file): array => collect(explode("\r\n", file_get_contents($this->folder.DIRECTORY_SEPARATOR.$file)))
        ->filter(fn (string $line): bool => str_starts_with($line, '#EXTINF'))
        ->map(fn (string $line): string => substr($line, strpos($line, ',') + 1))
        ->values()
        ->all();
});

it('writes one .m3u8 per saved filter, named after it, with every song the filter leaves', function () {
    FilterPreset::create(['name' => 'Neurofunk', 'filters' => $this->neurofunk]);
    FilterPreset::create(['name' => 'Neurofunk · 2step', 'filters' => $this->neurofunk2step]);

    $result = app(PresetExporter::class)->exportAll();

    expect(array_column($result->saved, 'preset'))->toBe(['Neurofunk', 'Neurofunk · 2step'])
        ->and(array_column($result->saved, 'songs'))->toBe([2, 1])
        ->and($result->folder)->toBe($this->folder)
        ->and($result->empty)->toBe([])
        ->and($result->failed)->toBe([])
        ->and(($this->files)())->toBe(['Neurofunk · 2step.m3u8', 'Neurofunk.m3u8'])
        // By artist and then title; the song whose file is missing stays out.
        ->and(($this->songsIn)('Neurofunk.m3u8'))->toBe(['Kanine - Sundown', 'Rova - Sombra'])
        ->and(($this->songsIn)('Neurofunk · 2step.m3u8'))->toBe(['Kanine - Sundown'])
        ->and($result->saved[0]['path'])->toBe(LocalPath::toStored($this->folder.DIRECTORY_SEPARATOR.'Neurofunk.m3u8'));
});

it('writes the format rekordbox reads', function () {
    FilterPreset::create(['name' => 'Neurofunk', 'filters' => $this->neurofunk]);

    app(PresetExporter::class)->exportAll();

    expect(file_get_contents($this->folder.DIRECTORY_SEPARATOR.'Neurofunk.m3u8'))
        ->toStartWith("#EXTM3U\r\n#EXTINF:")
        ->toContain("\r\nC:\\Música\\Kanine - Sundown.mp3\r\n")
        ->not->toContain("\n\n");
});

it('replaces the file an earlier export left and never deletes any other file', function () {
    FilterPreset::create(['name' => 'Neurofunk', 'filters' => $this->neurofunk]);
    mkdir($this->folder);
    file_put_contents($this->folder.DIRECTORY_SEPARATOR.'Neurofunk.m3u8', 'de antes');
    file_put_contents($this->folder.DIRECTORY_SEPARATOR.'Mi set del sábado.m3u8', 'a mano');
    file_put_contents($this->folder.DIRECTORY_SEPARATOR.'Un filtro que ya no existe.m3u8', 'de otra vez');

    app(PresetExporter::class)->exportAll();

    expect(($this->songsIn)('Neurofunk.m3u8'))->toBe(['Kanine - Sundown', 'Rova - Sombra'])
        ->and(($this->files)())->toBe(['Mi set del sábado.m3u8', 'Neurofunk.m3u8', 'Un filtro que ya no existe.m3u8'])
        ->and(file_get_contents($this->folder.DIRECTORY_SEPARATOR.'Mi set del sábado.m3u8'))->toBe('a mano')
        ->and(file_get_contents($this->folder.DIRECTORY_SEPARATOR.'Un filtro que ya no existe.m3u8'))->toBe('de otra vez');
});

it('does not add playlists to the history', function () {
    FilterPreset::create(['name' => 'Neurofunk', 'filters' => $this->neurofunk]);

    app(PresetExporter::class)->exportAll();

    expect(Playlist::count())->toBe(0);
});

it('skips a filter that leaves no songs, and leaves the file it had', function () {
    FilterPreset::create(['name' => 'Neurofunk', 'filters' => $this->neurofunk]);
    FilterPreset::create(['name' => 'Sin temas', 'filters' => ['roles' => ['open']]]);
    mkdir($this->folder);
    file_put_contents($this->folder.DIRECTORY_SEPARATOR.'Sin temas.m3u8', 'de cuando tenía temas');

    $result = app(PresetExporter::class)->exportAll();

    expect($result->empty)->toBe(['Sin temas'])
        ->and(array_column($result->saved, 'preset'))->toBe(['Neurofunk'])
        ->and(file_get_contents($this->folder.DIRECTORY_SEPARATOR.'Sin temas.m3u8'))->toBe('de cuando tenía temas');
});

it('gives another file to names that would end up as the same one', function () {
    // Windows does not allow / or ? in a file name, so the three of them would be "NeuroDeep.m3u8".
    FilterPreset::create(['name' => 'Neuro/Deep', 'filters' => $this->neurofunk]);
    FilterPreset::create(['name' => 'NeuroDeep', 'filters' => $this->neurofunk2step]);
    FilterPreset::create(['name' => 'Neuro?Deep', 'filters' => []]);

    $result = app(PresetExporter::class)->exportAll();

    expect($result->saved)->toHaveCount(3)
        ->and(($this->files)())->toBe(['NeuroDeep (2).m3u8', 'NeuroDeep (3).m3u8', 'NeuroDeep.m3u8'])
        ->and(collect($result->saved)->map(fn (array $file): string => LocalPath::fileName($file['path']))->sort()->values()->all())
        ->toBe(['NeuroDeep (2).m3u8', 'NeuroDeep (3).m3u8', 'NeuroDeep.m3u8']);
});

it('tells which filters could not be written and exports the rest', function () {
    FilterPreset::create(['name' => 'Bloqueada', 'filters' => $this->neurofunk]);
    FilterPreset::create(['name' => 'Libre', 'filters' => $this->neurofunk]);
    // A folder where the file should go: a file cannot be written over it, on Windows or on Linux.
    mkdir($this->folder.DIRECTORY_SEPARATOR.'Bloqueada.m3u8', 0775, true);

    $result = app(PresetExporter::class)->exportAll();

    expect(array_column($result->saved, 'preset'))->toBe(['Libre'])
        ->and($result->failed)->toHaveCount(1)
        ->and($result->failed[0]['preset'])->toBe('Bloqueada')
        ->and($result->failed[0]['message'])->toContain('Bloqueada.m3u8')
        ->and(is_file($this->folder.DIRECTORY_SEPARATOR.'Libre.m3u8'))->toBeTrue();
});

it('creates the folder, and writes into the one it is given when it is given one', function () {
    FilterPreset::create(['name' => 'Neurofunk', 'filters' => $this->neurofunk]);
    $other = temporaryFolder().DIRECTORY_SEPARATOR.'Otra carpeta';

    $result = app(PresetExporter::class)->exportAll($other);

    expect($result->folder)->toBe($other)
        ->and(is_file($other.DIRECTORY_SEPARATOR.'Neurofunk.m3u8'))->toBeTrue()
        ->and(is_dir($this->folder))->toBeFalse();
});

it('does nothing when there are no saved filters', function () {
    $result = app(PresetExporter::class)->exportAll();

    expect($result->saved)->toBe([])
        ->and($result->empty)->toBe([])
        ->and($result->failed)->toBe([])
        ->and(is_dir($this->folder))->toBeFalse();
});
