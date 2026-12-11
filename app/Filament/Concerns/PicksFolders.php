<?php

namespace App\Filament\Concerns;

use App\Livewire\FolderPicker;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;

/**
 * A folder button next to a path field: it opens the FolderPicker and writes the chosen folder (or
 * file) in the field. The page lists in pickableFolders() the fields it may fill.
 */
trait PicksFolders
{
    /** @return list<string> State paths like "data.music_folder". */
    abstract protected function pickableFolders(): array;

    public static function pickFolderAction(string $target): Action
    {
        return self::pickerAction('pickFolder', 'Elegir carpeta', 'Elegir la carpeta en el disco', $target);
    }

    /** The same browser, which also lists the files with these extensions and hands back one. */
    public static function pickFileAction(string $target, string ...$extensions): Action
    {
        return self::pickerAction('pickFile', 'Elegir archivo', 'Elegir el archivo en el disco', $target, $extensions);
    }

    /** @param  array<int, string>  $extensions  None picks a folder. */
    private static function pickerAction(string $name, string $label, string $tooltip, string $target, array $extensions = []): Action
    {
        return Action::make($name)
            ->label($label)
            ->icon(Heroicon::OutlinedFolderOpen)
            ->tooltip($tooltip)
            ->modalHeading($label)
            ->modalWidth('2xl')
            ->modalContent(fn (?string $state): View => view('filament.folder-picker', [
                'picker' => FolderPicker::class,
                'start' => $state,
                'target' => $target,
                'extensions' => array_values($extensions),
            ]))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Cancelar');
    }

    #[On('folder-picked')]
    public function folderPicked(string $target, string $path): void
    {
        if (! in_array($target, $this->pickableFolders(), true)) {
            return;
        }

        data_set($this, $target, $path);
        $this->unmountAction();
    }
}
