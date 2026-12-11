<?php

use App\Enums\RekordboxColor;
use App\Enums\ValueSource;
use App\Models\Cue;
use App\Models\Song;
use App\Services\RekordboxImporter;
use App\Services\Settings;
use App\Services\SongEditor;

const TRACK = 'C:\Music\DNB\Neuro\Zorvak - Señal.mp3';

beforeEach(function () {
    $this->importer = app(RekordboxImporter::class);
    $this->song = Song::factory()->create([
        'path' => TRACK, 'bpm' => 172, 'musical_key' => '1A', 'bpm_source' => 'tags', 'key_source' => 'tags',
        'discovered_year' => null,
    ]);
});

/** The collection with the one song, as analysed by rekordbox. */
function collection(array $track = []): string
{
    return rekordboxXml([[
        'path' => TRACK, 'AverageBpm' => '174.00', 'Tonality' => '8A', 'Label' => 'Sello Uno', 'Comments' => 'Para el pico',
        'DateAdded' => '2021-03-14', 'Colour' => '0x00FF00',
        'cues' => [['Name' => 'Drop', 'Type' => '0', 'Start' => '45.1', 'Num' => '0']],
        ...$track,
    ]]);
}

it('brings the data of rekordbox into the song, replacing what the tags said', function () {
    $result = $this->importer->import(collection());

    $song = $this->song->fresh();

    expect($song->bpm)->toBe(174.0)
        ->and($song->bpm_source)->toBe(ValueSource::Rekordbox)
        ->and($song->musical_key)->toBe('8A')
        ->and($song->key_source)->toBe(ValueSource::Rekordbox)
        ->and($song->label)->toBe('Sello Uno')
        ->and($song->rekordbox_comment)->toBe('Para el pico')
        ->and($song->color)->toBe(RekordboxColor::Green)
        ->and($song->rekordbox_added_on->format('Y-m-d'))->toBe('2021-03-14')
        ->and($song->discovered_year)->toBe(2021)
        ->and($song->cues->pluck('name')->all())->toBe(['Drop'])
        ->and([$result->tracks, $result->matched, $result->bpmReplaced, $result->keyReplaced, $result->bpmKept, $result->keyKept, $result->cues, $result->unmatched])
        ->toBe([1, 1, 1, 1, 0, 0, 1, 0]);
});

it('matches by path ignoring case and separators, as Windows does', function () {
    $result = $this->importer->import(collection(['path' => 'c:/music/dnb/NEURO/zorvak - señal.mp3']));

    expect($result->matched)->toBe(1)
        ->and($this->song->fresh()->path)->toBe(TRACK);
});

it('keeps a BPM and key corrected by hand when it imports again', function () {
    $file = collection();
    $this->importer->import($file);
    app(SongEditor::class)->save($this->song->fresh(), ['bpm' => 87, 'musical_key' => '9B']);

    $result = $this->importer->import($file);
    $song = $this->song->fresh();

    expect($song->bpm)->toBe(87.0)
        ->and($song->bpm_source)->toBe(ValueSource::Manual)
        ->and($song->musical_key)->toBe('9B')
        ->and($song->key_source)->toBe(ValueSource::Manual)
        ->and([$result->bpmReplaced, $result->keyReplaced, $result->bpmKept, $result->keyKept])->toBe([0, 0, 1, 1]);
});

it('fills in again a BPM or key emptied by hand', function () {
    $file = collection();
    $this->importer->import($file);
    app(SongEditor::class)->save($this->song->fresh(), ['bpm' => null, 'musical_key' => null]);

    $this->importer->import($file);

    expect($this->song->fresh()->bpm)->toBe(174.0)
        ->and($this->song->fresh()->musical_key)->toBe('8A');
});

it('keeps BPM and key when rekordbox has not analysed the track', function () {
    $this->importer->import(collection(['AverageBpm' => '0.00', 'Tonality' => '']));

    expect($this->song->fresh()->bpm)->toBe(172.0)
        ->and($this->song->fresh()->bpm_source)->toBe(ValueSource::Tags)
        ->and($this->song->fresh()->musical_key)->toBe('1A');
});

it('removes what has been removed in rekordbox, and does not repeat the cues', function () {
    $this->importer->import(collection());
    $this->importer->import(collection());

    expect(Cue::count())->toBe(1);

    $this->importer->import(collection(['Label' => '', 'Comments' => '', 'Colour' => '', 'cues' => []]));
    $song = $this->song->fresh();

    expect([$song->label, $song->rekordbox_comment, $song->color])->toBe([null, null, null])
        ->and(Cue::count())->toBe(0);
});

it('only fills in the year of discovery when it is missing', function () {
    $this->song->update(['discovered_year' => 2018]);

    $this->importer->import(collection());

    expect($this->song->fresh()->discovered_year)->toBe(2018);
});

it('leaves notes, energy and tags alone', function () {
    $this->song->update(['notes' => 'Mía', 'energy' => 4]);

    $this->importer->import(collection());

    expect($this->song->fresh()->notes)->toBe('Mía')
        ->and($this->song->fresh()->energy)->toBe(4);
});

it('adds no song: it counts and lists the tracks that are not in the library', function () {
    $others = array_map(fn (int $i): array => ['path' => "D:\\Otros\\Meridia - {$i}.mp3"], range(1, 12));

    $result = $this->importer->import(rekordboxXml([['path' => TRACK], ...$others, ['path' => TRACK, 'Label' => 'Repetida']]));

    expect(Song::count())->toBe(1)
        ->and($result->tracks)->toBe(14)
        ->and($result->matched)->toBe(1)
        ->and($result->unmatched)->toBe(12)
        ->and($result->unmatchedExamples)->toHaveCount(10)
        ->and($result->unmatchedExamples[0])->toBe('D:\Otros\Meridia - 1.mp3')
        // The second entry of a file already matched is ignored.
        ->and($this->song->fresh()->label)->toBeNull();
});

it('uses the XML of Ajustes and remembers the summary', function () {
    $settings = app(Settings::class);
    $settings->setRekordboxXml($file = collection());

    $this->travelTo('2026-12-11 10:00:00');
    $result = $this->importer->import();

    expect($result->file)->toBe($file)
        ->and($settings->lastRekordboxImport()['result'])->toEqual($result)
        ->and($settings->lastRekordboxImport()['at']->format('Y-m-d H:i'))->toBe('2026-12-11 10:00');
});

it('asks for an XML when none is chosen', function () {
    $this->importer->import();
})->throws(RuntimeException::class, 'No hay ningún XML de rekordbox elegido');

it('changes no song when the XML is broken halfway', function () {
    $file = temporaryFolder().DIRECTORY_SEPARATOR.'roto.xml';
    // One whole track, and then the file ends.
    file_put_contents($file, strstr(file_get_contents(collection()), '</COLLECTION>', true));

    expect(fn () => $this->importer->import($file))->toThrow(RuntimeException::class)
        ->and($this->song->fresh()->bpm)->toBe(172.0)
        ->and(app(Settings::class)->lastRekordboxImport())->toBeNull();
});
