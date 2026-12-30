<?php

declare(strict_types=1);

namespace Xylis\SensCritiqueClient\Model;

use Xylis\SensCritiqueClient\Enum\Universe;

final readonly class Product
{
    public const string FIELDS = 'id title originalTitle universe url rating yearOfProduction dateRelease duration
        synopsis seasonNumber episodeNumber
        genresInfos { label }
        medias { picture backdrop }
        stats { ratingCount wishCount reviewCount recommendCount currentCount }
        directors { ' . Person::FIELDS . ' }
        creators { ' . Person::FIELDS . ' }
        authors { ' . Person::FIELDS . ' }
        artists { ' . Person::FIELDS . ' }
        developers { ' . Person::FIELDS . ' }
        currentUserInfos { ' . ProductUserInfos::FIELDS . ' }';

    /**
     * @param ?string $releaseDate YYYY-MM-DD, where month and day can be "00"
     * @param ?int $duration in seconds
     * @param list<string> $genres
     * @param list<Person> $directors
     * @param list<Person> $creators
     * @param list<Person> $authors
     * @param list<Person> $artists
     * @param list<Person> $developers
     * @param ?ProductUserInfos $currentUserInfos of the logged-in user
     * @param ?ProductUserInfos $ownerInfos of the collection's owner, only set by Users::collection()
     */
    public function __construct(
        public int $id,
        public ?string $title,
        public ?string $originalTitle,
        public ?Universe $universe,
        public ?string $url,
        public ?float $rating,
        public ?int $year,
        public ?string $releaseDate,
        public ?int $duration,
        public ?string $synopsis,
        public ?int $seasonNumber,
        public ?int $episodeNumber,
        public array $genres,
        public ?string $picture,
        public ?string $backdrop,
        public ?ProductStats $stats,
        public array $directors,
        public array $creators,
        public array $authors,
        public array $artists,
        public array $developers,
        public ?ProductUserInfos $currentUserInfos,
        public ?ProductUserInfos $ownerInfos,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $people = static fn (string $role): array => array_values(array_map(Person::fromArray(...), $data[$role] ?? []));
        $userInfos = static fn (string $key): ?ProductUserInfos => isset($data[$key])
            ? ProductUserInfos::fromArray($data[$key])
            : null;

        return new self(
            $data['id'],
            $data['title'],
            $data['originalTitle'],
            $data['universe'] === null ? null : Universe::tryFromId($data['universe']),
            $data['url'],
            $data['rating'],
            $data['yearOfProduction'],
            $data['dateRelease'],
            $data['duration'],
            $data['synopsis'],
            $data['seasonNumber'],
            $data['episodeNumber'],
            array_column($data['genresInfos'] ?? [], 'label'),
            $data['medias']['picture'] ?? null,
            $data['medias']['backdrop'] ?? null,
            isset($data['stats']) ? ProductStats::fromArray($data['stats']) : null,
            $people('directors'),
            $people('creators'),
            $people('authors'),
            $people('artists'),
            $people('developers'),
            $userInfos('currentUserInfos'),
            $userInfos('otherUserInfos'),
        );
    }
}
