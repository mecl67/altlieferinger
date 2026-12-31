<?php

namespace App\Filament\Resources\GalleryResource;

use App\Services\ImageStore;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Table;

class ImagesRelationManager extends RelationManager
{
    protected static string $relationship = 'images';

    protected static ?string $title = 'Bilder';

    public function table(Table $table): Table
    {
        return $table
            ->reorderable('position')
            ->defaultSort('position')
            ->columns([
                ImageColumn::make('vorschau')->label('')->state(fn ($record) => app(ImageStore::class)->thumbUrl($record->path)),
                TextInputColumn::make('caption')->label('Bildtext')->rules(['nullable', 'max:1000']),
                TextColumn::make('path')->label('Datei'),
            ])
            ->headerActions([
                Action::make('upload')->label('Bilder hochladen')
                    ->schema([
                        FileUpload::make('files')->label('Bilder')->image()->multiple()->maxFiles(50)->maxSize(20480)
                            ->disk('images')->directory(fn () => $this->getOwnerRecord()->path)->visibility('public')->required(),
                    ])
                    ->action(function (array $data, ImageStore $images): void {
                        foreach ((array) $data['files'] as $file) {
                            $images->makeThumb($file);
                        }
                        $images->syncGallery($this->getOwnerRecord());
                    }),
                Action::make('sync')->label('Ordner neu einlesen')->color('gray')
                    ->action(fn (ImageStore $images) => $images->syncGallery($this->getOwnerRecord())),
            ]);
    }
}
