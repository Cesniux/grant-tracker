<?php

namespace App\Enums;

/**
 * The creative projects a funding call can fit.
 */
enum Project: string
{
    case Album = 'album';
    case MusicVideos = 'music_videos';
    case Book = 'book';
    case Audiobook = 'audiobook';
    case Learning = 'learning';

    public function label(): string
    {
        return match ($this) {
            self::Album => 'Album',
            self::MusicVideos => 'Music videos',
            self::Book => 'Book',
            self::Audiobook => 'Audiobook',
            self::Learning => 'Learning',
        };
    }
}
