<?php

namespace App\Filament\Resources\Playlists\Pages;

use App\Filament\Pages\GeneratePlaylist;
use App\Filament\Resources\Playlists\PlaylistResource;
use App\Models\Playlist;
use App\Services\PlaylistEditor;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * A playlist of the history (SPEC §5.7), read only: its songs as the .m3u8 lists them, and the
 * way to write the file again. To change it, save another one with the same name from Generar playlist.
 */
class ViewPlaylist extends Page
{
    use InteractsWithRecord;

    protected static string $resource = PlaylistResource::class;

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
    }

    public function getTitle(): string|Htmlable
    {
        return $this->playlist()->name;
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            View::make('filament.playlists.view')
                ->viewData(function (PlaylistEditor $editor): array {
                    $playlist = $this->playlist();
                    $duration = $editor->duration($playlist);

                    return [
                        'playlist' => $playlist,
                        'songs' => $playlist->songs()->limit(GeneratePlaylist::SHOWN)->get(),
                        'total' => $playlist->songs()->count(),
                        'seconds' => $duration['seconds'],
                        'unknown' => $duration['unknown'],
                        'shown' => GeneratePlaylist::SHOWN,
                    ];
                }),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            PlaylistResource::saveAction()->record($this->playlist()),
            PlaylistResource::downloadAction()->color('gray')->record($this->playlist()),
            Action::make('delete')
                ->label('Borrar')
                ->icon(Heroicon::OutlinedTrash)
                ->color('gray')
                ->requiresConfirmation()
                ->modalIconColor('danger')
                ->modalHeading('¿Borrar esta playlist?')
                ->modalDescription('Se borra de la app. Los temas y los .m3u8 que hayas guardado no se tocan.')
                ->modalSubmitActionLabel('Borrar')
                ->modalSubmitAction(fn (Action $action): Action => $action->color('danger'))
                ->action(function (): void {
                    $this->playlist()->delete();

                    Notification::make()->title('Playlist borrada')->success()->send();

                    $this->redirect(PlaylistResource::getUrl('index'));
                }),
        ];
    }

    private function playlist(): Playlist
    {
        /** @var Playlist */
        return $this->getRecord();
    }
}
