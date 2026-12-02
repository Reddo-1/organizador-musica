<?php

return [
    'default_folder' => env('MUSIC_FOLDER') ?: 'C:\Users\Ricardo\Music\Musikote\DNB',
    'playlists_folder' => env('MUSIC_PLAYLISTS_FOLDER') ?: storage_path('app/playlists'),
    'default_genre' => 'Drum and Bass',
    'subfolder_as_subgenre' => true,
    'extensions' => ['mp3', 'aiff', 'aif', 'wav', 'flac', 'm4a', 'ogg'],
    'browser_playable' => ['mp3' => 'audio/mpeg', 'wav' => 'audio/wav', 'flac' => 'audio/flac',
        'm4a' => 'audio/mp4', 'ogg' => 'audio/ogg'],
    'ffmpeg' => env('FFMPEG_BINARY') ?: null, // ruta completa a ffmpeg.exe
    'tag_categories' => ['subgenre' => 'Subgénero', 'percussion' => 'Percusión'],
    'backups_to_keep' => 10,
    // The copies are made inside the PostgreSQL container of compose.yaml (pg_dump / psql through
    // docker exec). In WSL without Docker Desktop's integration the program is docker.exe.
    'docker_binary' => env('DOCKER_BINARY') ?: 'docker',
    'db_container' => env('DB_CONTAINER') ?: 'organizador-db',
    // Inside WSL, stored Windows paths (C:\...) are read from /mnt/c/... Detected on its own;
    // MUSIC_WSL=true/false forces it.
    'wsl' => env('MUSIC_WSL'),
];
