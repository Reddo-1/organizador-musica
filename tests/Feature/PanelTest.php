<?php

use Filament\Enums\ThemeMode;
use Filament\Facades\Filament;
use Filament\Support\Colors\Color;

it('serves the panel at the root, on Biblioteca, without asking for a login', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Biblioteca');

    $this->get('/login')->assertNotFound();
});

it('opens every section of the navigation', function (string $path, string $title) {
    $this->get($path)->assertOk()->assertSee($title);
})->with([
    ['/', 'Biblioteca'],
    ['/clasificar', 'Clasificar'],
    ['/generar', 'Generar playlist'],
    ['/playlists', 'Playlists'],
    ['/escanear', 'Escanear'],
    ['/etiquetas', 'Etiquetas'],
    ['/ajustes', 'Ajustes'],
]);

it('lists the navigation in the order of the spec', function () {
    $this->get('/')->assertSeeInOrder([
        'Biblioteca', 'Clasificar', 'Generar playlist', 'Playlists', 'Escanear', 'Etiquetas', 'Ajustes',
    ]);
});

it('keeps the old address of Biblioteca working, with its filters', function () {
    $this->get('/biblioteca')->assertRedirect('/');

    $location = $this->get('/biblioteca?filters[genre_id][values][0]=3')->assertRedirect()->headers->get('Location');

    expect(urldecode($location))->toStartWith(url('/'))->toEndWith('?filters[genre_id][values][0]=3');
});

it('defaults to dark mode with violet as the primary colour', function () {
    $panel = Filament::getPanel('app');

    expect($panel->getDefaultThemeMode())->toBe(ThemeMode::Dark)
        ->and($panel->getColors()['primary'])->toBe(Color::Violet)
        ->and($panel->hasLogin())->toBeFalse();
});

it('renders the interface in Spanish', function () {
    expect(app()->getLocale())->toBe('es');

    $this->get('/')->assertSee('lang="es"', escape: false);
});
