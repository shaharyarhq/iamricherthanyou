<?php

namespace App\Filament\Admin\Resources\Subcategories\Pages;

use App\Filament\Admin\Resources\Subcategories\SubcategoryResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewSubcategory extends ViewRecord
{
    protected static string $resource = SubcategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
