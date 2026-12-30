<?php

declare(strict_types=1);

namespace Xylis\SensCritiqueClient\Model;

final readonly class Review
{
    public const string FIELDS = 'id title url rating bodyText dateCreation isLiked likePositiveCount commentCount
        author { ' . User::FIELDS . ' }';

    public function __construct(
        public int $id,
        public ?string $title,
        public ?string $url,
        public ?int $rating,
        public ?string $text,
        public ?\DateTimeImmutable $createdAt,
        public bool $isLiked,
        public int $likeCount,
        public int $commentCount,
        public ?User $author,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['id'],
            $data['title'],
            $data['url'],
            $data['rating'],
            $data['bodyText'],
            $data['dateCreation'] === null ? null : new \DateTimeImmutable($data['dateCreation']),
            (bool) $data['isLiked'],
            $data['likePositiveCount'] ?? 0,
            $data['commentCount'] ?? 0,
            $data['author'] === null ? null : User::fromArray($data['author']),
        );
    }
}
