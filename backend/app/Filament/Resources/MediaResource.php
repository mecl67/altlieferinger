<?php

namespace App\Filament\Resources;

use App\Filament\Fields;
use App\Models\Media;
use App\Services\ImageStore;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class MediaResource extends Resource
{
    protected static ?string $model = Media::class;

    protected static ?string $modelLabel = 'Bild';

    protected static ?string $pluralModelLabel = 'Mediathek';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-camera';

    protected static string|UnitEnum|null $navigationGroup = 'Bilder';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            ...Fields::mediaForm(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            ImageColumn::make('vorschau')->label('')->state(fn ($record) => app(ImageStore::class)->thumbUrl($record->path)),
            TextColumn::make('path')->label('Datei')->searchable(),
            TextColumn::make('alt')->label('Bildbeschreibung')->searchable(),
        ])->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => MediaResource\Pages\ManageMedia::route('/')];
    }
}
