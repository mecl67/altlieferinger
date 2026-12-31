<?php

namespace App\Filament\Resources;

use App\Filament\Fields;
use App\Models\Event;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class EventResource extends Resource
{
    protected static ?string $model = Event::class;

    protected static ?string $modelLabel = 'Termin';

    protected static ?string $pluralModelLabel = 'Termine';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-list-bullet';

    protected static string|UnitEnum|null $navigationGroup = 'Inhalte';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Termin')->columns(2)->columnSpanFull()->schema([
                TextInput::make('name')->label('Name')->required()->maxLength(255)->columnSpanFull(),
                // Aus dem Kalender aufgerufen, ist der angeklickte Tag schon eingetragen.
                DateTimePicker::make('starts_at')->label('Beginn')->seconds(false)->required()
                    ->default(fn () => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) request()->query('date'))
                        ? request()->query('date').' 18:00' : null),
                DateTimePicker::make('ends_at')->label('Ende')->seconds(false)->afterOrEqual('starts_at'),
                TextInput::make('location')->label('Ort')->maxLength(255),
                Select::make('event_category_id')->label('Kategorie')->relationship('eventCategory', 'name')->preload()
                    ->createOptionForm([TextInput::make('name')->required()->maxLength(255)]),
                TextInput::make('contact')->label('Kontakt')->maxLength(500),
                Fields::media('media_id', 'media')->label('Bild'),
                Fields::richText('description')->label('Beschreibung'),
                Toggle::make('is_published')->label('Veröffentlicht')->default(true),
            ]),
            Section::make('Nachbericht')->columns(2)->columnSpanFull()->schema([
                Select::make('report_article_id')->label('Artikel')->relationship('reportArticle', 'title')->searchable(),
                TextInput::make('report_url')->label('oder externer Link')->url()->maxLength(1000),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('starts_at', 'desc')
            ->recordClasses(fn (Event $record) => $record->isPast() ? 'opacity-50' : null)
            ->columns([
                TextColumn::make('starts_at')->label('Beginn')->dateTime('d.m.Y H:i')->sortable(),
                TextColumn::make('name')->label('Name')->searchable(),
                TextColumn::make('location')->label('Ort'),
                TextColumn::make('eventCategory.name')->label('Kategorie')->badge(),
                IconColumn::make('is_published')->label('Öffentlich')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => EventResource\Pages\ListEvents::route('/'),
            'create' => EventResource\Pages\CreateEvent::route('/create'),
            'edit' => EventResource\Pages\EditEvent::route('/{record}/edit'),
        ];
    }
}
