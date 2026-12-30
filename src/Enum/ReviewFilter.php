<?php

declare(strict_types=1);

namespace Xylis\SensCritiqueClient\Enum;

enum ReviewFilter: string
{
    case Positive = 'POSITIVE';
    case Negative = 'NEGATIVE';
    case Recommend = 'RECOMMEND';
    case Scout = 'SCOUT';
}
