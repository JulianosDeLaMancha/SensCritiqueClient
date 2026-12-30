<?php

declare(strict_types=1);

namespace Xylis\SensCritiqueClient\Model;

final readonly class UserStats
{
    public function __construct(
        public int $collectionCount,
        public int $diaryCount,
        public int $followerCount,
        public int $listCount,
        public int $ratingCount,
        public int $reviewCount,
        public int $scoutCount,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['collectionCount'] ?? 0,
            $data['diaryCount'] ?? 0,
            $data['followerCount'] ?? 0,
            $data['listCount'] ?? 0,
            $data['ratingCount'] ?? 0,
            $data['reviewCount'] ?? 0,
            $data['scoutCount'] ?? 0,
        );
    }
}
