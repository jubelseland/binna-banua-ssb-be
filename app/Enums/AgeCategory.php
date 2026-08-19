<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum AgeCategory: string implements HasLabel
{
    case Ku8 = 'KU-8';
    case Ku10 = 'KU-10';
    case Ku12 = 'KU-12';
    case Ku14 = 'KU-14';
    case Ku16 = 'KU-16';
    case Ku18 = 'KU-18';

    public function getLabel(): string
    {
        return $this->value;
    }
}
