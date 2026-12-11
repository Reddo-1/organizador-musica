@php
    /** @var list<array{name: string, path: string}> $folders */
    /** @var list<array{name: string, path: string}> $files */
    /** @var bool $hasParent */
    use App\Support\PathHtml;

    $wanted = implode(', ', array_map(fn (string $extension): string => ".{$extension}", $extensions));
@endphp

<div class="app-picker">
    <div class="app-picker-bar">
        <button type="button" class="app-picker-up" wire:click="up" @disabled(! $hasParent) aria-label="Subir a la carpeta de arriba" title="Subir">
            <x-filament::icon icon="heroicon-m-arrow-up" class="app-listen-icon" />
        </button>
        <p class="app-picker-path">
            @if ($path === null)
                Unidades de este PC
            @else
                {{-- Truncated in the middle: the drive and the last folder are what tell where you are. --}}
                {!! PathHtml::render($path, 'app-path-block') !!}
            @endif
        </p>
        @if ($hasParent)
            <button type="button" class="app-picker-drives" wire:click="drives">Unidades</button>
        @endif
    </div>

    <ul class="app-picker-list" wire:loading.class="app-picker-loading">
        @foreach ($folders as $folder)
            <li wire:key="folder-{{ md5($folder['path']) }}">
                <button type="button" class="app-picker-item" wire:click="open(@js($folder['path']))">
                    <x-filament::icon :icon="$hasParent ? 'heroicon-o-folder' : 'heroicon-o-server'" class="app-picker-icon" />
                    <span class="app-picker-name">{{ $folder['name'] }}</span>
                    <x-filament::icon icon="heroicon-m-chevron-right" class="app-picker-chevron" />
                </button>
            </li>
        @endforeach

        @foreach ($files as $file)
            <li wire:key="file-{{ md5($file['path']) }}">
                <button type="button" class="app-picker-item app-picker-file" wire:click="pick(@js($file['path']))">
                    <x-filament::icon icon="heroicon-o-document-text" class="app-picker-icon" />
                    <span class="app-picker-name">{{ $file['name'] }}</span>
                </button>
            </li>
        @endforeach

        @if ($folders === [] && $files === [])
            <li class="app-empty-line">
                @if (! $hasParent)
                    No se encuentra ninguna unidad.
                @else
                    {{ $extensions === [] ? 'Esta carpeta no tiene subcarpetas.' : "Aquí no hay carpetas ni archivos {$wanted}." }}
                @endif
            </li>
        @endif
    </ul>

    <div class="app-picker-foot">
        @if ($extensions === [])
            <x-filament::button wire:click="choose" :disabled="! $hasParent" icon="heroicon-o-check">
                Elegir esta carpeta
            </x-filament::button>
            <span class="app-picker-hint">Entra con un clic en la carpeta y pulsa «Elegir esta carpeta».</span>
        @else
            <span class="app-picker-hint">Entra en la carpeta y haz clic en el archivo {{ $wanted }}.</span>
        @endif
    </div>
</div>
