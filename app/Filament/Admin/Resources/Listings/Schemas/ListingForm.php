<?php

namespace App\Filament\Admin\Resources\Listings\Schemas;

use Filament\Schemas\Schema;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;

class ListingForm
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
                        Select::make('subcategory_id')->required()->relationship('subcategory', 'name')->searchable(),
                        TextInput::make('name')->required(),
                        TextInput::make('url')->required()->url(),
                        TextInput::make('owner_email')->required()->email(),
                    ]),
                Section::make('bids')
                    ->heading('Bid Standing')
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('current_bid')->numeric()->required()->default(0)->prefix('$'),
                        TextInput::make('total_melted')->numeric()->required()->default(0)->prefix('$'),
                        TextInput::make('click_count')->numeric()->required()->default(0),
                    ]),
            ]);
    }
}
