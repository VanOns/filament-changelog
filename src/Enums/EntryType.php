<?php

namespace VanOns\FilamentChangelog\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum EntryType: string implements HasColor, HasIcon, HasLabel
{
    case New = 'new';
    case Improved = 'improved';
    case Fixed = 'fixed';

    public function getLabel(): string
    {
        return __('filament-changelog::changelog.types.' . $this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::New => 'success',
            self::Improved => 'info',
            self::Fixed => 'gray',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::New => 'heroicon-m-plus-circle',
            self::Improved => 'heroicon-m-arrow-trending-up',
            self::Fixed => 'heroicon-m-wrench-screwdriver',
        };
    }

    /**
     * Order of entries with the same date: new, improved, fixed.
     */
    public function rank(): int
    {
        return (int) array_search($this, self::cases(), true);
    }
}
