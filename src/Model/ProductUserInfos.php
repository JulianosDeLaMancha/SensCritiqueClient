<?php

declare(strict_types=1);

namespace Xylis\SensCritiqueClient\Model;

/**
 * What a user did with a product.
 */
final readonly class ProductUserInfos
{
    public const string FIELDS = 'rating isDone isWished isCurrent isRecommended isReviewed dateDone';

    public function __construct(
        public ?int $rating,
        public bool $isDone,
        public bool $isWished,
        public bool $isCurrent,
        public bool $isRecommended,
        public bool $isReviewed,
        public ?\DateTimeImmutable $dateDone,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['rating'],
            (bool) $data['isDone'],
            (bool) $data['isWished'],
            (bool) $data['isCurrent'],
            (bool) $data['isRecommended'],
            (bool) $data['isReviewed'],
            $data['dateDone'] === null ? null : new \DateTimeImmutable($data['dateDone']),
        );
    }
}
