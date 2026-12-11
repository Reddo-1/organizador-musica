<?php

namespace App\Console\Commands;

use App\Services\RekordboxImporter;
use Illuminate\Console\Command;
use RuntimeException;

class ImportRekordbox extends Command
{
    protected $signature = 'music:import-rekordbox {path? : XML de la colección exportado de rekordbox; sin él, el de Ajustes}';

    protected $description = 'Importa los datos de rekordbox (BPM, key, cues, sello, color…) en los temas, emparejando por ruta';

    public function handle(RekordboxImporter $importer): int
    {
        try {
            $result = $importer->import($this->argument('path'));
        } catch (RuntimeException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info('Importados los datos de rekordbox');
        $this->components->twoColumnDetail('Pistas en el XML', (string) $result->tracks);
        $this->components->twoColumnDetail('Temas emparejados', (string) $result->matched);
        $this->components->twoColumnDetail('BPM cambiados', (string) $result->bpmReplaced);
        $this->components->twoColumnDetail('Keys cambiadas', (string) $result->keyReplaced);
        $this->components->twoColumnDetail('BPM corregidos a mano que se quedan', (string) $result->bpmKept);
        $this->components->twoColumnDetail('Keys corregidas a mano que se quedan', (string) $result->keyKept);
        $this->components->twoColumnDetail('Cues', (string) $result->cues);
        $this->components->twoColumnDetail('Pistas que no están en la biblioteca', (string) $result->unmatched);

        foreach ($result->unmatchedExamples as $path) {
            $this->line("  {$path}");
        }

        return self::SUCCESS;
    }
}
