<?php

declare(strict_types=1);

namespace SensCritique\Enum;

enum ProductAction: string
{
    case Done = 'DONE';
    case Wish = 'WISH';
    case Current = 'CURRENT';
    case Rating = 'RATING';
    case Recommend = 'RECOMMEND';
    case ShoppingList = 'SHOPPING_LIST';
    case Recent = 'RECENT';
}
