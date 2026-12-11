<?php

namespace App\Filament\Pages;

use App\Data\PresetExport;
use App\Enums\RekordboxColor;
use App\Enums\SetRole;
use App\Models\FilterPreset;
use App\Models\Genre;
use App\Models\Playlist;
use App\Models\Song;
use App\Models\Tag;
use App\Services\FilterPresets;
use App\Services\M3u8Exporter;
use App\Services\PlaylistEditor;
use App\Services\PlaylistGenerator;
use App\Services\PresetExporter;
use App\Services\Settings;
use App\Services\SongFilter;
use App\Support\NameKey;
use App\Support\Palette;
use App\Support\Plural;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Slider;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Size;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Session;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Filters with a live result and its export for rekordbox (SPEC §5.7): the songs the filters leave,
 * by artist and title, saved or downloaded as a .m3u8; presets of filters, and "Exportar todas",
 * which writes one .m3u8 per saved preset. Nothing here arranges a set by hand.
 */
class GeneratePlaylist extends Page
{
    /** How many songs the result lists at most; the .m3u8 always carries all of them. */
    public const SHOWN = 100;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static ?string $navigationLabel = 'Generar playlist';

    protected static ?string $title = 'Generar playlist';

    protected static ?string $slug = 'generar';

    protected static ?int $navigationSort = 3;

    /** The filters; kept in the session between visits. */
    #[Session]
    public ?array $data = [];

    /** The name of the .m3u8. Empty means the default one ("Playlist 2026-12-02"), which is the placeholder. */
    #[Session]
    public string $playlistName = '';

    /** Where the .m3u8 was saved, until the filters change. */
    public ?string $savedPath = null;

    public ?int $preset = null;

    /** @var array{key: string, preview: array{songs: Collection<int, Song>, total: int, seconds: float, unknown: int}, library: int}|null */
    private ?array $overview = null;

    public function mount(): void
    {
        $this->form->fill($this->withDefaults($this->data ?? []));
    }

