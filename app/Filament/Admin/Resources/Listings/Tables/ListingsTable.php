<?php

namespace App\Filament\Admin\Resources\Listings\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Table;
use Filament\Actions\DeleteAction;
use Filament\Tables\Columns\TextColumn;

class ListingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('subcategory.name')->searchable()->sortable(),
                TextColumn::make('name')->searchable(),
                TextColumn::make('owner_email')->copyable(),
                TextColumn::make('current_bid')->money('USD')->sortable(),
                TextColumn::make('total_melted')->money('USD')->sortable(),
                TextColumn::make('click_count')->sortable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
