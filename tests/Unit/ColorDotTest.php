<?php

use App\Enums\RekordboxColor;
use App\Support\ColorDot;
use App\Support\Palette;

it('has a registered colour for each of the track colours of rekordbox', function () {
    foreach (RekordboxColor::cases() as $color) {
        expect(Palette::filamentColors())->toHaveKey(Palette::rekordbox($color));
    }
});

it('draws a named dot, and nothing without a colour', function () {
    expect((string) ColorDot::render(RekordboxColor::Aqua))
        ->toContain('app-dot fi-color fi-color-cyan')
        ->toContain('aria-label="Color turquesa"')
        ->and((string) ColorDot::render(null))->toBe('');
});
