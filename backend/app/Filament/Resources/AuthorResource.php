<?php

namespace App\Filament\Resources;

use App\Models\Author;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class AuthorResource extends Resource
{
    protected static ?string $model = Author::class;

    protected static ?string $modelLabel = 'Autor';

    protected static ?string $pluralModelLabel = 'Autoren';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user';

    protected static string|UnitEnum|null $navigationGroup = 'Struktur';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('display_name')->label('Anzeigename')->required()->maxLength(255),
            TextInput::make('email')->label('E-Mail (nur intern)')->email(),
            Textarea::make('bio')->label('Kurzbeschreibung')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('display_name')->label('Anzeigename')->searchable(),
            TextColumn::make('articles_count')->label('Artikel')->counts('articles'),
        ])->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => AuthorResource\Pages\ManageAuthors::route('/')];
    }
}
