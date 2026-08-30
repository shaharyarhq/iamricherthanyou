<?php

namespace App\Filament\Admin\Resources\Subcategories;

use App\Filament\Admin\Resources\Subcategories\Pages\CreateSubcategory;
use App\Filament\Admin\Resources\Subcategories\Pages\EditSubcategory;
use App\Filament\Admin\Resources\Subcategories\Pages\ListSubcategories;
use App\Filament\Admin\Resources\Subcategories\Pages\ViewSubcategory;
use App\Filament\Admin\Resources\Subcategories\Schemas\SubcategoryForm;
use App\Filament\Admin\Resources\Subcategories\Schemas\SubcategoryInfolist;
use App\Filament\Admin\Resources\Subcategories\Tables\SubcategoriesTable;
use App\Models\Subcategory;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class SubcategoryResource extends Resource
{
    protected static ?string $model = Subcategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return SubcategoryForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return SubcategoryInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SubcategoriesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSubcategories::route('/'),
            'create' => CreateSubcategory::route('/create'),
            'view' => ViewSubcategory::route('/{record}'),
            'edit' => EditSubcategory::route('/{record}/edit'),
        ];
    }
}
