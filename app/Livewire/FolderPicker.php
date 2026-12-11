<?php

namespace App\Livewire;

use App\Services\FolderBrowser;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The folder browser inside the «Elegir carpeta» modal: opens on the folder already written in the
 * field (or the nearest one that exists), goes into subfolders and up, and hands the chosen path
 * back to the page as the "folder-picked" event. Given extensions, it lists those files too and
 * what it hands back is the one clicked.
 */
class FolderPicker extends Component
{
    /** The state path of the field to fill, like "data.music_folder". */
    #[Locked]
    public string $target;

    /** @var list<string> Extensions of the files to choose from; none picks a folder. */
    #[Locked]
    public array $extensions = [];

    /** The folder on screen; null lists the drives. */
    public ?string $path = null;

    /** @param  list<string>  $extensions */
    public function mount(string $target, ?string $start, FolderBrowser $browser, array $extensions = []): void
    {
        $this->target = $target;
        $this->extensions = $extensions;
        $start = trim((string) $start);

        while ($start !== '' && ! $browser->exists($start)) {
            $start = (string) $browser->parent($start);
        }

        $this->path = $start !== '' ? $start : null;
    }

    public function open(string $path, FolderBrowser $browser): void
    {
        if ($browser->exists($path)) {
            $this->path = $path;
        }
    }

    public function up(FolderBrowser $browser): void
    {
        $this->path = $this->path === null ? null : $browser->parent($this->path);
    }

    public function drives(): void
    {
        $this->path = null;
    }

    public function choose(): void
    {
        if ($this->path !== null && $this->extensions === []) {
            $this->dispatch('folder-picked', target: $this->target, path: $this->path);
        }
    }

    public function pick(string $file, FolderBrowser $browser): void
    {
        if (in_array($file, array_column($this->files($browser), 'path'), true)) {
            $this->dispatch('folder-picked', target: $this->target, path: $file);
        }
    }

    /** @return list<array{name: string, path: string}> */
    private function files(FolderBrowser $browser): array
    {
        return $this->path === null || $this->extensions === [] ? [] : $browser->files($this->path, $this->extensions);
    }

    public function render(FolderBrowser $browser): View
    {
        return view('livewire.folder-picker', [
            'folders' => $this->path === null ? $browser->roots() : $browser->children($this->path),
            'files' => $this->files($browser),
            'hasParent' => $this->path !== null,
        ]);
    }
}
