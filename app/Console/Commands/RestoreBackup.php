<?php

namespace App\Console\Commands;

use App\Services\BackupManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class RestoreBackup extends Command
{
    protected $signature = 'music:restore
        {file : Ruta de la copia (.sql) de storage/app/backups, o de otro PC}
        {--database= : Base de datos que se sustituye, que ya existe y puede estar vacía (por defecto, la de la app)}
        {--force : No pedir confirmación}';

    protected $description = 'Sustituye todo lo que hay en la base de datos por una copia de seguridad';

    public function handle(BackupManager $backups): int
    {
        $database = $this->option('database') ?: DB::connection()->getDatabaseName();

        if (! $this->option('force') && ! $this->confirm("Esto sustituye TODO lo que hay en la base de datos «{$database}» por la copia. ¿Seguir?", false)) {
            return self::SUCCESS;
        }

        try {
            $backups->restore($this->argument('file'), $this->option('database') ?: null);
        } catch (RuntimeException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info("Copia restaurada en «{$database}». Si es de una versión anterior de la app, ejecuta php artisan migrate.");

        return self::SUCCESS;
    }
}
