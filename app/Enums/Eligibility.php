<?php

namespace App\Enums;

/**
 * Whether a call is open to private individuals (no company, no artist status).
 */
enum Eligibility: string
{
    case Yes = 'yes';
    case No = 'no';
    case Unclear = 'unclear';

    public function label(): string
    {
        return match ($this) {
            self::Yes => 'Yes',
            self::No => 'No',
            self::Unclear => 'Unclear',
        };
    }
}
