<?php

namespace App\Enums;

enum ScopeItemType: string
{
    case Deliverable = 'deliverable';
    case Exclusion = 'exclusion';
    case Note = 'note';

    public function label(): string
    {
        return match ($this) {
            self::Deliverable => 'Deliverable',
            self::Exclusion => 'Exclusion',
            self::Note => 'Note',
        };
    }
}
