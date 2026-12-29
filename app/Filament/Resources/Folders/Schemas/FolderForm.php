<?php

namespace App\Filament\Resources\Folders\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class FolderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('name')
                ->label('Name')
                ->required()
                ->maxLength(255)
                ->validationMessages(['required' => 'The Name field is required']),
            Textarea::make('description')
                ->label('Description')
                ->rows(4)
                ->maxLength(1000),
        ]);
    }
}
