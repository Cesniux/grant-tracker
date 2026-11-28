<?php

namespace App\Enums;

/**
 * Where I am with a call.
 */
enum ApplicationStatus: string
{
    case NotForMe = 'not_for_me';
    case Preparing = 'preparing';
    case Submitted = 'submitted';
    case Won = 'won';
    case NotWon = 'not_won';

    public function label(): string
    {
        return match ($this) {
            self::NotForMe => 'Not for me',
            self::Preparing => 'Preparing',
            self::Submitted => 'Submitted',
            self::Won => 'Won',
            self::NotWon => 'Not won',
        };
    }

    /**
     * Statuses that count as "in progress" on the dashboard: still working on it, or waiting for an answer.
     *
     * @return list<self>
     */
    public static function inProgress(): array
    {
        return [self::Preparing, self::Submitted];
    }
}
