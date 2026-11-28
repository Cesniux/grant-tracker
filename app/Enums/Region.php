<?php

namespace App\Enums;

enum Region: string
{
    case Lithuania = 'lithuania';
    case Eu = 'eu';
    case NordicBaltic = 'nordic_baltic';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Lithuania => 'Lithuania',
            self::Eu => 'EU',
            self::NordicBaltic => 'Nordic-Baltic',
            self::Other => 'Other',
        };
    }
}
