<?php

declare(strict_types=1);

namespace Xylis\SensCritiqueClient\Model;

final readonly class Person
{
    public const string FIELDS = 'person_id name url';

    public function __construct(
        public ?int $id,
        public string $name,
        public ?string $url,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self($data['person_id'], $data['name'], $data['url']);
    }
}
