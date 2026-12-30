<?php

declare(strict_types=1);

namespace Xylis\SensCritiqueClient\Enum;

enum UserReviewSort: string
{
    case Newest = 'DATE_DESC';
    case Oldest = 'DATE_ASC';
    case LastEdited = 'DATE_EDIT_DESC';
    case MostLiked = 'LIKE_DESC';
    case ProductTitle = 'PRODUCT_TITLE_ASC';
    case Rating = 'RATING';
}
