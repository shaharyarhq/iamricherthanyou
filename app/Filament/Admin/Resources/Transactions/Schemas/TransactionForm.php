<?php

namespace App\Filament\Admin\Resources\Transactions\Schemas;

use App\Enums\Status;
use App\Enums\TransactionType;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TransactionForm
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
                        Select::make('listing_id')->required()->relationship('listing', 'name')->searchable(),
                        Select::make('type')->required()->options(Status::class),
                        TextInput::make('amount')->numeric()->required()->prefix('$'),
                        TextInput::make('payer_email')->required()->email(),
                        TextInput::make('stripe_payment_id'),
                        Select::make('status')->required()->options(TransactionType::class),
                    ]),
            ]);
    }
}
