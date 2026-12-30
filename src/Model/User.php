<?php

declare(strict_types=1);

namespace Xylis\SensCritiqueClient\Model;

final readonly class User
{
    public const string FIELDS = 'id username name url medias { avatar }';
    public const string FULL_FIELDS = self::FIELDS . ' description dateCreation
        stats { collectionCount diaryCount followerCount listCount ratingCount reviewCount scoutCount }';
    public const string ME_FIELDS = 'id username name email medias { avatar }';

    /**
     * @param ?string    $email only set on the logged-in user
     * @param ?UserStats $stats only set by Users::get()
     */
    public function __construct(
        public int $id,
        public ?string $username,
        public ?string $name,
        public ?string $url,
        public ?string $avatar,
        public ?string $email,
        public ?string $description,
        public ?\DateTimeImmutable $createdAt,
        public ?UserStats $stats,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['id'],
            $data['username'],
            $data['name'],
            $data['url'] ?? null,
            $data['medias']['avatar'] ?? null,
            $data['email'] ?? null,
            $data['description'] ?? null,
            isset($data['dateCreation']) ? new \DateTimeImmutable($data['dateCreation']) : null,
            isset($data['stats']) ? UserStats::fromArray($data['stats']) : null,
        );
    }
}
