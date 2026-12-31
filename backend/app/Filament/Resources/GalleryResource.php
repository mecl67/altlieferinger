<?php

namespace App\Filament\Resources;

use App\Filament\Fields;
use App\Models\Gallery;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class GalleryResource extends Resource
{
    protected static ?string $model = Gallery::class;

    protected static ?string $modelLabel = 'Galerie';

    protected static ?string $pluralModelLabel = 'Galerien';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-photo';

    protected static string|UnitEnum|null $navigationGroup = 'Bilder';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->label('Titel')->required()->maxLength(500),
            TextInput::make('path')->label('Ordner unter images/')->required()->maxLength(255)->unique(ignoreRecord: true)
                ->regex('~^(?!.*\.\.)[^\\\\{},]+$~')->helperText('Beispiel: Altlieferingertage/2026')->disabledOn('edit'),
            Fields::slug()->helperText('Leer lassen für automatische Vergabe.'),
            DatePicker::make('taken_on')->label('Datum'),
            Select::make('article_id')->label('Zugehöriger Artikel')->relationship('article', 'title')->searchable(),
            Toggle::make('is_published')->label('Veröffentlicht')->default(true),
            Textarea::make('description')->label('Beschreibung')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('taken_on', 'desc')
            ->columns([
                TextColumn::make('id')->label('Einbinden mit')->formatStateUsing(fn (int $state) => "[[galerie:{$state}]]")->copyable()
                    ->copyableState(fn (int $state) => "[[galerie:{$state}]]"),
                TextColumn::make('title')->label('Titel')->searchable()->limit(60),
                TextColumn::make('path')->label('Ordner')->searchable(),
                TextColumn::make('images_count')->label('Bilder')->counts('images'),
                TextColumn::make('taken_on')->label('Datum')->date('d.m.Y')->sortable(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [GalleryResource\ImagesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => GalleryResource\Pages\ListGalleries::route('/'),
            'create' => GalleryResource\Pages\CreateGallery::route('/create'),
            'edit' => GalleryResource\Pages\EditGallery::route('/{record}/edit'),
        ];
    }
}
