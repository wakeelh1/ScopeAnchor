<?php

namespace App\Enums;

enum AiVerdict: string
{
    case Included = 'included';
    case Extra = 'extra';
    case Unclear = 'unclear';

    public function label(): string
    {
        return match ($this) {
            self::Included => 'Included',
            self::Extra => 'Extra',
            self::Unclear => 'Unclear',
        };
    }
}
