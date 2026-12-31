<?php

namespace App\Filament\Resources;

use App\Models\Menu;
use App\Models\MenuItem;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class MenuResource extends Resource
{
    protected static ?string $model = Menu::class;

    protected static ?string $modelLabel = 'Menü';

    protected static ?string $pluralModelLabel = 'Menüs';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-bars-3';

    protected static string|UnitEnum|null $navigationGroup = 'Struktur';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Name')->required()->maxLength(255),
            TextInput::make('key')->label('Schlüssel (main, footer …)')->required()->alphaDash()->unique(ignoreRecord: true),
            self::items('rootItems', 'Menüpunkte')->columnSpanFull()
                ->schema([...self::itemFields(), self::items('children', 'Unterpunkte')->schema(self::itemFields())->columnSpanFull()]),
        ]);
    }

    private static function items(string $relation, string $label): Repeater
    {
        return Repeater::make($relation)->label($label)->relationship()->orderColumn('position')
            ->columns(2)->defaultItems(0)->collapsed()->addActionLabel($label.' hinzufügen')
            ->itemLabel(fn (array $state) => $state['label'] ?? null);
    }

    private static function itemFields(): array
    {
        return [
            TextInput::make('label')->label('Text')->required()->maxLength(255),
            Select::make('type')->label('Ziel')->options(MenuItem::TYPES)->default('overview')->required()->live(),
            Select::make('overview_id')->label('Übersichtsseite')->relationship('overview', 'title')->preload()->searchable()
                ->visible(fn (Get $get) => $get('type') === 'overview')->required(),
            Select::make('article_id')->label('Artikel')->relationship('article', 'title')->searchable()
                ->visible(fn (Get $get) => $get('type') === 'article')->required(),
            TextInput::make('url')->label('Adresse')->url()->maxLength(1000)
                ->visible(fn (Get $get) => $get('type') === 'url')->required(),
            Toggle::make('new_tab')->label('In neuem Tab öffnen'),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([TextColumn::make('name')->label('Name'), TextColumn::make('key')->label('Schlüssel')])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => MenuResource\Pages\ListMenus::route('/'),
            'create' => MenuResource\Pages\CreateMenu::route('/create'),
            'edit' => MenuResource\Pages\EditMenu::route('/{record}/edit'),
        ];
    }
}
