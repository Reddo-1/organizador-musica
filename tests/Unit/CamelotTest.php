<?php

use App\Support\Camelot;

it('turns the keys rekordbox writes into Camelot', function (string $key, string $camelot) {
    expect(Camelot::from($key))->toBe($camelot);
})->with([
    'already Camelot' => ['8A', '8A'],
    'padded and in lower case' => ['08b', '8B'],
    'A minor' => ['Am', '8A'],
    'C major' => ['C', '8B'],
    'F sharp minor' => ['F#m', '11A'],
    'D flat major' => ['Db', '3B'],
    'with music symbols' => ['B♭m', '3A'],
    'written out' => ['G minor', '6A'],
    'C flat minor wraps around' => ['Cbm', '10A'],
]);

it('leaves what it does not know as it is, and gives null for nothing', function () {
    expect(Camelot::from('Dorian'))->toBe('Dorian')
        ->and(Camelot::from('13A'))->toBe('13A')
        ->and(Camelot::from('  '))->toBeNull()
        ->and(Camelot::from(null))->toBeNull();
});
