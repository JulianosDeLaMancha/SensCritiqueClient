<?php

declare(strict_types=1);

namespace SensCritique\Enum;

enum ProductReviewSort: string
{
    case Newest = 'DATE_DESC';
    case Oldest = 'DATE_ASC';
    case MostLiked = 'LIKE_POSITIVE_COUNT';
}
