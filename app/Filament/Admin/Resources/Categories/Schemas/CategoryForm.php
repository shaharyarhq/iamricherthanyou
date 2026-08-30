<?php

namespace App\Filament\Admin\Resources\Categories\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Guava\IconPicker\Forms\Components\IconPicker;
use Guava\IconPicker\Icons\IconSet;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('details')
                    ->heading()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')->required()->live(true)->afterStateUpdated(function (?string $state, Get $get, Set $set) {
                            $slug = Str::slug($state);
                            $set('slug', $slug);
                        }),
                        TextInput::make('slug')->required()->unique(),
                        IconPicker::make('icon')
                            ->label('Icon')
                            ->columns(6)
                    ]),
            ]);
    }
}
