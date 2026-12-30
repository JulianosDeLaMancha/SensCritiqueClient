<?php

declare(strict_types=1);

namespace Xylis\SensCritiqueClient\Enum;

enum CollectionSort: string
{
    case LastAction = 'LAST_ACTION_DESC';
    case UserRating = 'USER_RATING_DESC';
    case MyRating = 'MY_RATING_DESC';
    case Rating = 'RATING_DESC';
    case Popularity = 'POPULARITY_DESC';
    case ReleaseDate = 'DATE_RELEASE_DESC';
    case Title = 'TITLE_ASC';
}
