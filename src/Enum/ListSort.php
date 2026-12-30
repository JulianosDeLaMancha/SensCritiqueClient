<?php

declare(strict_types=1);

namespace Xylis\SensCritiqueClient\Enum;

enum ListSort: string
{
    case Title = 'ALPHA_ASC';
    case LastEdited = 'DATE_EDIT_DESC';
    case MostLiked = 'LIKED_DESC';
}