    public function form(Schema $schema): Schema
    {
        $bounds = app(SongFilter::class)->bounds();

        return $schema
            ->components([
                View::make('filament.pages.generate.counter')
                    ->viewData(fn (): array => $this->counter()),
                Section::make('Filtros')
                    ->compact()
                    ->schema([
                        Select::make('genres')
                            ->label('Género')
                            ->multiple()
                            ->options(fn (): array => Genre::query()->orderBy('name')->pluck('name', 'id')->all())
                            ->placeholder('Todos')
                            ->live(),
                        ToggleButtons::make('roles')
                            ->label('Rol en el set')
                            ->multiple()
                            ->options(SetRole::options())
                            ->colors(collect(SetRole::cases())->mapWithKeys(fn (SetRole $role): array => [$role->value => $role->getColor()])->all())
                            ->inline()
                            ->live(),
                        ToggleButtons::make('colors')
                            ->label('Color')
                            ->multiple()
                            ->options([...RekordboxColor::options(), SongFilter::NO_COLOR => 'Sin color'])
                            ->colors(collect(RekordboxColor::cases())
                                ->mapWithKeys(fn (RekordboxColor $color): array => [$color->value => Palette::rekordbox($color)])
                                ->put(SongFilter::NO_COLOR, 'gray')
                                ->all())
                            ->inline()
                            ->live(),
                        ...$this->tagFields(),
                        Grid::make(1)->schema([
                            $this->range('energy', 'Energía', [1, 5]),
                            $this->range('song_year', 'Año de la canción', $bounds['song_year']),
                            $this->range('discovered_year', 'Año de descubrimiento', $bounds['discovered_year']),
                            $this->range('bpm', 'BPM', $bounds['bpm'] ? [floor($bounds['bpm'][0]), ceil($bounds['bpm'][1])] : null),
                        ]),
                        Toggle::make('include_missing')
                            ->label('Incluir temas cuyo archivo falta')
                            ->live(),
                    ]),
            ])
            ->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'xl' => 12])->extraAttributes(['class' => 'app-generate'])->schema([
                Group::make([
                    View::make('filament.pages.generate.presets')
                        ->viewData(fn (FilterPresets $presets): array => ['options' => $presets->options()]),
                    EmbeddedSchema::make('form'),
                ])->columnSpan(['default' => 1, 'xl' => 5]),
                Group::make([
                    View::make('filament.pages.generate.results')
                        ->viewData(fn (): array => $this->results()),
                ])->columnSpan(['default' => 1, 'xl' => 7]),
            ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportAll')
                ->label('Exportar todas')
                ->icon(Heroicon::OutlinedArrowDownOnSquareStack)
                ->color('gray')
                ->visible(fn (): bool => FilterPreset::query()->exists())
                ->requiresConfirmation()
                ->modalHeading('Exportar todos los filtros guardados')
                ->modalDescription(fn (Settings $settings): string => 'Se escribe un .m3u8 por cada filtro guardado ('
                    .Plural::of(FilterPreset::query()->count(), 'filtro', 'filtros').') en '.$settings->playlistsFolder()
                    .'. Si ya hay un archivo con el mismo nombre, se sustituye; no se borra ningún otro. Un filtro sin temas no escribe archivo.')
                ->modalSubmitActionLabel('Exportar')
                ->action(fn (PresetExporter $exporter) => $this->notifyExport($exporter->exportAll())),
        ];
    }

    /** Saves the .m3u8 in the playlists folder, and the playlist in the history. */
    public function saveM3u8(PlaylistGenerator $generator, PlaylistEditor $editor): void
    {
        $playlist = $this->keep($generator);

        if ($playlist === null) {
            return;
        }

        try {
            $this->savedPath = $editor->export($playlist);
        } catch (RuntimeException $exception) {
            Notification::make()->title('No se pudo guardar el .m3u8')->body($exception->getMessage())->danger()->persistent()->send();

            return;
        }

        Notification::make()->title('Playlist guardada')->body($this->savedPath)->success()->send();
    }

    /** Downloads the .m3u8, and saves the playlist in the history. */
    public function downloadM3u8(PlaylistGenerator $generator, PlaylistEditor $editor): ?StreamedResponse
    {
        $playlist = $this->keep($generator);

        if ($playlist === null) {
            return null;
        }

        $content = $editor->m3u8($playlist);

        return response()->streamDownload(
            function () use ($content): void {
                echo $content;
            },
            M3u8Exporter::fileName($playlist->name),
            ['Content-Type' => 'audio/x-mpegurl; charset=UTF-8'],
        );
    }

    /** Choosing a preset loads its filters, and its name is the one the .m3u8 gets. */
    public function updatedPreset(FilterPresets $presets): void
    {
        $this->savedPath = null;

        if ($this->preset === null) {
            return;
        }

        $this->form->fill($this->withDefaults($presets->load($this->preset)));
        $this->playlistName = $presets->options()[$this->preset] ?? $this->playlistName;
    }

    /**
     * A filter changed by hand: the filters are no longer the loaded preset, so the selector goes
     * back to empty and choosing that preset loads it again (a select does not fire for the
     * option it already shows). What was saved no longer matches what the list shows.
     */
    public function updatedData(): void
    {
        $this->preset = null;
        $this->savedPath = null;
    }

    public function savePresetAction(): Action
    {
        return Action::make('savePreset')
            ->label('Guardar filtros')
            ->icon(Heroicon::OutlinedBookmark)
            ->color('gray')
            ->size('sm')
            ->modalHeading('Guardar los filtros como preset')
            ->modalWidth('md')
            ->modalSubmitActionLabel('Guardar')
            ->fillForm(fn (FilterPresets $presets): array => ['name' => $this->preset ? ($presets->options()[$this->preset] ?? '') : ''])
            ->schema([
                TextInput::make('name')
                    ->label('Nombre')
                    ->helperText('Si ya hay un preset con este nombre, se sustituye.')
                    ->required()
                    ->maxLength(100),
            ])
            ->action(function (array $data, FilterPresets $presets): void {
                $filters = SongFilter::normalize($this->form->getRawState());
                $this->preset = $presets->save($data['name'], $filters)->id;

                Notification::make()->title('Preset guardado')->success()->send();
            });
    }

    public function deletePresetAction(): Action
    {
        return Action::make('deletePreset')
            ->label('Borrar preset')
            ->icon(Heroicon::OutlinedTrash)
            ->iconButton()
            ->tooltip('Borrar este preset')
            ->color('gray')
            ->visible(fn (): bool => $this->preset !== null)
            ->requiresConfirmation()
            ->modalHeading('¿Borrar este preset?')
            ->modalDescription('Solo se borra el preset; los filtros que tienes puestos no cambian.')
            ->modalSubmitActionLabel('Borrar')
            ->action(function (FilterPresets $presets): void {
                $presets->delete($this->preset);
                $this->preset = null;

                Notification::make()->title('Preset borrado')->success()->send();
            });
    }

    /**
     * Keeps what the filters leave in the history of Playlists, under the name given (the same name
     * brings the playlist up to date), and returns it; null when no song is left to keep.
     */
    private function keep(PlaylistGenerator $generator): ?Playlist
    {
        if ($this->overview()['preview']['total'] === 0) {
            Notification::make()->title('Ningún tema cumple los filtros')->warning()->send();

            return null;
        }

        return $generator->generate(
            NameKey::clean($this->playlistName) ?: PlaylistGenerator::defaultName(),
            $this->data ?? [],
        );
    }

    private function notifyExport(PresetExport $result): void
    {
        $lines = [];

        if ($result->saved !== []) {
            $lines[] = "En {$result->folder}";
        }

        if ($result->empty !== []) {
            $lines[] = 'Sin temas, sin archivo: '.implode(', ', $result->empty).'.';
        }

        foreach ($result->failed as $failure) {
            $lines[] = "No se pudo escribir «{$failure['preset']}»: {$failure['message']}";
        }

        $notification = Notification::make()
            ->title($result->saved === []
                ? 'No se escribió ningún archivo'
                : Plural::of(count($result->saved), 'playlist exportada', 'playlists exportadas'))
            ->body(new HtmlString(collect($lines)->map(fn (string $line): string => e($line))->implode('<br>')));

        if ($result->saved !== [] && $result->failed === []) {
            $notification->success();
        } else {
            $notification->warning()->persistent();
        }

        $notification->send();
    }

    /** @return array{matching: int, total: int} */
    private function counter(): array
    {
        $overview = $this->overview();

        return ['matching' => $overview['preview']['total'], 'total' => $overview['library']];
    }

    /** @return array<string, mixed> */
    private function results(): array
    {
        $overview = $this->overview();

        return [
            ...$overview['preview'],
            'library' => $overview['library'],
            'shown' => self::SHOWN,
            'defaultName' => PlaylistGenerator::defaultName(),
            'savedPath' => $this->savedPath,
        ];
    }

    /**
     * What the current filters leave, asked once per request: the count above the filters and the
     * list beside them come from the same query.
     *
     * @return array{key: string, preview: array{songs: Collection<int, Song>, total: int, seconds: float, unknown: int}, library: int}
     */
    private function overview(): array
    {
        $key = (string) json_encode($this->data);

        if (($this->overview['key'] ?? null) !== $key) {
            $this->overview = [
                'key' => $key,
                'preview' => app(PlaylistGenerator::class)->preview($this->data ?? [], self::SHOWN),
                'library' => Song::count(),
            ];
        }

        return $this->overview;
    }

    /** @return array<string, mixed> */
    private function defaults(): array
    {
        $bounds = app(SongFilter::class)->bounds();
        $tags = collect(config('music.tag_categories'))
            ->map(fn (): array => ['include' => [], 'mode' => SongFilter::ANY, 'exclude' => []])
            ->all();

        return [
            'genres' => [],
            'roles' => [],
            'colors' => [],
            'tags' => $tags,
            'energy' => [1, 5],
            'song_year' => $bounds['song_year'],
            'discovered_year' => $bounds['discovered_year'],
            'bpm' => $bounds['bpm'] ? [floor($bounds['bpm'][0]), ceil($bounds['bpm'][1])] : null,
            'include_missing' => false,
        ];
    }

    /**
     * The defaults overlaid with stored filters (session or preset). A stored range is fitted to
     * the library as it is now: one saved before there was data, or out of the current bounds,
     * would leave its slider without handles.
     *
     * @return array<string, mixed>
     */
    private function withDefaults(array ...$layers): array
    {
        $defaults = $this->defaults();
        $state = array_replace_recursive($defaults, ...$layers);

        foreach (SongFilter::RANGES as $field) {
            $state[$field] = $this->fitRange($state[$field] ?? null, $defaults[$field]);
        }

        return $state;
    }

    /**
     * @param  array{0: float|int, 1: float|int}|null  $bounds
     * @return array{0: float|int, 1: float|int}|null
     */
    private function fitRange(mixed $range, ?array $bounds): ?array
    {
        $range = array_values((array) $range);

        if ($bounds === null || count($range) !== 2 || ! is_numeric($range[0]) || ! is_numeric($range[1])) {
            return $bounds;
        }

        $low = max(min($range[0], $range[1]), $bounds[0]);
        $high = min(max($range[0], $range[1]), $bounds[1]);

        return $low <= $high ? [$low, $high] : $bounds;
    }

    /** @return list<Fieldset> One include / mode / exclude block per tag category. */
    private function tagFields(): array
    {
        return collect(config('music.tag_categories'))
            ->map(function (string $label, string $category): Fieldset {
                $options = fn (): array => Tag::query()->where('category', $category)->orderBy('name')->pluck('name', 'id')->all();

                return Fieldset::make($label)
                    ->extraAttributes(['class' => 'app-tagfilter'])
                    ->columns(['default' => 2])
                    ->schema([
                        Select::make("tags.{$category}.include")
                            ->label('Incluir')
                            ->multiple()
                            ->searchable()
                            ->options($options)
                            ->placeholder('Cualquiera')
                            ->live(),
                        Select::make("tags.{$category}.exclude")
                            ->label('Excluir')
                            ->multiple()
                            ->searchable()
                            ->options($options)
                            ->placeholder('Ninguna')
                            ->live(),
                        ToggleButtons::make("tags.{$category}.mode")
                            ->label('Si incluyes varias')
                            ->hintIcon(Heroicon::OutlinedQuestionMarkCircle, 'Alguna: el tema tiene al menos una de las etiquetas incluidas. Todas: las tiene todas.')
                            ->options([SongFilter::ANY => 'Alguna', SongFilter::ALL => 'Todas'])
                            ->grouped()
                            ->size(Size::Small)
                            ->inlineLabel()
                            ->live()
                            ->columnSpanFull(),
                    ]);
            })
            ->values()
            ->all();
    }

    /** @param  array{0: float|int, 1: float|int}|null  $bounds */
    private function range(string $field, string $label, ?array $bounds): Slider|Text
    {
        if ($bounds === null || $bounds[0] >= $bounds[1]) {
            return Text::make("{$label}: sin datos suficientes en la biblioteca para filtrar.")
                ->color('gray');
        }

        return Slider::make($field)
            ->label($label)
            ->range(minValue: $bounds[0], maxValue: $bounds[1])
            ->step(1)
            ->fillTrack([false, true, false])
            ->tooltips()
            ->markAsRequired(false)
            ->live();
    }
}
