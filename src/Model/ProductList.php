<?php

declare(strict_types=1);

namespace Xylis\SensCritiqueClient\Model;

final readonly class ProductList
{
    public const string FIELDS = 'id label url cover description productCount likePositiveCount commentCount
        isOrdered isPrivate isLiked
        author { ' . User::FIELDS . ' }';

    public function __construct(
        public int $id,
        public ?string $title,
        public ?string $url,
        public ?string $cover,
        public ?string $description,
        public int $productCount,
        public int $likeCount,
        public int $commentCount,
        public bool $isOrdered,
        public bool $isPrivate,
        public bool $isLiked,
        public ?User $author,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['id'],
            $data['label'],
            $data['url'],
            $data['cover'],
            $data['description'],
            $data['productCount'] ?? 0,
            $data['likePositiveCount'] ?? 0,
            $data['commentCount'] ?? 0,
            (bool) $data['isOrdered'],
            (bool) $data['isPrivate'],
            (bool) $data['isLiked'],
            $data['author'] === null ? null : User::fromArray($data['author']),
        );
    }
}
