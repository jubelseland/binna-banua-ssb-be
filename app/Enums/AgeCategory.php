<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum AgeCategory: string implements HasLabel
{
    case Ku8 = 'U-8';
    case Ku10 = 'U-10';
    case Ku12 = 'U-12';
    case Ku14 = 'U-14';
    case Ku16 = 'U-16';
    case Ku18 = 'U-18';
    case Ku19 = 'U-19';

    public function getLabel(): string
    {
        return $this->value;
    }
}
