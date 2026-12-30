<?php

declare(strict_types=1);

namespace Xylis\SensCritiqueClient\Enum;

enum SearchSort: string
{
    case Relevance = 'RELEVANCE';
    case BestRating = 'BEST_RATING';
    case WorstRating = 'WORST_RATING';
    case LastReleased = 'LAST_RELEASED';
    case FirstReleased = 'FIRST_RELEASED';
}
