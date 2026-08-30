<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Icons\Heroicon;

enum TransactionType: string implements HasLabel, HasIcon, HasColor
{
    case CLIMB = 'climb';
    case MELT = 'melt';

    public function getLabel(): string
    {
        return match ($this) {
            self::CLIMB => 'Climb',
            self::MELT => 'Melt',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::CLIMB => 'heroicon-o-' . Heroicon::ArrowTrendingUp->value,
            self::MELT => 'heroicon-o-' . Heroicon::ArrowTrendingDown->value,
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::CLIMB => 'success',
            self::MELT => 'danger',
        };
    }
}
