<?php

use App\Http\Controllers\SongAudioController;
use App\Http\Controllers\SongCoverController;
use App\Http\Controllers\SongPeaksController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Every page is served by the Filament panel (app/Providers/Filament/AppPanelProvider.php) from the root.
// Biblioteca is the root itself; this keeps the old /biblioteca address (and its filters) working.
Route::get('/biblioteca', fn (Request $request) => redirect('/'.($request->getQueryString() ? '?'.$request->getQueryString() : '')));

Route::get('/songs/{song}/audio', SongAudioController::class)->name('songs.audio');
Route::get('/songs/{song}/peaks', SongPeaksController::class)->name('songs.peaks');
Route::get('/songs/{song}/cover', SongCoverController::class)->name('songs.cover');
