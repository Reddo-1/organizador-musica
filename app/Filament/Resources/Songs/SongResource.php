<?php

namespace App\Filament\Resources\Songs;

use App\Filament\Resources\Songs\Pages\EditSong;
use App\Filament\Resources\Songs\Pages\ListSongs;
use App\Filament\Resources\Songs\Schemas\SongForm;
use App\Filament\Resources\Songs\Tables\SongsTable;
use App\Models\Song;
use BackedEnum;
use Filament\Panel;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Biblioteca (SPEC §5.6), the home page of the app (SPEC §6): its list is served at the root.
 * Songs only come in by scanning, so there is no create page.
 */
class SongResource extends Resource
{
    protected static ?string $model = Song::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMusicalNote;

    protected static ?string $navigationLabel = 'Biblioteca';

    protected static ?string $modelLabel = 'tema';

    protected static ?string $pluralModelLabel = 'temas';

    protected static ?string $slug = 'biblioteca';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return SongForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SongsTable::configure($table);
    }

    /** No "biblioteca" before the pages: the list is the root of the app, and only the editor keeps the slug. */
    public static function getRoutePrefix(Panel $panel): string
    {
        return '';
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSongs::route('/'),
            'edit' => EditSong::route('/biblioteca/{record}/edit'),
        ];
    }

    /** @return list<string> */
    public static function getGloballySearchableAttributes(): array
    {
        return ['title', 'artist'];
    }

    public static function getGlobalSearchResultTitle(Model $record): string
    {
        /** @var Song $record */
        return $record->displayName();
    }

    /** As in the table of the library: without accents or capitals (see Song::matchingText()). */
    protected static function applyGlobalSearchAttributeConstraints(Builder $query, string $search): void
    {
        $query->matchingText($search, static::getGloballySearchableAttributes());
    }
}
