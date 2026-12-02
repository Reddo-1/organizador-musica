<?php

use Illuminate\Support\Facades\Process;

beforeEach(function () {
    $this->file = temporaryFolder().DIRECTORY_SEPARATOR.'copia.sql';
    file_put_contents($this->file, '-- copia');
});

it('restores a copy into the database of the app after asking', function () {
    Process::fake();
    $database = config('database.connections.pgsql.database');

    $this->artisan('music:restore', ['file' => $this->file])
        ->expectsConfirmation("Esto sustituye TODO lo que hay en la base de datos «{$database}» por la copia. ¿Seguir?", 'yes')
        ->expectsOutputToContain("Copia restaurada en «{$database}»")
        ->assertSuccessful();

    Process::assertRan(fn ($process) => in_array('psql', $process->command, true) && in_array("--dbname={$database}", $process->command, true));
});

it('does nothing when the answer is no', function () {
    Process::fake();

    $this->artisan('music:restore', ['file' => $this->file])
        ->expectsConfirmation('Esto sustituye TODO lo que hay en la base de datos «'.config('database.connections.pgsql.database').'» por la copia. ¿Seguir?', 'no')
        ->assertSuccessful();

    Process::assertNothingRan();
});

it('restores into another database without asking when forced', function () {
    Process::fake();

    $this->artisan('music:restore', ['file' => $this->file, '--database' => 'otra_base', '--force' => true])
        ->expectsOutputToContain('Copia restaurada en «otra_base»')
        ->assertSuccessful();

    Process::assertRan(fn ($process) => in_array('--dbname=otra_base', $process->command, true));
});

it('says what went wrong and fails', function () {
    Process::fake(['*' => Process::result(errorOutput: 'FATAL: database "otra_base" does not exist', exitCode: 2)]);

    $this->artisan('music:restore', ['file' => $this->file, '--database' => 'otra_base', '--force' => true])
        ->expectsOutputToContain('No se pudo restaurar la copia: FATAL: database "otra_base" does not exist')
        ->assertFailed();
});

it('fails when the file does not exist', function () {
    Process::fake();

    $this->artisan('music:restore', ['file' => $this->file.'.no-existe', '--force' => true])
        ->expectsOutputToContain('No existe el archivo')
        ->assertFailed();

    Process::assertNothingRan();
});
