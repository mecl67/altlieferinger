<?php

namespace App\Filament;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;

/** Gemeinsame Formularfelder. */
final class Fields
{
    public static function slug(): TextInput
    {
        return TextInput::make('slug')->label('Slug (Teil der Adresse)')->maxLength(255)
            ->regex('/^[a-z0-9]+(?:[-_][a-z0-9]+)*$/')
            ->helperText('Nur Kleinbuchstaben, Ziffern und Bindestriche.');
    }

    public static function richText(string $name): RichEditor
    {
        return RichEditor::make($name)
            ->fileAttachmentsDisk('images')
            ->fileAttachmentsDirectory('cms/'.date('Y'))
            ->fileAttachmentsVisibility('public')
            ->columnSpanFull();
    }

    /** Bild aus der Mediathek waehlen oder direkt hochladen. */
    public static function media(string $name, string $relation): Select
    {
        return Select::make($name)
            ->relationship($relation, 'path')
            ->searchable(['path', 'title'])
            ->createOptionForm(self::mediaForm());
    }

    public static function mediaForm(): array
    {
        return [
            FileUpload::make('path')->label('Bild')->image()->disk('images')
                ->directory('cms/'.date('Y'))->visibility('public')->maxSize(20480)
                ->required()->visibleOn(['create', 'createOption']),
            TextInput::make('title')->label('Titel')->maxLength(255),
            TextInput::make('alt')->label('Bildbeschreibung (Barrierefreiheit)')->maxLength(500),
            TextInput::make('caption')->label('Bildtext')->maxLength(1000),
        ];
    }
}
