<?php

namespace App\Filament\Resources;

use App\Models\Overview;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class OverviewResource extends Resource
{
    protected static ?string $model = Overview::class;

    protected static ?string $modelLabel = 'Übersichtsseite';

    protected static ?string $pluralModelLabel = 'Übersichtsseiten';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-group';

    protected static string|UnitEnum|null $navigationGroup = 'Struktur';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->label('Titel')->required()->maxLength(255),
            TextInput::make('path')->label('Pfad, z. B. verein')->required()->unique(ignoreRecord: true)
                ->regex('~^[a-z0-9/_-]+$~'),
            Select::make('type')->label('Zeigt')->options(Overview::TYPES)->default('category')->required()->live(),
            Select::make('category_id')->label('Kategorie')->relationship('category', 'title')->preload()
                ->visible(fn (Get $get) => $get('type') === 'category')->required(),
            TextInput::make('per_page')->label('Einträge pro Seite')->numeric()->minValue(1)->maxValue(100)->default(12)->required(),
            Toggle::make('is_published')->label('Veröffentlicht')->default(true),
            Textarea::make('intro')->label('Einleitung')->columnSpanFull(),
            Textarea::make('meta_description')->label('Beschreibung für Suchmaschinen')->maxLength(500)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('title')->label('Titel'),
            TextColumn::make('path')->label('Pfad'),
            TextColumn::make('type')->label('Zeigt')->formatStateUsing(fn (string $state) => Overview::TYPES[$state] ?? $state),
        ])->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => OverviewResource\Pages\ManageOverviews::route('/')];
    }
}
