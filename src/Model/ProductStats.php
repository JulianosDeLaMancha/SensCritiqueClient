<?php

declare(strict_types=1);

namespace Xylis\SensCritiqueClient\Model;

final readonly class ProductStats
{
    public function __construct(
        public int $ratingCount,
        public int $wishCount,
        public int $reviewCount,
        public int $recommendCount,
        public int $currentCount,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['ratingCount'] ?? 0,
            $data['wishCount'] ?? 0,
            $data['reviewCount'] ?? 0,
            $data['recommendCount'] ?? 0,
            $data['currentCount'] ?? 0,
        );
    }
}
