<?php

declare(strict_types=1);

namespace Xylis\SensCritiqueClient\Enum;

/**
 * Arguments take the name as an argument, but products come back with a numeric id.
 */
enum Universe: string
{
    case Movie = 'movie';
    case Book = 'book';
    case Game = 'game';
    case TvShow = 'tvShow';
    case TvShowSeason = 'tvShowSeason';
    case ComicBook = 'comicBook';
    case MusicAlbum = 'musicAlbum';
    case MusicTrack = 'musicTrack';
    case TvShowEpisode = 'tvShowEpisode';

    public static function tryFromId(int $id): ?self
    {
        return match ($id) {
            1 => self::Movie,
            2 => self::Book,
            3 => self::Game,
            4 => self::TvShow,
            5 => self::TvShowSeason,
            6 => self::ComicBook,
            7 => self::MusicAlbum,
            8 => self::MusicTrack,
            32 => self::TvShowEpisode,
            default => null,
        };
    }
}
