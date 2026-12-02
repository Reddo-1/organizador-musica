<?php

use Illuminate\Support\Facades\DB;

// What the migration enable_postgres_features gives the app (SPEC §8, Fase 8).

it('removes accents with unaccent', function () {
    expect(DB::selectOne("select unaccent('Canción de cuña, Ñandú') as plain")->plain)->toBe('Cancion de cuna, Nandu');
});

it('measures how alike two titles are with pg_trgm', function () {
    $alike = DB::selectOne("select similarity('Sundown', 'Sundown (VIP)') as score")->score;
    $different = DB::selectOne("select similarity('Sundown', 'Niebla') as score")->score;

    expect($alike)->toBeGreaterThan(0.4)->and($different)->toBeLessThan(0.1);
});

it('compares names with the ICU collation, which ignores case and accents', function () {
    $equal = fn (string $a, string $b): bool => DB::selectOne('select ? collate und_ci_ai = ? as equal', [$a, $b])->equal;

    expect($equal('Neurofunk', 'neurofunk'))->toBeTrue()
        ->and($equal('Canción', 'CANCION'))->toBeTrue()
        ->and($equal('Neurofunk', 'Neuro funk'))->toBeFalse();
});
