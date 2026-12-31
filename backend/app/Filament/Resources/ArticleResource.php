<?php

namespace App\Filament\Resources;

use App\Filament\Fields;
use App\Models\Article;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class ArticleResource extends Resource
{
    protected static ?string $model = Article::class;

    protected static ?string $modelLabel = 'Artikel';

    protected static ?string $pluralModelLabel = 'Artikel';

    protected static ?string $recordTitleAttribute = 'title';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static string|UnitEnum|null $navigationGroup = 'Inhalte';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        // Importierte Artikel behalten ihr Original-HTML; ein visueller Editor wuerde Tags entfernen.
        $record = $schema->getRecord();
        $isHtml = $record instanceof Article && $record->body_format === 'html';
        $text = fn (string $name) => $isHtml
            ? Textarea::make($name)->rows(14)->columnSpanFull()
            : Fields::richText($name);

        return $schema->components([
            Section::make('Artikel')->columns(2)->columnSpanFull()->schema([
                TextInput::make('title')->label('Titel')->required()->maxLength(500)->columnSpanFull()
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (string $operation, ?string $state, callable $set): void {
                        if ($operation === 'create') {
                            $set('slug', Str::slug((string) $state, '-', 'de'));
                        }
                    }),
                Fields::slug()->required(),
                Select::make('category_id')->label('Hauptkategorie (bestimmt die Adresse)')
                    ->relationship('category', 'title')->required()->searchable()->preload(),
                Select::make('extraCategories')->label('Weitere Kategorien')
                    ->relationship('extraCategories', 'title')->multiple()->preload(),
                Select::make('authors')->label('Autoren')->relationship('authors', 'display_name')->multiple()->preload(),
                Select::make('status')->options(Article::STATUSES)->default('draft')->required(),
                DateTimePicker::make('published_at')->label('Datum')->seconds(false)->default(now()),
            ]),
            Section::make('Text')->columnSpanFull()
                ->description('Galerie einbinden: [[galerie:ID]] an die gewünschte Stelle schreiben. Die ID steht in der Galerieliste.')
                ->schema([$text('intro_html')->label('Einleitung'), $text('body_html')->label('Haupttext')]),
            Section::make('Bilder')->columns(2)->columnSpanFull()->schema([
                Fields::media('intro_media_id', 'introMedia')->label('Bild in Listen'),
                Fields::media('full_media_id', 'fullMedia')->label('Bild im Artikel'),
            ]),
            Section::make('Suchmaschinen')->columnSpanFull()->collapsed()->schema([
                TextInput::make('meta_title')->label('Seitentitel')->maxLength(255),
                Textarea::make('meta_description')->label('Beschreibung')->maxLength(500),
                TextInput::make('meta_keywords')->label('Stichwörter'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('published_at', 'desc')
            ->columns([
                TextColumn::make('id')->label('ID')->sortable(),
                TextColumn::make('legacy_id')->label('Alte ID')->sortable()->searchable(),
                TextColumn::make('title')->label('Titel')->searchable()->limit(60),
                TextColumn::make('category.title')->label('Kategorie'),
                TextColumn::make('status')->badge()->formatStateUsing(fn (string $state) => Article::STATUSES[$state] ?? $state),
                TextColumn::make('published_at')->label('Datum')->date('d.m.Y')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(Article::STATUSES),
                SelectFilter::make('category')->label('Kategorie')->relationship('category', 'title'),
            ])
            ->recordActions([
                Action::make('view')->label('Ansehen')->icon('heroicon-o-eye')
                    ->url(fn (Article $record) => config('cms.frontend_url').$record->urlPath())
                    ->openUrlInNewTab()->visible(fn (Article $record) => $record->status !== 'draft'),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ArticleResource\Pages\ListArticles::route('/'),
            'create' => ArticleResource\Pages\CreateArticle::route('/create'),
            'edit' => ArticleResource\Pages\EditArticle::route('/{record}/edit'),
        ];
    }
}
